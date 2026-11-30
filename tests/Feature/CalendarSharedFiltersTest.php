<?php

use App\Enums\ListingStatus;
use App\Enums\Province;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Venue;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->withoutVite();
});

it('opens the month that holds the first weekend match when the weekend crosses a month', function () {
    // Thursday 30 April 2026. This weekend is Friday 1 May through Sunday 3 May.
    $this->travelTo(Carbon::parse('2026-04-30 10:00:00', 'Africa/Johannesburg'));

    $host = Organisation::factory()->create(['status' => ListingStatus::Published]);
    $venue = Venue::factory()->create([
        'status' => ListingStatus::Published,
        'province' => Province::Gauteng,
        'lat' => -25.7,
        'lng' => 28.2,
    ]);

    Event::factory()->confirmed()->create([
        'title' => 'May Day Plate Shoot',
        'host_organisation_id' => $host->id,
        'venue_id' => $venue->id,
        'starts_at' => Carbon::parse('2026-05-02 09:00:00', 'Africa/Johannesburg'),
    ]);

    $list = $this->get(route('calendar', ['weekend' => 1]))->assertOk()->getContent();

    expect($list)->toContain('May Day Plate Shoot')
        ->and($list)->toContain('weekend=1');

    $month = $this->get(route('calendar.month', ['weekend' => 'true']))->assertOk();

    $month->assertSee('May 2026')
        ->assertSee('May Day Plate Shoot')
        ->assertSee('This weekend');

    expect($month->getContent())->toContain('weekend=1');
});

it('keeps a province filter on the map count and the view links', function () {
    $host = Organisation::factory()->create(['status' => ListingStatus::Published]);
    $gauteng = Venue::factory()->create([
        'name' => 'Gauteng Filter Range',
        'status' => ListingStatus::Published,
        'province' => Province::Gauteng,
        'lat' => -25.7,
        'lng' => 28.2,
    ]);
    $cape = Venue::factory()->create([
        'name' => 'Cape Filter Range',
        'status' => ListingStatus::Published,
        'province' => Province::WesternCape,
        'lat' => -33.9,
        'lng' => 18.4,
    ]);

    Event::factory()->confirmed()->create([
        'title' => 'Gauteng Filter Match',
        'host_organisation_id' => $host->id,
        'venue_id' => $gauteng->id,
        'starts_at' => now()->addDays(3),
    ]);
    Event::factory()->confirmed()->create([
        'title' => 'Cape Filter Match',
        'host_organisation_id' => $host->id,
        'venue_id' => $cape->id,
        'starts_at' => now()->addDays(3),
    ]);

    $html = $this->get(route('map', ['province' => 'gauteng']))->assertOk()->getContent();

    expect($html)
        ->toContain('Gauteng Filter Range')
        ->not->toContain('Cape Filter Range')
        ->toContain('province=gauteng')
        ->toContain('The list counts 1 matching match');
});

it('explains a match whose range has no map pin', function () {
    $host = Organisation::factory()->create(['status' => ListingStatus::Published]);
    $bare = Venue::factory()->create([
        'name' => 'Unpinned Filter Range',
        'status' => ListingStatus::Published,
        'province' => Province::Gauteng,
        'lat' => null,
        'lng' => null,
    ]);

    Event::factory()->confirmed()->create([
        'title' => 'Unpinned Filter Match',
        'host_organisation_id' => $host->id,
        'venue_id' => $bare->id,
        'starts_at' => now()->addDays(4),
    ]);

    $this->get(route('map'))
        ->assertOk()
        ->assertSee('Unpinned Filter Range')
        ->assertSee('Pin still needed', false)
        ->assertSee('The list counts 1 matching match', false)
        ->assertSee('still needs a pin', false);
});
