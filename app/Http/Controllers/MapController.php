<?php

namespace App\Http\Controllers;

use App\Enums\Province;
use App\Models\Event;
use App\Models\Venue;
use App\Queries\PublicEventQuery;
use App\Support\CalendarLinks;
use App\Support\Geo;
use App\Support\JsonLd;
use App\Support\PublicCache;
use App\Support\UpcomingVenueCounts;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Public map: real range pins for venues that have coordinates,
 * sized by upcoming match count. Venues without pins stay off the
 * map but appear in the unpinned list so staff know what to fix.
 */
class MapController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = CalendarLinks::fromRequest($request);
        $filterKey = md5(json_encode(CalendarLinks::parameters($filters, false)) ?: '');
        $provinces = $this->selectedProvinces($filters->province ?? null);

        $payload = Cache::remember(
            PublicCache::key('map.venue-pins.'.$filterKey),
            300,
            function () use ($request, $provinces): array {
                $events = PublicEventQuery::fromRequest($request)->get();
                $events->load(['venues', 'venue']);
                $tally = UpcomingVenueCounts::fromEvents($events);

                return $this->payload($tally, $provinces, $events->count());
            }
        );

        $centroids = [];

        foreach (Province::cases() as $province) {
            [$lat, $lng] = Geo::provinceCentroid($province);
            $centroids[$province->urlSlug()] = [
                'lat' => $lat,
                'lng' => $lng,
                'label' => $province->getLabel(),
            ];
        }

        $selectedProvinceInput = $request->string('province')->toString() ?: null;
        $selectedProvinceEnum = $selectedProvinceInput ? Province::resolve($selectedProvinceInput) : null;
        $selectedProvince = $selectedProvinceEnum?->urlSlug();

        $pinCount = count($payload['pins']);
        $seoDescription = $pinCount > 0
            ? $payload['totalMatches'].' upcoming matches across '.$pinCount.' pinned ranges on the South African map.'
            : 'Upcoming shooting matches across South Africa. Range pins appear as venues get geocoded.';

        $viewFilters = CalendarLinks::parameters($filters, false);

        return view('public.map', [
            'pins' => $payload['pins'],
            'unpinned' => $payload['unpinned'],
            'unlinkedEvents' => $payload['unlinkedEvents'] ?? [],
            'totalMatches' => $payload['totalMatches'],
            'listCount' => $payload['listCount'],
            'unpinnedVenueEvents' => $payload['unpinnedVenueEvents'],
            'unlinkedMatches' => $payload['unlinkedMatches'] ?? 0,
            'provinces' => Province::cases(),
            'centroids' => $centroids,
            'selectedProvince' => $selectedProvince,
            'listUrl' => route('calendar', $viewFilters),
            'monthUrl' => route('calendar.month', $viewFilters),
            'mapUrl' => route('map', $viewFilters),
            'provinceUrls' => $this->provinceUrls($viewFilters),
            'seoDescription' => $seoDescription,
            'jsonLd' => [
                JsonLd::breadcrumbs([
                    ['name' => 'Home', 'url' => route('home')],
                    ['name' => 'Map', 'url' => route('map')],
                ]),
            ],
        ]);
    }

    /**
     * @param  array{byVenue: Collection<int, int>, linked: int, unlinked: int, pinnedEvents: int, unpinnedVenueEvents: int, unlinkedEvents: Collection<int, Event>}  $tally
     * @param  list<Province>  $provinces
     * @return array<string, mixed>
     */
    private function payload(array $tally, array $provinces, int $listCount): array
    {
        $counts = $tally['byVenue'];
        $unlinkedEvents = $tally['unlinkedEvents']
            ->map(fn ($event): array => [
                'title' => $event->title,
                'slug' => $event->slug,
                'starts_at' => $event->starts_at?->toIso8601String(),
                'ends_at' => $event->ends_at?->toIso8601String(),
                'url' => route('events.show', $event->slug),
            ])
            ->values()
            ->all();

        $venues = Venue::query()
            ->published()
            ->omitScheduleFragments()
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->whereIn('id', $counts->keys())
            ->when($provinces !== [], fn ($query) => $query->whereIn('province', $provinces))
            ->orderBy('name')
            ->get(['id', 'slug', 'name', 'town', 'province', 'lat', 'lng']);

        $max = max(1, (int) ($counts->max() ?: 1));
        $minR = 8;
        $maxR = 22;

        $pins = $venues
            ->map(function (Venue $venue) use ($counts, $max, $minR, $maxR): array {
                $count = (int) ($counts[$venue->id] ?? 0);
                $radius = $count === 0
                    ? $minR
                    : (int) round($minR + ($maxR - $minR) * ($count / $max));

                return [
                    'slug' => $venue->slug,
                    'label' => $venue->name,
                    'town' => $venue->town,
                    'province' => $venue->province?->code(),
                    'province_slug' => $venue->province?->urlSlug(),
                    'lat' => (float) $venue->lat,
                    'lng' => (float) $venue->lng,
                    'count' => $count,
                    'radius' => $radius,
                    'url' => route('ranges.show', $venue->slug),
                    'calendar_url' => route('calendar', ['venue' => $venue->slug]),
                ];
            })
            ->values()
            ->all();

        $unpinned = Venue::query()
            ->published()
            ->omitScheduleFragments()
            ->where(function ($q): void {
                $q->whereNull('lat')->orWhereNull('lng');
            })
            ->whereIn('id', $counts->keys())
            ->when($provinces !== [], fn ($query) => $query->whereIn('province', $provinces))
            ->orderBy('name')
            ->get(['id', 'slug', 'name', 'town'])
            ->map(fn (Venue $v): array => [
                'label' => $v->name,
                'town' => $v->town,
                'url' => route('ranges.show', $v->slug),
                'count' => (int) ($counts[$v->id] ?? 0),
            ])
            ->all();

        return [
            'pins' => $pins,
            'unpinned' => $unpinned,
            'unlinkedEvents' => $unlinkedEvents,
            'totalMatches' => $tally['pinnedEvents'],
            'listCount' => $listCount,
            'unpinnedVenueEvents' => $tally['unpinnedVenueEvents'],
            'unlinkedMatches' => $tally['unlinked'],
        ];
    }

    /**
     * @return list<Province>
     */
    private function selectedProvinces(?string $value): array
    {
        if (! filled($value)) {
            return [];
        }

        $provinces = [];

        foreach (preg_split('/\s*,\s*/', $value) ?: [] as $part) {
            $province = Province::fromUrlSlug(strtolower(trim($part)));

            if ($province instanceof Province) {
                $provinces[] = $province;
            }
        }

        return array_values(array_unique($provinces, SORT_REGULAR));
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, string>
     */
    private function provinceUrls(array $filters): array
    {
        $urls = ['' => route('map', array_diff_key($filters, ['province' => true]))];

        foreach (Province::cases() as $province) {
            $urls[$province->urlSlug()] = route('map', [...$filters, 'province' => $province->urlSlug()]);
        }

        return $urls;
    }
}
