<?php

use App\Enums\DisciplineFamily;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Livewire\CalendarFilter;
use App\Livewire\MatchFinder;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Venue;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
});

// ---- Bundle 2 -----------------------------------------------------

// ---- Distance filter restored with real venue pins ---------------

it('hero MatchFinder exposes near + radius and Use my location', function () {
    Livewire::test(MatchFinder::class)
        ->assertSee('Near town')
        ->assertSee('Within')
        ->assertSee('Any distance')
        ->assertSee('Use my location');
});

it('MatchFinder submit includes near + radius when both set', function () {
    Livewire::test(MatchFinder::class)
        ->set('discipline', 'ipsc-handgun')
        ->set('near', 'Centurion')
        ->set('radius', '100')
        ->call('search')
        ->assertRedirect(route('calendar', [
            'discipline' => 'ipsc-handgun',
            'near' => 'Centurion',
            'radius' => '100',
        ]));
});

it('MatchFinder drops radius when no origin is set', function () {
    Livewire::test(MatchFinder::class)
        ->set('radius', '150')
        ->call('search')
        ->assertRedirect(route('calendar'));
});
// #2 + #14 Chip state + result count + clear filters
it('CalendarFilter renders an active-filter chip when discipline URL param is set', function () {
    Discipline::factory()->create(['slug' => 'ipsc-handgun', 'name' => 'IPSC Handgun', 'is_published' => true]);

    Livewire::test(CalendarFilter::class, ['discipline' => 'ipsc-handgun'])
        ->assertSee('IPSC Handgun')
        ->assertSee('Filtered:');
});

it('CalendarFilter hasActiveFilters is false on defaults, true on any filter', function () {
    $c = Livewire::test(CalendarFilter::class);

    expect($c->instance()->hasActiveFilters())->toBeFalse();

    $c->set('family', 'rifle');
    expect($c->instance()->hasActiveFilters())->toBeTrue();

    $c->set('family', 'all')->set('confirmed', true);
    expect($c->instance()->hasActiveFilters())->toBeTrue();
});

it('CalendarFilter clearAll resets every filter to default', function () {
    Livewire::test(CalendarFilter::class)
        ->set('family', 'rifle')
        ->set('novice', true)
        ->set('confirmed', true)
        ->set('discipline', 'ipsc-handgun')
        ->set('province', 'gauteng')
        ->set('from', '2026-01-01')
        ->set('to', '2026-12-31')
        ->set('weekend', true)
        ->set('kind', 'training')
        ->call('clearAll')
        ->assertSet('family', 'all')
        ->assertSet('novice', false)
        ->assertSet('confirmed', false)
        ->assertSet('weekend', false)
        ->assertSet('kind', null)
        ->assertSet('discipline', null)
        ->assertSet('province', null)
        ->assertSet('from', null)
        ->assertSet('to', null);
});

it('CalendarFilter renders singular "1 match" when result count is 1', function () {
    $host = Organisation::factory()->create(['status' => ListingStatus::Published, 'type' => OrganisationType::Club]);
    Event::factory()->create([
        'host_organisation_id' => $host->id,
        'status' => 'confirmed',
        'starts_at' => now()->addDays(3),
    ]);

    Livewire::test(CalendarFilter::class)
        ->assertSee('1 match')
        ->assertDontSee('1 matches');
});

it('CalendarFilter renders plural "N matches" when count > 1', function () {
    $host = Organisation::factory()->create(['status' => ListingStatus::Published, 'type' => OrganisationType::Club]);
    Event::factory()->count(3)->create([
        'host_organisation_id' => $host->id,
        'status' => 'confirmed',
        'starts_at' => now()->addDays(3),
    ]);

    Livewire::test(CalendarFilter::class)
        ->assertSee('3 matches');
});

it('CalendarFilter shows Clear all only when a filter is active', function () {
    Livewire::test(CalendarFilter::class)
        ->assertDontSee('Clear all')
        ->set('family', 'rifle')
        ->assertSee('Clear all');
});

// ---- Bundle 3 -----------------------------------------------------

// #11 Discover sort by upcoming count
it('Discover index sorts disciplines by upcoming count desc then name', function () {
    // Three disciplines with different upcoming counts. The one with
    // the most upcoming matches should render first.
    $a = Discipline::factory()->create(['name' => 'Alpha', 'family' => DisciplineFamily::Rifle, 'is_published' => true, 'parent_id' => null]);
    $b = Discipline::factory()->create(['name' => 'Bravo', 'family' => DisciplineFamily::Handgun, 'is_published' => true, 'parent_id' => null]);
    $c = Discipline::factory()->create(['name' => 'Charlie', 'family' => DisciplineFamily::Shotgun, 'is_published' => true, 'parent_id' => null]);

    $host = Organisation::factory()->create(['status' => ListingStatus::Published, 'type' => OrganisationType::Club]);

    // Bravo gets 3 events, Alpha gets 1, Charlie gets 0.
    Event::factory()->count(3)->confirmed()->create([
        'host_organisation_id' => $host->id,
        'starts_at' => now()->addDays(5),
    ])->each(fn ($e) => $e->disciplines()->attach($b));

    Event::factory()->create([
        'host_organisation_id' => $host->id,
        'status' => 'confirmed',
        'starts_at' => now()->addDays(5),
    ])->disciplines()->attach($a);

    $response = $this->get(route('disciplines.index'));

    $html = $response->getContent();
    $bPos = strpos($html, 'Bravo');
    $aPos = strpos($html, 'Alpha');
    $cPos = strpos($html, 'Charlie');

    expect($bPos)->toBeLessThan($aPos)   // 3 > 1
        ->and($aPos)->toBeLessThan($cPos); // 1 > 0
});

it('Discover renders "No matches listed yet" copy on zero-upcoming tiles', function () {
    Discipline::factory()->create(['name' => 'Empty Sport', 'is_published' => true, 'parent_id' => null]);

    $this->get(route('disciplines.index'))
        ->assertSee('Empty Sport')
        ->assertSee('No matches listed yet')
        ->assertSee('Show all', false);

    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('.disc-more:not([open]) > .disc-grid { display: none; }');
});

// #12 Industry always linked (SEO reconnect /suppliers into the graph)
it('layout always shows the Suppliers footer and nav links', function () {
    $html = $this->get(route('home'))->getContent();

    // Nav bar + footer + mobile drawer each ship one Suppliers link
    // to the same /suppliers URL. Substring count instead of markup
    // shape so the exact tag attributes don't matter.
    expect(substr_count($html, 'href="'.route('suppliers.index').'"'))->toBeGreaterThanOrEqual(2)
        ->and(substr_count($html, '>Suppliers<'))->toBeGreaterThanOrEqual(2);
});

it('homepage hides the "Suppliers" hero stat when directory is not populated', function () {
    // Zero providers.
    $html = $this->get(route('home'))->getContent();

    // Bundle A #4: traction stats only — no Suppliers, no Provinces.
    expect($html)->toContain('>Matches<')
        ->and($html)->toContain('>Clubs<')
        ->and($html)->toContain('clubs listed')
        ->and($html)->not->toContain('<span>Suppliers</span>')
        ->and($html)->not->toContain('<span>Provinces</span>');
});

// #13 Ad slot moves + hide-when-vacant
it('the calendar page renders the ad-slot below the Livewire filter component with hide-when-vacant', function () {
    $view = file_get_contents(resource_path('views/public/calendar.blade.php'));

    // Ad slot is positioned AFTER the livewire component and gates on
    // hide-when-vacant so a vacant slot renders nothing above results.
    $liveWirePos = strpos($view, '<livewire:calendar-filter');
    $adPos = strpos($view, '<x-ad-slot');

    expect($liveWirePos)->toBeInt()
        ->and($adPos)->toBeInt()
        ->and($adPos)->toBeGreaterThan($liveWirePos)
        ->and($view)->toContain('hide-when-vacant');
});

it('the ranges page renders the ad-slot with hide-when-vacant', function () {
    $view = file_get_contents(resource_path('views/public/ranges/index.blade.php'));

    expect($view)->toContain('hide-when-vacant');
});

it('the suppliers page renders the ad-slot with hide-when-vacant', function () {
    $view = file_get_contents(resource_path('views/public/suppliers/index.blade.php'));

    expect($view)->toContain('hide-when-vacant');
});

// ---- Regression sanity --------------------------------------------

it('CalendarFilter accepts bookmarked radius + near params', function () {
    Livewire::test(CalendarFilter::class, ['radius' => '150', 'near' => 'Pretoria'])
        ->assertSet('radius', '150')
        ->assertSet('near', 'Pretoria')
        ->assertOk();
});
