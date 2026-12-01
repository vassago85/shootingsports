<?php

namespace App\Actions;

use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Models\Event;

/**
 * Publish a director-submitted match. Draft stays off the public
 * calendar; confirming it is the staff approval. A host club that
 * was created with the submission is published in the same step,
 * because the calendar only lists matches whose host is published.
 *
 * Both the run-state (`status`) and the publication-state
 * (`publication`) are moved forward. Historically only `status` moved
 * and `publication` lagged on the enum's default — the desk now shows
 * the publication badge, so the two states must agree after approval.
 */
class ApproveSubmittedMatch
{
    public function __invoke(Event $event): Event
    {
        if ($event->status !== EventStatus::Draft && $event->publication !== EventPublication::PendingReview) {
            return $event;
        }

        if ($event->status === EventStatus::Draft) {
            $event->confirm();
        }

        if ($event->publication !== EventPublication::Published) {
            $event->forceFill(['publication' => EventPublication::Published])->save();
        }

        $host = $event->hostOrganisation;

        if ($host !== null && $host->status === ListingStatus::Pending && $host->source === ListingSource::Submission) {
            $host->forceFill([
                'status' => ListingStatus::Published,
            ])->save();
        }

        return $event->fresh(['hostOrganisation']) ?? $event;
    }
}
