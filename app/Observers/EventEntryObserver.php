<?php

namespace App\Observers;

use App\Enums\EntryStatus;
use App\Models\EventEntry;
use App\Services\Directors\NotifyDirectorsOfSignup;

class EventEntryObserver
{
    public function created(EventEntry $eventEntry): void
    {
        if ($eventEntry->status === EntryStatus::Entered) {
            app(NotifyDirectorsOfSignup::class)->entered($eventEntry);
        }
    }

    public function updated(EventEntry $eventEntry): void
    {
        if (! $eventEntry->wasChanged('status')) {
            return;
        }

        if ($eventEntry->status === EntryStatus::Entered) {
            app(NotifyDirectorsOfSignup::class)->entered($eventEntry);

            return;
        }

        if ($eventEntry->status !== EntryStatus::Withdrawn) {
            return;
        }

        $original = $eventEntry->getOriginal('status');
        $originalValue = $original instanceof EntryStatus ? $original->value : (string) $original;

        if ($originalValue === EntryStatus::Entered->value) {
            app(NotifyDirectorsOfSignup::class)->withdrawn($eventEntry);
        }
    }
}
