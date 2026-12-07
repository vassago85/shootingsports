<?php

use App\Enums\AdPage;
use App\Enums\Division;
use App\Enums\ListingStatus;
use App\Enums\PlacementSlot;
use App\Models\AdSlot;
use App\Models\Placement;
use App\Models\Provider;
use App\Support\AdPlacements;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/*
 * Discipline main-page ad rotation. Up to three brands share one
 * (page, slot, division) booking. Each Johannesburg day picks ONE,
 * stable all day, and rotates to the next one tomorrow. The cache
 * sits behind the pick so the same request body never re-queries,
 * and is invalidated by the PlacementObserver on save or delete.
 */

beforeEach(function (): void {
    config()->set('coming-soon.enabled', false);
    Cache::flush();
});

function makeDivisionSlot(): AdSlot
{
    return AdSlot::query()->firstOrCreate(
        ['page' => AdPage::Disciplines->value, 'slot' => PlacementSlot::CategorySponsor->value],
        ['name' => 'Division sponsor', 'price_cents' => 200000, 'is_active' => true],
    );
}

function bookBrand(AdSlot $slot, string $brand): Placement
{
    $provider = Provider::factory()->create([
        'status' => ListingStatus::Published,
        'name' => $brand,
    ]);

    return Placement::query()->create([
        'provider_id' => $provider->id,
        'ad_slot_id' => $slot->id,
        'slot' => PlacementSlot::CategorySponsor,
        'division' => Division::Handgun->value,
        'headline' => $brand,
        'body' => $brand.' body',
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addYear()->toDateString(),
        'rate_cents' => 200000,
        'is_active' => true,
    ]);
}

it('returns exactly one booking at a time when the limit is one', function () {
    $slot = makeDivisionSlot();
    bookBrand($slot, 'Brand A');
    bookBrand($slot, 'Brand B');
    bookBrand($slot, 'Brand C');

    $pick = AdPlacements::for(AdPage::Disciplines, PlacementSlot::CategorySponsor, 1, Division::Handgun);

    expect($pick)->toHaveCount(1);
});

it('picks the same brand every call on the same JHB day', function () {
    CarbonImmutable::setTestNow('2026-11-30 12:00:00', 'Africa/Johannesburg');

    $slot = makeDivisionSlot();
    bookBrand($slot, 'Brand A');
    bookBrand($slot, 'Brand B');
    bookBrand($slot, 'Brand C');

    $first = AdPlacements::for(AdPage::Disciplines, PlacementSlot::CategorySponsor, 1, Division::Handgun)->first();
    $second = AdPlacements::for(AdPage::Disciplines, PlacementSlot::CategorySponsor, 1, Division::Handgun)->first();

    expect($first->id)->toBe($second->id);

    CarbonImmutable::setTestNow();
});

it('rotates the brand across successive JHB days', function () {
    // Freeze the clock BEFORE booking so starts_on/ends_on get stamped
    // relative to the test window (not real "now"), otherwise rewinding
    // to 2026-12-01 will put every booking in the future and the SQL
    // starts_on <= $today filter excludes them all.
    CarbonImmutable::setTestNow('2026-11-30 12:00:00', 'Africa/Johannesburg');

    $slot = makeDivisionSlot();
    bookBrand($slot, 'Brand A');
    bookBrand($slot, 'Brand B');
    bookBrand($slot, 'Brand C');

    $picks = [];
    foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04'] as $day) {
        Cache::flush();
        CarbonImmutable::setTestNow($day.' 12:00:00', 'Africa/Johannesburg');
        $picks[$day] = AdPlacements::for(AdPage::Disciplines, PlacementSlot::CategorySponsor, 1, Division::Handgun)->first()?->id;
    }

    CarbonImmutable::setTestNow();

    // At least two different IDs across four days — the hash must
    // actually move.
    expect(count(array_unique($picks)))->toBeGreaterThan(1);
});

it('caps the candidate pool at the configured max_brands_per_slot', function () {
    config()->set('advertising.rotation.max_brands_per_slot', 2);
    CarbonImmutable::setTestNow('2026-11-30 12:00:00', 'Africa/Johannesburg');

    $slot = makeDivisionSlot();
    $a = bookBrand($slot, 'Brand A');
    $b = bookBrand($slot, 'Brand B');
    $third = bookBrand($slot, 'Brand C'); // beyond the cap of 2

    // Across many days the picks must never be $third->id (it falls
    // outside the top-2 by id order when rate_cents ties).
    $picks = [];
    foreach (range(1, 20) as $offset) {
        Cache::flush();
        CarbonImmutable::setTestNow('2026-12-'.str_pad((string) $offset, 2, '0', STR_PAD_LEFT).' 12:00:00', 'Africa/Johannesburg');
        $picks[] = AdPlacements::for(AdPage::Disciplines, PlacementSlot::CategorySponsor, 1, Division::Handgun)->first()?->id;
    }

    CarbonImmutable::setTestNow();

    expect($picks)->not->toContain($third->id)
        ->and($picks)->toContain($a->id)
        ->and($picks)->toContain($b->id);
});

it('blocks a second creative swap in the same calendar month on the discipline sponsor slot', function () {
    CarbonImmutable::setTestNow('2026-11-30 12:00:00', 'Africa/Johannesburg');

    $slot = makeDivisionSlot();
    $placement = bookBrand($slot, 'Brand A');

    // First edit: fresh creative — allowed, stamps creative_replaced_on.
    $placement->update(['headline' => 'Edited headline']);

    expect($placement->fresh()->creative_replaced_on?->format('Y-m-d'))
        ->toBe(now('Africa/Johannesburg')->toDateString());

    // Second edit later the same month — blocked.
    CarbonImmutable::setTestNow('2026-11-30 14:00:00', 'Africa/Johannesburg');

    $closure = fn () => $placement->update(['headline' => 'Another edit']);

    expect($closure)->toThrow(ValidationException::class);

    CarbonImmutable::setTestNow();
});

it('allows a second creative swap once the month rolls over', function () {
    CarbonImmutable::setTestNow('2026-11-30 12:00:00', 'Africa/Johannesburg');

    $slot = makeDivisionSlot();
    $placement = bookBrand($slot, 'Brand A');
    $placement->update(['headline' => 'First swap']);

    CarbonImmutable::setTestNow('2026-12-01 09:00:00', 'Africa/Johannesburg');

    $placement->update(['headline' => 'Second swap, new month']);

    expect($placement->fresh()->headline)->toBe('Second swap, new month');

    CarbonImmutable::setTestNow();
});

it('bumps the cache version when a placement is saved', function () {
    $slot = makeDivisionSlot();
    $before = (int) (Cache::get(AdPlacements::CACHE_VERSION_KEY) ?? 1);
    bookBrand($slot, 'Brand A');
    $after = (int) (Cache::get(AdPlacements::CACHE_VERSION_KEY) ?? 1);

    expect($after)->toBeGreaterThan($before);
});
