<?php

use App\Enums\EventStatus;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\Organisation;

function publishedClub(): Organisation
{
    return Organisation::factory()->create([
        'type' => OrganisationType::Club,
        'status' => ListingStatus::Published,
    ]);
}

function publishedFederation(): Organisation
{
    return Organisation::factory()->create([
        'type' => OrganisationType::Federation,
        'status' => ListingStatus::Published,
    ]);
}

function publishedEventFor(Organisation $organisation, string $disciplineName = 'Standard Rifle'): Event
{
    $discipline = Discipline::factory()->create(['name' => $disciplineName, 'is_published' => true]);
    $event = Event::factory()->create([
        'host_organisation_id' => $organisation->id,
        'status' => EventStatus::Completed,
    ]);
    $event->syncDisciplines([$discipline->id], $discipline->id);

    return $event->refresh();
}

it('shows the recent results teaser on the club show page with a link to the full results page', function () {
    $club = publishedClub();
    $event = publishedEventFor($club);

    EventResult::factory()->create([
        'event_id' => $event->id,
        'discipline_id' => $event->disciplines->first()->id,
        'division' => 'Open',
        'display_name' => 'Teaser Winner',
        'placing' => 1,
    ]);

    $this->get("/clubs/{$club->slug}")
        ->assertOk()
        ->assertSee('Recent results')
        ->assertSee('Teaser Winner')
        ->assertSee(route('clubs.results', $club->slug), escape: false)
        ->assertSee(route('events.results', $event->slug), escape: false);
});

it('hides the teaser when the club has no results', function () {
    $club = publishedClub();

    $this->get("/clubs/{$club->slug}")
        ->assertOk()
        ->assertDontSee('Recent results');
});

it('shows the recent results teaser on the federation show page', function () {
    $fed = publishedFederation();
    $event = publishedEventFor($fed);

    EventResult::factory()->create([
        'event_id' => $event->id,
        'discipline_id' => $event->disciplines->first()->id,
        'division' => 'Open',
        'display_name' => 'Fed Teaser Winner',
        'placing' => 1,
    ]);

    $this->get("/federations/{$fed->slug}")
        ->assertOk()
        ->assertSee('Recent results')
        ->assertSee('Fed Teaser Winner')
        ->assertSee(route('federations.results', $fed->slug), escape: false);
});

it('renders an empty dedicated results page for a club with no results', function () {
    $club = publishedClub();

    $this->get("/clubs/{$club->slug}/results")
        ->assertOk()
        ->assertSee($club->name)
        ->assertSee('No results have been published for this club yet.');
});

it('renders dedicated club results grouped per match newest first', function () {
    $club = publishedClub();

    $older = publishedEventFor($club, 'Standard Rifle');
    $older->forceFill(['starts_at' => now()->subMonth()])->save();
    $newer = publishedEventFor($club, 'Precision Rifle');
    $newer->forceFill(['starts_at' => now()->subDay()])->save();

    EventResult::factory()->create([
        'event_id' => $older->id,
        'discipline_id' => $older->disciplines->first()->id,
        'division' => 'Open',
        'display_name' => 'Older Match Winner',
        'placing' => 1,
    ]);
    EventResult::factory()->create([
        'event_id' => $newer->id,
        'discipline_id' => $newer->disciplines->first()->id,
        'division' => 'Open',
        'display_name' => 'Newer Match Winner',
        'placing' => 1,
    ]);

    $response = $this->get("/clubs/{$club->slug}/results")->assertOk();
    $body = $response->getContent();

    expect(strpos($body, 'Newer Match Winner'))->toBeLessThan(strpos($body, 'Older Match Winner'));
    expect($body)->toContain($newer->title);
    expect($body)->toContain($older->title);
});

it('404s the dedicated club results page when a federation slug is used', function () {
    $fed = publishedFederation();

    $this->get("/clubs/{$fed->slug}/results")->assertNotFound();
});

it('404s the dedicated federation results page when a club slug is used', function () {
    $club = publishedClub();

    $this->get("/federations/{$club->slug}/results")->assertNotFound();
});

it('404s the dedicated results page for an unpublished club', function () {
    $club = Organisation::factory()->create([
        'type' => OrganisationType::Club,
        'status' => ListingStatus::Pending,
    ]);

    $this->get("/clubs/{$club->slug}/results")->assertNotFound();
});

it('paginates the dedicated results page at 50 per page', function () {
    $club = publishedClub();
    $event = publishedEventFor($club);
    $discipline = $event->disciplines->first();

    // 55 rows → page 1 has 50, page 2 has 5
    foreach (range(1, 55) as $i) {
        EventResult::factory()->create([
            'event_id' => $event->id,
            'discipline_id' => $discipline->id,
            'division' => 'Open',
            'display_name' => 'Shooter '.$i,
            'placing' => $i,
        ]);
    }

    $this->get("/clubs/{$club->slug}/results")
        ->assertOk()
        ->assertSee('Shooter 1')
        ->assertDontSee('Shooter 55');

    $this->get("/clubs/{$club->slug}/results?page=2")
        ->assertOk()
        ->assertSee('Shooter 55');
});
