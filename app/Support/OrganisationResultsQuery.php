<?php

namespace App\Support;

use App\Enums\EventStatus;
use App\Models\EventResult;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared scoping for every public surface that lists an
 * organisation's match results:
 *   • clubs/federations show pages (Recent results teaser)
 *   • dedicated /clubs/{slug}/results and /federations/{slug}/results pages
 *   • /embed/results?organisation={slug}
 *
 * Only events hosted by the organisation, with a non-draft status,
 * show up. Rows are ordered newest event first, then placing ASC,
 * so the roll-up reads as "recent matches, podium at the top".
 */
class OrganisationResultsQuery
{
    /** @return Builder<EventResult> */
    public static function forOrganisation(Organisation $organisation): Builder
    {
        return EventResult::query()
            ->whereHas('event', function (Builder $query) use ($organisation): void {
                $query->where('host_organisation_id', $organisation->id)
                    ->where('status', '!=', EventStatus::Draft->value);
            })
            ->with([
                'event' => fn ($q) => $q->select('id', 'slug', 'title', 'starts_at', 'ends_at', 'status', 'host_organisation_id'),
                'discipline',
                'user',
            ])
            ->join('events', 'events.id', '=', 'event_results.event_id')
            ->orderByDesc('events.starts_at')
            ->orderByRaw('CASE WHEN event_results.placing IS NULL THEN 1 ELSE 0 END')
            ->orderBy('event_results.placing')
            ->select('event_results.*');
    }
}
