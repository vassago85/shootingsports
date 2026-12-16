<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use App\Queries\PublicEventQuery;
use App\Support\EmbedTheme;
use App\Support\EmbedUrl;
use App\Support\OrganisationResultsQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class EmbedController extends Controller
{
    public function calendar(Request $request): View
    {
        $this->abortUnlessClubEmbedIsPaid($request);

        $events = PublicEventQuery::fromRequest($request)->get();
        $theme = EmbedTheme::fromRequest($request);

        $embed = EmbedUrl::fromString($request->fullUrl());

        return view('public.embed.calendar', [
            'events' => $events,
            'theme' => $theme,
            'listingName' => $this->listingName($request),
            'creditUrl' => $this->creditUrl($request),
            'discipline' => $request->string('discipline')->toString() ?: null,
            'oembedUrl' => route('oembed', ['url' => $embed?->calendarUrl ?? url('/embed/calendar')]),
        ]);
    }

    /**
     * Read-only results embed. Accepts exactly one of:
     *   • event={slug}         — one match's results
     *   • organisation={slug}  — a club or federation's recent results
     *
     * Draft events and unpublished organisations 404. Club/federation
     * embeds respect the same `embed` feature flag as /embed/calendar.
     */
    public function results(Request $request): View
    {
        $eventSlug = $request->string('event')->toString();
        $orgSlug = $request->string('organisation')->toString() ?: $request->string('club')->toString();

        abort_if($eventSlug === '' && $orgSlug === '', 400);

        $theme = EmbedTheme::fromRequest($request);
        $embed = EmbedUrl::fromString($request->fullUrl());

        if ($eventSlug !== '') {
            $event = Event::query()->where('slug', $eventSlug)->first();

            abort_unless($event instanceof Event, 404);
            abort_if($event->status === EventStatus::Draft, 404);

            $event->load(['results.discipline', 'results.user', 'hostOrganisation']);

            return view('public.embed.results', [
                'mode' => 'event',
                'event' => $event,
                'organisation' => $event->hostOrganisation,
                'eventResults' => $this->groupForEvent($event->results),
                'results' => collect(),
                'theme' => $theme,
                'listingName' => $event->title,
                'creditUrl' => route('events.results', $event->slug),
                'oembedUrl' => route('oembed', ['url' => $embed?->url ?? url('/embed/results').'?event='.$eventSlug]),
            ]);
        }

        $this->abortUnlessClubEmbedIsPaid($request);

        $organisation = Organisation::query()->published()->where('slug', $orgSlug)->first();

        abort_unless($organisation instanceof Organisation, 404);

        $recent = OrganisationResultsQuery::forOrganisation($organisation)->limit(25)->get();

        return view('public.embed.results', [
            'mode' => 'organisation',
            'event' => null,
            'organisation' => $organisation,
            'eventResults' => collect(),
            'results' => $recent,
            'theme' => $theme,
            'listingName' => $organisation->name,
            'creditUrl' => $organisation->isFederationListing()
                ? route('federations.results', $organisation->slug)
                : route('clubs.results', $organisation->slug),
            'oembedUrl' => route('oembed', ['url' => $embed?->url ?? url('/embed/results').'?organisation='.$orgSlug]),
        ]);
    }

    public function oembed(Request $request): JsonResponse
    {
        $embed = EmbedUrl::fromString($request->string('url')->toString());

        abort_unless($embed instanceof EmbedUrl, 404);

        $this->abortUnlessClubEmbedIsPaid(Request::create($embed->url));

        $width = max(320, min(1200, $request->integer('maxwidth') ?: 800));
        $height = $request->integer('maxheight') ?: $embed->height;
        $height = max(320, min(1600, $height));

        $title = $this->listingName(Request::create($embed->url, 'GET', $embed->query))
            ?: ($embed->kind === EmbedUrl::KIND_RESULTS ? 'Match results' : 'Match calendar');

        $html = sprintf(
            '<iframe src="%s" width="%d" height="%d" frameborder="0" scrolling="no" title="%s"></iframe>',
            e($embed->url),
            $width,
            $height,
            e($title.' · Shooting Sports'),
        );

        return response()->json([
            'version' => '1.0',
            'type' => 'rich',
            'provider_name' => 'Shooting Sports',
            'provider_url' => url('/'),
            'title' => $title,
            'width' => $width,
            'height' => $height,
            'html' => $html,
        ]);
    }

    public function script(): Response
    {
        return $this->scriptBody('Shooting Sports match calendar');
    }

    public function scriptResults(): Response
    {
        return $this->scriptBody('Shooting Sports match results');
    }

    private function scriptBody(string $title): Response
    {
        $titleJson = json_encode($title, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $js = <<<JS
(function () {
  var script = document.currentScript;
  if (!script) return;
  var iframe = document.createElement("iframe");
  var base = script.src.replace(/\.js(?:\?.*)?$/, "");
  var keys = ["club", "organisation", "venue", "shooter", "discipline", "province", "event", "accent", "color", "bg", "ink", "font", "theme"];
  var params = [];
  keys.forEach(function (key) {
    var value = script.getAttribute("data-" + key);
    if (value) params.push(key + "=" + encodeURIComponent(value));
  });
  iframe.src = base + (params.length ? "?" + params.join("&") : "");
  iframe.title = {$titleJson};
  var height = parseInt(script.getAttribute("data-height") || "520", 10);
  if (isNaN(height) || height < 320) height = 520;
  if (height > 1600) height = 1600;
  iframe.style.cssText = "width:100%;min-height:" + height + "px;border:0;background:transparent;";
  iframe.loading = "lazy";
  script.parentNode.insertBefore(iframe, script);
})();
JS;

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Mirror of EventResultsController::group — kept here so the
     * embed shape stays consistent with the dedicated event page
     * without sharing a trait between controllers.
     *
     * @param  Collection<int, EventResult>  $results
     * @return Collection<string, Collection<string, Collection<int, EventResult>>>
     */
    private function groupForEvent(Collection $results): Collection
    {
        return $results
            ->groupBy(fn (EventResult $row): string => $row->discipline?->name ?: 'Other')
            ->map(function (Collection $byDiscipline): Collection {
                return $byDiscipline
                    ->groupBy(fn (EventResult $row): string => $row->division ?: 'Open')
                    ->map(fn (Collection $rows): Collection => $rows
                        ->sortBy(
                            fn (EventResult $row): array => [
                                $row->placing === null ? 1 : 0,
                                $row->placing ?? PHP_INT_MAX,
                            ],
                        )
                        ->values())
                    ->sortKeys();
            })
            ->sortKeys();
    }

    private function listingName(Request $request): ?string
    {
        $eventSlug = $request->string('event')->toString();

        if ($eventSlug !== '') {
            return Event::query()->where('slug', $eventSlug)->value('title');
        }

        $orgSlug = $request->string('organisation')->toString()
            ?: $request->string('club')->toString();

        if ($orgSlug !== '') {
            return Organisation::query()->published()->where('slug', $orgSlug)->value('name');
        }

        $venueSlug = $request->string('venue')->toString();

        if ($venueSlug !== '') {
            return Venue::query()->published()->where('slug', $venueSlug)->value('name');
        }

        $shooterSlug = $request->string('shooter')->toString();

        if ($shooterSlug !== '') {
            return User::query()->where('calendar_token', $shooterSlug)->value('name');
        }

        return null;
    }

    /**
     * Followed credit link. Club embeds point at that club's page;
     * range embeds point at the range; anything else points at the calendar.
     */
    private function creditUrl(Request $request): string
    {
        $orgSlug = $request->string('organisation')->toString()
            ?: $request->string('club')->toString();

        if ($orgSlug !== '') {
            $organisation = Organisation::query()->published()->where('slug', $orgSlug)->first();

            if ($organisation instanceof Organisation) {
                return $organisation->isFederationListing()
                    ? route('federations.show', $organisation->slug)
                    : route('clubs.show', $organisation->slug);
            }
        }

        $venueSlug = $request->string('venue')->toString();

        if ($venueSlug !== '') {
            $venue = Venue::query()->published()->where('slug', $venueSlug)->first();

            if ($venue instanceof Venue) {
                return route('ranges.show', $venue->slug);
            }
        }

        return route('calendar');
    }

    private function abortUnlessClubEmbedIsPaid(Request $request): void
    {
        $slug = $request->string('organisation')->toString()
            ?: $request->string('club')->toString();

        if ($slug === '') {
            return;
        }

        $organisation = Organisation::query()->published()->where('slug', $slug)->first();

        if (! $organisation instanceof Organisation) {
            return;
        }

        abort_unless($organisation->allowsClubFeature('embed'), 404);
    }
}
