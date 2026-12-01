<?php

namespace App\Http\Controllers;

use App\Enums\Province;
use App\Models\Event;
use App\Models\Venue;
use App\Support\ThisWeekend;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Mobile-first "this weekend" screen.
 *
 * Reuses App\Support\ThisWeekend so the Fri–Sun window matches the
 * website calendar and the SEO landings. The province and town picker
 * is persisted on the device via a long-lived cookie so a returning
 * guest lands on the same place without a new sign-in. A query string
 * always wins over the cookie so a shared URL behaves predictably.
 *
 * The screen deliberately does not geocode or filter by `near`. A
 * town narrows the venues already in the shortlist; it is not pushed
 * through the calendar's radius filter, which would surface events at
 * neighbouring ranges and defeat the "what's at MY town" promise.
 */
class WeekendController extends Controller
{
    private const PROVINCE_COOKIE = 'weekend_province';

    private const TOWN_COOKIE = 'weekend_town';

    private const COOKIE_MINUTES = 60 * 24 * 365;

    public function __invoke(Request $request): Response
    {
        $provinceSlug = $this->chooseProvince($request);
        $province = $provinceSlug !== null ? Province::fromUrlSlug($provinceSlug) : null;

        $townChoice = $this->chooseTown($request, $province);
        $town = $province instanceof Province ? $townChoice : null;

        [$from, $to] = ThisWeekend::range();

        $events = Event::query()
            ->upcoming()
            ->with(['hostOrganisation.parent', 'venue', 'disciplines', 'flags'])
            ->overlapping($from, $to)
            ->when($province instanceof Province, function ($query) use ($province): void {
                // Province sits on the venue, not the event. An event
                // with no venue is deliberately excluded here —
                // without a venue we cannot honestly place it in a
                // province.
                $query->whereHas('venue', fn ($venue) => $venue->where('province', $province->value));
            })
            ->when(filled($town), function ($query) use ($town): void {
                $query->whereHas('venue', fn ($venue) => $venue->whereRaw('LOWER(town) = ?', [mb_strtolower((string) $town)]));
            })
            ->orderBy('starts_at')
            ->get();

        $response = response()->view('public.weekend', [
            'events' => $events,
            'province' => $province,
            'provinceSlug' => $province?->urlSlug(),
            'town' => $town,
            'provinces' => $this->provinceOptions(),
            'towns' => $this->townOptions($province),
            'weekendLabel' => ThisWeekend::label(),
            'calendarUrl' => route('calendar', array_filter([
                'weekend' => '1',
                'province' => $province?->urlSlug(),
            ])),
        ]);

        // Persist the picker on the device so a returning visitor
        // lands on the same place. Only overwrite when the request
        // actually carried a `province` token — we don't want to
        // nuke a cookie just because the URL omits one. SameSite=Lax
        // matches the rest of the public site.
        if ($request->has('province')) {
            $response->headers->setCookie($this->cookie(self::PROVINCE_COOKIE, $provinceSlug));
        }

        if ($request->has('town')) {
            $response->headers->setCookie($this->cookie(self::TOWN_COOKIE, $town));
        } elseif ($request->has('province') && $province === null) {
            // Clearing the province also clears the town so the picker
            // does not try to filter on a town that no longer belongs
            // to the chosen province.
            $response->headers->setCookie($this->cookie(self::TOWN_COOKIE, null));
        }

        return $response;
    }

    private function chooseProvince(Request $request): ?string
    {
        $raw = $request->has('province')
            ? (string) $request->query('province', '')
            : (string) $request->cookie(self::PROVINCE_COOKIE, '');

        if ($raw === '') {
            return null;
        }

        return Province::fromUrlSlug($raw)?->urlSlug();
    }

    private function chooseTown(Request $request, ?Province $province): ?string
    {
        if (! $province instanceof Province) {
            return null;
        }

        $raw = $request->has('town')
            ? (string) $request->query('town', '')
            : (string) $request->cookie(self::TOWN_COOKIE, '');

        $raw = trim($raw);

        if ($raw === '') {
            return null;
        }

        return in_array($raw, $this->townOptions($province), true) ? $raw : null;
    }

    /**
     * @return array<string, string> slug => label
     */
    private function provinceOptions(): array
    {
        $options = [];

        foreach (Province::cases() as $province) {
            $options[$province->urlSlug()] = $province->getLabel();
        }

        return $options;
    }

    /**
     * Distinct venue towns in the province. Pulled from `venues` so
     * the dropdown never offers a town that has no matches. Towns are
     * the operator's own values — no invented places.
     *
     * @return list<string>
     */
    private function townOptions(?Province $province): array
    {
        if (! $province instanceof Province) {
            return [];
        }

        return Venue::query()
            ->where('province', $province->value)
            ->whereNotNull('town')
            ->where('town', '!=', '')
            ->distinct()
            ->orderBy('town')
            ->pluck('town')
            ->filter()
            ->map(fn (string $town): string => trim($town))
            ->unique()
            ->values()
            ->all();
    }

    private function cookie(string $name, ?string $value): Cookie
    {
        return cookie(
            name: $name,
            value: $value ?? '',
            minutes: $value === null ? -1 : self::COOKIE_MINUTES,
            path: '/',
            domain: null,
            secure: null,
            httpOnly: false,
            raw: false,
            sameSite: 'lax',
        );
    }
}
