<?php

namespace App\Services\AttendedEvents;

use App\Models\AttendedEvent;
use App\Models\Event;
use Illuminate\Support\Carbon;

/**
 * Builds the denormalised AttendedEvent payload for a shooter log entry
 * sourced from an organiser — either a results CSV upload or a manual
 * "confirm attended" click on the Entries tab. One source of truth for
 * how we snapshot an event into a log row, so the two callers cannot
 * drift apart on which columns they populate or how they stamp the
 * director confirmation.
 */
class SnapshotEventForShooter
{
    /**
     * @param  array<string, mixed>  $extras  Additional columns that override the snapshot (e.g. division, placing, score from a result row).
     * @return array<string, mixed>
     */
    public static function payload(Event $event, ?int $actorId, array $extras = []): array
    {
        $event->loadMissing(['venue', 'hostOrganisation']);

        return array_merge([
            'event_name_snapshot' => $event->title,
            'event_date' => $event->starts_at?->toDateString(),
            'venue_snapshot' => $event->venue?->name,
            'host_snapshot' => $event->hostOrganisation?->name,
            'director_confirmed_at' => Carbon::now(),
            'director_confirmed_by' => $actorId,
        ], $extras);
    }

    /**
     * Upsert the shooter log row for ($userId, $event). Returns the
     * row so callers can show it, link to it or re-use the id.
     *
     * @param  array<string, mixed>  $extras
     */
    public static function upsertFor(int $userId, Event $event, ?int $actorId, array $extras = []): AttendedEvent
    {
        return AttendedEvent::query()->updateOrCreate(
            ['user_id' => $userId, 'event_id' => $event->id],
            self::payload($event, $actorId, $extras),
        );
    }
}
