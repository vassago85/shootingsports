<?php

use App\Enums\ListingStatus;
use App\Enums\Province;
use App\Models\Discipline;
use App\Models\Organisation;
use App\Models\Venue;
use App\Support\Initials;

it('builds initials from the meaningful words of a name', function (string $name, string $expected) {
    expect(Initials::from($name))->toBe($expected);
})->with([
    'apostrophe word skipped' => ["Lock 'n Load", 'LL'],
    'two words' => ['Dave Sheer Guns', 'DS'],
    'single word' => ['Boomsticks', 'B'],
    'only short words' => ['A B', 'AB'],
    'empty' => ['   ', ''],
]);

it('shows a map on a range page when the range has South African coordinates and no logo', function () {
    $venue = Venue::factory()->create(['lat' => -33.6239544, 'lng' => 18.4724821, 'logo_path' => null]);

    $this->get(route('ranges.show', $venue->slug))
        ->assertOk()
        ->assertSee('data-test="range-map"', false)
        ->assertSee('maps.google.com/maps?q=-33.6239544%2C18.4724821', false);
});

it('leaves the map off a range page when coordinates are missing or outside South Africa', function (?float $lat, ?float $lng) {
    $venue = Venue::factory()->create(['lat' => $lat, 'lng' => $lng, 'logo_path' => null]);

    $this->get(route('ranges.show', $venue->slug))
        ->assertOk()
        ->assertDontSee('data-test="range-map"', false);
})->with([
    'missing' => [null, null],
    'outside South Africa' => [51.5072, -0.1276],
]);

it('lists each sport once on a club page, linked to that sport in the club province', function () {
    $discipline = Discipline::factory()->create(['slug' => 'steel-challenge', 'name' => 'Steel', 'is_published' => true]);
    $club = Organisation::factory()->create([
        'status' => ListingStatus::Published,
        'province' => Province::WesternCape,
    ]);
    $club->attachDiscipline($discipline);

    $html = $this->get(route('clubs.show', $club->slug))->assertOk()->getContent();

    expect(substr_count($html, 'aria-label="Steel in Western Cape"'))->toBe(1)
        ->and($html)->toContain(route('disciplines.province', ['steel-challenge', Province::WesternCape->urlSlug()]));
});

it('clamps a long club description behind Read more and leaves a short one alone', function () {
    $long = Organisation::factory()->create([
        'status' => ListingStatus::Published,
        'description' => str_repeat('The club runs matches every month. ', 10),
    ]);
    $short = Organisation::factory()->create([
        'status' => ListingStatus::Published,
        'description' => 'The club runs matches every month.',
    ]);

    $this->get(route('clubs.show', $long->slug))->assertOk()->assertSee('hero-description-toggle', false);
    $this->get(route('clubs.show', $short->slug))->assertOk()->assertDontSee('hero-description-toggle', false);
});
