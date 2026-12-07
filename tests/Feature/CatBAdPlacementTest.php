<?php

use App\Enums\AdPage;
use App\Enums\DisciplineFamily;
use App\Enums\ListingStatus;
use App\Enums\PlacementSlot;
use App\Models\AdSlot;
use App\Models\Discipline;
use App\Models\Placement;
use App\Models\Provider;
use App\Support\AdPlacements;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/*
 * Cat B placement. Dirk's R750/month product. Runs under the division
 * sponsor on every /disciplines/{slug} sport page, globally — not
 * scoped by division or discipline. Same 2-3 brand daily rotation and
 * once-per-month creative swap rules as the R2000 division sponsor,
 * but on its own slot so the two never collide in the rotation hash.
 */

beforeEach(function (): void {
    config()->set('coming-soon.enabled', false);
    Cache::flush();
});

function makeCatBSlot(): AdSlot
{
    return AdSlot::query()->firstOrCreate(
        ['page' => AdPage::Disciplines->value, 'slot' => PlacementSlot::CatB->value],
        ['name' => 'Sport page under-fold (Cat B)', 'price_cents' => 75000, 'is_active' => true],
    );
}

function bookCatBBrand(AdSlot $slot, string $brand): Placement
{
    $provider = Provider::factory()->create([
        'status' => ListingStatus::Published,
        'name' => $brand,
    ]);

    // Deliberately no `division` and no `disciplines` attached — a
    // Cat B booking is page-wide, not scoped.
    return Placement::query()->create([
        'provider_id' => $provider->id,
        'ad_slot_id' => $slot->id,
        'slot' => PlacementSlot::CatB,
        'division' => null,
        'headline' => $brand,
        'body' => $brand.' body',
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addYear()->toDateString(),
        'rate_cents' => 75000,
        'is_active' => true,
    ]);
}

it('renders the Cat B ad on a sport page below the division sponsor', function () {
    $slot = makeCatBSlot();
    $placement = bookCatBBrand($slot, 'CatBBrand');

    $discipline = Discipline::factory()->create([
        'slug' => 'precision-rifle',
        'name' => 'Precision Rifle',
        'family' => DisciplineFamily::Rifle,
        'is_published' => true,
    ]);

    $this->get(route('disciplines.show', $discipline->slug))
        ->assertOk()
        ->assertSee($placement->headline);
});

it('renders the same Cat B booking on an unrelated sport page', function () {
    $slot = makeCatBSlot();
    $placement = bookCatBBrand($slot, 'CatBBrand');

    // A different family — handgun — proves the booking is page-wide,
    // not filtered by division or discipline.
    $discipline = Discipline::factory()->create([
        'slug' => 'ipsc-handgun',
        'name' => 'IPSC Handgun',
        'family' => DisciplineFamily::Handgun,
        'is_published' => true,
    ]);

    $this->get(route('disciplines.show', $discipline->slug))
        ->assertOk()
        ->assertSee($placement->headline);
});

it('does not render the Cat B slot on a division main page', function () {
    $slot = makeCatBSlot();
    $placement = bookCatBBrand($slot, 'CatBBrand');

    // The division page is the R2000 sponsor's home. Cat B stays off
    // it — keeps the two products visually distinct and keeps the
    // division-page CPM story clean for the big booking.
    $this->get(route('divisions.show', 'bolt-action-rifle'))
        ->assertOk()
        ->assertDontSee($placement->headline);
});

it('rotates to exactly one Cat B brand per JHB day from up to 3 bookings', function () {
    CarbonImmutable::setTestNow('2026-11-30 12:00:00', 'Africa/Johannesburg');

    $slot = makeCatBSlot();
    bookCatBBrand($slot, 'Brand A');
    bookCatBBrand($slot, 'Brand B');
    bookCatBBrand($slot, 'Brand C');

    $pick = AdPlacements::for(AdPage::Disciplines, PlacementSlot::CatB, 1);
    expect($pick)->toHaveCount(1);

    // Same day, second call — same brand. Covers both the hash
    // stability and the per-day cache.
    $second = AdPlacements::for(AdPage::Disciplines, PlacementSlot::CatB, 1);
    expect($second->first()->id)->toBe($pick->first()->id);

    CarbonImmutable::setTestNow();
});

it('rotates the Cat B brand across successive JHB days', function () {
    // Freeze the clock BEFORE booking so starts_on/ends_on get stamped
    // relative to the test window. Without this, bookCatBBrand uses the
    // real "now" and the rewound 2026-12-01 test days fall before every
    // booking's starts_on, producing an empty candidate pool.
    CarbonImmutable::setTestNow('2026-11-30 12:00:00', 'Africa/Johannesburg');

    $slot = makeCatBSlot();
    bookCatBBrand($slot, 'Brand A');
    bookCatBBrand($slot, 'Brand B');
    bookCatBBrand($slot, 'Brand C');

    $picks = [];
    foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04'] as $day) {
        Cache::flush();
        CarbonImmutable::setTestNow($day.' 12:00:00', 'Africa/Johannesburg');
        $picks[$day] = AdPlacements::for(AdPage::Disciplines, PlacementSlot::CatB, 1)->first()?->id;
    }

    CarbonImmutable::setTestNow();

    // The hash must actually move across days — a static pick would
    // starve the other two brands.
    expect(count(array_unique($picks)))->toBeGreaterThan(1);
});

it('wires the Cat B product in config/advertising.php to a real page+slot', function () {
    // Pins Dirk's rate-card contract: cat_b is no longer "page unassigned".
    // If anyone wipes the page/slot back to null, /advertise will
    // regress to "Confirmed on enquiry" for Cat B — this test is the
    // tripwire.
    expect(config('advertising.products.cat_b.page'))
        ->toBe(AdPage::Disciplines->value)
        ->and(config('advertising.products.cat_b.slot'))
        ->toBe(PlacementSlot::CatB->value)
        ->and(config('advertising.products.cat_b.price_per_month_cents'))
        ->toBe(75000);
});
