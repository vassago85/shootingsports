<?php

namespace App\Observers;

use App\Models\AttendedEvent;
use App\Models\EventResult;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Every time a secretary creates or edits an {@see EventResult} that
 * is linked to a user account, we mirror it into that shooter's
 * {@see AttendedEvent} log. Each mirror row is stamped with
 * `director_confirmed_at` so the shooter's UI can show a verified
 * badge, and so {@see AttendedEvent::booted()} knows to bypass the
 * free-plan slot cap — these are official matches of record, not
 * self-claims, and we always keep them.
 *
 * Deletes are deliberately NOT mirrored. If a secretary removes a
 * result row (fixing a typo, pulling a DQ), the shooter's log keeps
 * the entry: the match still happened. Future edits will update it
 * again anyway.
 */
class EventResultObserver
{
    public function created(EventResult $result): void
    {
        $this->sync($result);
    }

    public function updated(EventResult $result): void
    {
        $this->sync($result);
    }

    private function sync(EventResult $result): void
    {
        if ($result->user_id === null) {
            return;
        }

        $event = $result->event()->with(['venue', 'hostOrganisation'])->first();

        if ($event === null) {
            return;
        }

        $actorId = Auth::id();
        $confirmedAt = Carbon::now();

        AttendedEvent::query()->updateOrCreate(
            [
                'user_id' => $result->user_id,
                'event_id' => $event->id,
            ],
            [
                'discipline_id' => $result->discipline_id,
                'event_name_snapshot' => $event->title,
                'event_date' => $event->starts_at?->toDateString(),
                'discipline_name_snapshot' => $result->discipline?->name,
                'venue_snapshot' => $event->venue?->name,
                'host_snapshot' => $event->hostOrganisation?->name,
                'division' => $result->division,
                'placing' => $result->placing,
                'field_size' => $result->field_size,
                'score' => $result->score,
                'director_confirmed_at' => $confirmedAt,
                'director_confirmed_by' => $actorId,
            ],
        );
    }
}
