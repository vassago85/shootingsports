<?php

use App\Enums\EventStatus;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\Organisation;
use App\Support\EmbedUrl;

beforeEach(function () {
    $this->withoutVite();
});

function publishedResultEvent(string $slug = 'embed-match'): Event
{
    $discipline = Discipline::factory()->create(['name' => 'Standard Rifle', 'is_published' => true]);
    $event = Event::factory()->create([
        'slug' => $slug,
        'title' => 'Embed Test Match',
        'status' => EventStatus::Completed,
    ]);
    $event->syncDisciplines([$discipline->id], $discipline->id);

    return $event->refresh();
}

it('400s the results embed when neither event nor organisation is given', function () {
    $this->get(route('embed.results'))->assertStatus(400);
});

it('renders a themed noindex results embed for an event', function () {
    $event = publishedResultEvent();

    EventResult::factory()->create([
        'event_id' => $event->id,
        'discipline_id' => $event->disciplines->first()->id,
        'division' => 'Open',
        'display_name' => 'Embed Winner',
        'placing' => 1,
    ]);

    $response = $this->get(route('embed.results', ['event' => $event->slug, 'theme' => 'dark']))
        ->assertOk()
        ->assertSee('noindex', escape: false)
        ->assertSee('data-theme="dark"', escape: false)
        ->assertSee('application/json+oembed', escape: false)
        ->assertSee('Embed Test Match')
        ->assertSee('Embed Winner')
        ->assertSee('Open');

    expect($response->getContent())->toContain('🥇');
});

it('404s the results embed for a draft event', function () {
    $event = Event::factory()->create(['status' => EventStatus::Draft, 'slug' => 'draft-embed']);

    $this->get(route('embed.results', ['event' => $event->slug]))->assertNotFound();
});

it('renders a recent-results embed for a paid club organisation', function () {
    $club = Organisation::factory()->clubPlan()->create([
        'slug' => 'results-embed-club',
        'name' => 'Results Embed Club',
        'status' => ListingStatus::Published,
        'type' => OrganisationType::Club,
    ]);
    $event = publishedResultEvent('club-match');
    $event->forceFill(['host_organisation_id' => $club->id])->save();

    EventResult::factory()->create([
        'event_id' => $event->id,
        'discipline_id' => $event->disciplines->first()->id,
        'division' => 'Open',
        'display_name' => 'Club Embed Winner',
        'placing' => 1,
    ]);

    $this->get(route('embed.results', ['organisation' => 'results-embed-club']))
        ->assertOk()
        ->assertSee('Results Embed Club')
        ->assertSee('Club Embed Winner')
        ->assertSee('Embed Test Match');
});

it('404s the results embed for an organisation whose embed plan is not paid', function () {
    $club = Organisation::factory()->create([
        'slug' => 'free-embed-club',
        'status' => ListingStatus::Published,
        'type' => OrganisationType::Club,
    ]);

    $this->get(route('embed.results', ['organisation' => 'free-embed-club']))->assertNotFound();
});

it('renders an empty state for a paid organisation with no results', function () {
    $club = Organisation::factory()->clubPlan()->create([
        'slug' => 'quiet-embed-club',
        'status' => ListingStatus::Published,
        'type' => OrganisationType::Club,
    ]);

    $this->get(route('embed.results', ['organisation' => 'quiet-embed-club']))
        ->assertOk()
        ->assertSee('No recent results have been published.');
});

it('renders an empty state for an event with no results', function () {
    $event = publishedResultEvent('quiet-event-embed');

    $this->get(route('embed.results', ['event' => $event->slug]))
        ->assertOk()
        ->assertSee('No results have been published yet.');
});

it('serves the embed results script with the results-aware keys list', function () {
    $this->get(route('embed.results.script'))
        ->assertOk()
        ->assertHeader('content-type', 'application/javascript; charset=utf-8')
        ->assertSee('event')
        ->assertSee('organisation')
        ->assertSee('Shooting Sports match results');
});

it('recognises /embed/results URLs via EmbedUrl::fromString', function () {
    $url = route('embed.results', ['event' => 'some-match']);
    $embed = EmbedUrl::fromString($url);

    expect($embed)->not->toBeNull()
        ->and($embed->kind)->toBe(EmbedUrl::KIND_RESULTS)
        ->and($embed->url)->toContain('event=some-match')
        // The legacy alias still resolves for back-compat callers.
        ->and($embed->calendarUrl)->toBe($embed->url);
});

it('serves oEmbed JSON for a same-host results URL', function () {
    $event = publishedResultEvent('oembed-event');

    $url = route('embed.results', ['event' => 'oembed-event']);

    $this->get(route('oembed', ['url' => $url, 'maxwidth' => 640]))
        ->assertOk()
        ->assertJsonPath('version', '1.0')
        ->assertJsonPath('type', 'rich')
        ->assertJsonPath('title', 'Embed Test Match')
        ->assertJsonPath('width', 640)
        ->assertSee('iframe', false)
        ->assertSee('event=oembed-event', false);
});
