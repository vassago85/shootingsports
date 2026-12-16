<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\Organisation;
use App\Support\OrganisationResultsQuery;
use App\Support\Seo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Dedicated "all results" page per club / federation. The Recent
 * results teaser on the show page is a preview; this page is the
 * durable link for anyone who wants to browse past match results
 * for a club.
 *
 * Writing is not touched — same `event_results` rows, just paginated
 * and grouped by event (newest match first) instead of capped to 10.
 */
class OrganisationResultsController extends Controller
{
    private const PER_PAGE = 50;

    public function show(Organisation $organisation): View
    {
        abort_unless($organisation->status === ListingStatus::Published, 404);
        abort_if($organisation->isFederationListing(), 404);

        return $this->render($organisation, 'public.clubs.results', 'clubs.results', 'club');
    }

    public function federation(Organisation $organisation): View
    {
        abort_unless($organisation->status === ListingStatus::Published, 404);
        abort_unless($organisation->isFederationListing(), 404);

        return $this->render($organisation, 'public.federations.results', 'federations.results', 'federation');
    }

    private function render(Organisation $organisation, string $view, string $routeName, string $kindLabel): View
    {
        /** @var LengthAwarePaginator<int, EventResult> $paginator */
        $paginator = OrganisationResultsQuery::forOrganisation($organisation)->paginate(self::PER_PAGE);

        // Group the current page by event so each match renders as its
        // own block (discipline → division ordered), newest first.
        $byEvent = $this->groupByEvent($paginator->getCollection());

        return view($view, [
            'organisation' => $organisation,
            'paginator' => $paginator,
            'byEvent' => $byEvent,
            'seo' => new Seo(
                title: $organisation->name.' — Match results',
                description: 'Recent match results from '.$organisation->name.', drawn from the '.$kindLabel.'\'s calendar on Shooting Sports.',
                canonical: route($routeName, $organisation->slug),
            ),
        ]);
    }

    /**
     * @param  Collection<int, EventResult>  $results
     * @return Collection<int, array{event: Event, grouped: Collection<string, Collection<string, Collection<int, EventResult>>>}>
     */
    private function groupByEvent(Collection $results): Collection
    {
        return $results
            ->groupBy(fn (EventResult $row): int => $row->event_id)
            ->map(fn (Collection $rows): array => [
                'event' => $rows->first()->event,
                'grouped' => $rows
                    ->groupBy(fn (EventResult $row): string => $row->discipline?->name ?: 'Other')
                    ->map(function (Collection $byDiscipline): Collection {
                        return $byDiscipline
                            ->groupBy(fn (EventResult $row): string => $row->division ?: 'Open')
                            ->map(fn (Collection $divRows): Collection => $divRows
                                ->sortBy(
                                    fn (EventResult $row): array => [
                                        $row->placing === null ? 1 : 0,
                                        $row->placing ?? PHP_INT_MAX,
                                    ],
                                )
                                ->values())
                            ->sortKeys();
                    })
                    ->sortKeys(),
            ])
            ->values();
    }
}
