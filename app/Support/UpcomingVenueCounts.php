<?php

namespace App\Support;

use App\Models\Event;
use Illuminate\Support\Collection;

/**
 * Upcoming matches grouped by the ranges that actually host them.
 *
 * Reads both the legacy venue_id and the event_venue pivot, so a
 * match stored only on the pivot still counts, and a match with no
 * range is reported separately instead of disappearing into the total.
 */
class UpcomingVenueCounts
{
    /**
     * @return array{byVenue: Collection<int, int>, linked: int, unlinked: int, pinnedEvents: int, unpinnedVenueEvents: int, unlinkedEvents: Collection<int, Event>}
     */
    public static function tally(): array
    {
        $events = Event::query()
            ->upcoming()
            ->with('venues')
            ->get(['id', 'venue_id', 'slug', 'title', 'starts_at', 'ends_at']);

        return self::fromEvents($events);
    }

    /**
     * @param  Collection<int, Event>  $events
     * @return array{
     *     byVenue: Collection<int, int>,
     *     linked: int,
     *     unlinked: int,
     *     pinnedEvents: int,
     *     unpinnedVenueEvents: int,
     *     unlinkedEvents: Collection<int, Event>
     * }
     */
    public static function fromEvents(Collection $events): array
    {
        /** @var array<int, int> $byVenue */
        $byVenue = [];
        $linked = 0;
        $pinnedEvents = 0;
        $unpinnedVenueEvents = 0;
        /** @var list<Event> $unlinkedEvents */
        $unlinkedEvents = [];

        foreach ($events as $event) {
            $venues = $event->relationLoaded('venues') ? $event->venues : $event->venues()->get();
            $ids = $venues->pluck('id');

            if ($event->venue_id !== null) {
                $ids->push($event->venue_id);
            }

            $ids = $ids->filter()->unique()->values();

            if ($ids->isEmpty()) {
                $unlinkedEvents[] = $event;

                continue;
            }

            $linked++;
            $hasPin = $venues->contains(fn ($venue): bool => $venue->lat !== null && $venue->lng !== null);

            if (! $hasPin && $event->relationLoaded('venue') && $event->venue !== null) {
                $hasPin = $event->venue->lat !== null && $event->venue->lng !== null;
            }

            if ($hasPin) {
                $pinnedEvents++;
            } else {
                $unpinnedVenueEvents++;
            }

            foreach ($ids as $id) {
                $venueId = (int) $id;
                $byVenue[$venueId] = ($byVenue[$venueId] ?? 0) + 1;
            }
        }

        return [
            'byVenue' => collect($byVenue),
            'linked' => $linked,
            'unlinked' => count($unlinkedEvents),
            'pinnedEvents' => $pinnedEvents,
            'unpinnedVenueEvents' => $unpinnedVenueEvents,
            'unlinkedEvents' => collect($unlinkedEvents),
        ];
    }
}
