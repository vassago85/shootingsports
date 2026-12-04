<?php

namespace App\Services\AttendedEvents;

use App\Models\AttendedEvent;
use App\Models\Event;
use App\Models\EventEntry;

/**
 * "Mark this shooter as attended" from the Desk Entries tab. Mirrors
 * the entry into an AttendedEvent with a director-confirmed stamp, so
 * a shooter who entered on-site but never had a score sheet still
 * gets the organiser tick on their /me/log.
 *
 * The companion `release()` call removes the stamp without wiping the
 * row itself — scoring data from a later results CSV survives, and
 * the shooter can clean up from /me/log if the whole row is now empty.
 */
class ConfirmEntryAttendance
{
    public static function confirm(Event $event, EventEntry $entry, ?int $actorId): ?AttendedEvent
    {
        if ($entry->user_id === null) {
            return null;
        }

        // Preserve a division that came from a results CSV; only fall
        // back to the entry's division when the log row is bare.
        $existing = AttendedEvent::query()
            ->where('user_id', $entry->user_id)
            ->where('event_id', $event->id)
            ->first();

        $extras = [];

        if ($existing?->division === null && filled($entry->division)) {
            $extras['division'] = $entry->division;
        }

        return SnapshotEventForShooter::upsertFor(
            userId: $entry->user_id,
            event: $event,
            actorId: $actorId,
            extras: $extras,
        );
    }

    public static function release(EventEntry $entry): void
    {
        if ($entry->user_id === null) {
            return;
        }

        $log = AttendedEvent::query()
            ->where('user_id', $entry->user_id)
            ->where('event_id', $entry->event_id)
            ->first();

        if ($log === null) {
            return;
        }

        $log->forceFill([
            'director_confirmed_at' => null,
            'director_confirmed_by' => null,
        ])->save();
    }
}
