<?php

use App\Enums\EventStatus;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Models\Event;
use App\Models\Organisation;

beforeEach(function () {
    $this->withoutVite();
});

it('shows the general disclaimer on every match page, whoever listed it', function (ListingSource $source) {
    $event = Event::factory()->confirmed()->create(['source' => $source]);

    $this->get(route('events.show', $event->slug))
        ->assertOk()
        ->assertSee('Match dates and details come from the organisers. Shooting Sports does not confirm them.');
})->with([
    'automatic import' => [ListingSource::Import],
    'typed in by staff' => [ListingSource::Staff],
    'submitted by the organiser' => [ListingSource::Submission],
]);

it('puts the disclaimer under a club match list and leaves it off a club with no matches', function () {
    $club = Organisation::factory()->create([
        'type' => OrganisationType::Club,
        'status' => ListingStatus::Published,
    ]);
    $quietClub = Organisation::factory()->create([
        'type' => OrganisationType::Club,
        'status' => ListingStatus::Published,
    ]);
    Event::factory()->confirmed()->create([
        'host_organisation_id' => $club->id,
        'starts_at' => now()->addWeeks(2),
    ]);

    $this->get(route('clubs.show', $club->slug))
        ->assertOk()
        ->assertSee('data-test="match-disclaimer"', false);

    $this->get(route('clubs.show', $quietClub->slug))
        ->assertOk()
        ->assertDontSee('data-test="match-disclaimer"', false);
});

it('shows no Provisional badge or dimmed row for a planned match', function () {
    $event = Event::factory()->create([
        'title' => 'Planned League Shoot',
        'status' => EventStatus::Planned,
        'starts_at' => now()->addWeeks(2),
    ]);

    $row = view('components.match-row', ['event' => $event])->render();
    $card = view('components.event-card', ['event' => $event, 'showSave' => false])->render();

    expect($row)->toContain('Planned League Shoot')
        ->not->toContain('Provisional')
        ->not->toContain('is-planned')
        ->and($card)->not->toContain('Provisional')
        ->not->toContain('is-planned');

    $this->get(route('events.show', $event->slug))
        ->assertOk()
        ->assertDontSee('Provisional')
        ->assertDontSee('pill planned', false);
});
