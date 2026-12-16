<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventResult;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Public, read-only scorecard for one event. Reads `event_results`
 * rows populated by the Filament relation manager, the CSV importer,
 * or the Impact importer — nothing is computed here.
 *
 * Draft events 404 so an unpublished listing cannot leak its
 * reference / target field / shooter list through the results page.
 */
class EventResultsController extends Controller
{
    public function __invoke(Event $event): View
    {
        abort_if($event->status === EventStatus::Draft, 404);

        $event->load([
            'hostOrganisation',
            'venue',
            'venues',
            'disciplines',
            'results.discipline',
            'results.user',
        ]);

        $grouped = $this->group($event->results);

        $base = Seo::forEvent($event);
        $description = $event->results->isEmpty()
            ? 'Results for '.$event->title.' will be published here when they are available.'
            : 'Match results for '.$event->title.'. '.Str::limit($base->description, 160);

        return view('public.events.results', [
            'event' => $event,
            'grouped' => $grouped,
            'seo' => new Seo(
                title: $event->title.' — Results',
                description: $description,
                canonical: route('events.results', $event->slug),
                robots: $event->status === EventStatus::Draft ? 'noindex, nofollow' : null,
            ),
        ]);
    }

    /**
     * Shape results for the Blade partial: discipline name →
     * division label → ordered rows. Placing-null rows sink to the
     * bottom so the podium is always at the top of its division.
     *
     * The discipline-id key lets the template render disciplines even
     * when the FK was nulled on delete (`discipline` relation resolves
     * to null → bucketed under "Other").
     *
     * @param  Collection<int, EventResult>  $results
     * @return Collection<string, Collection<string, Collection<int, EventResult>>>
     */
    private function group(Collection $results): Collection
    {
        return $results
            ->groupBy(fn (EventResult $result): string => $result->discipline?->name ?: 'Other')
            ->map(function (Collection $byDiscipline): Collection {
                return $byDiscipline
                    ->groupBy(fn (EventResult $result): string => $result->division ?: 'Open')
                    ->map(fn (Collection $rows): Collection => $rows
                        ->sortBy(
                            fn (EventResult $result): array => [
                                $result->placing === null ? 1 : 0,
                                $result->placing ?? PHP_INT_MAX,
                            ],
                        )
                        ->values())
                    ->sortKeys();
            })
            ->sortKeys();
    }
}
