<?php

use App\Enums\DisciplineFamily;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Venue;

beforeEach(function () {
    $this->withoutVite();
});

// 1. Header search icon points at the real /search page.

it('wires the header search icon to the /search page with a clear label', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)
        ->toContain('class="nav-search" href="'.route('search').'" aria-label="Search the site"');
});

// 2. Homepage rail heading is <h2> and precedes the next section <h2>.

it('renders the homepage weekend rail as an h2 above the next section', function () {
    Event::factory()->confirmed()->create([
        'title' => 'Highveld Club Match',
        'starts_at' => now()->addDays(30),
    ]);

    $html = $this->get(route('home'))->assertOk()->getContent();

    $railOpen = strpos($html, 'class="rail-head"');
    expect($railOpen)->not->toBeFalse();

    $railHeading = substr($html, $railOpen, 200);
    expect($railHeading)->toContain('<h2>')->not->toContain('<h3>');

    // The rail h2 must precede the next section h2 ("What are you interested in?").
    $railH2 = strpos($html, '<h2>', $railOpen);
    $divisionsH2 = strpos($html, '<h2>What are you interested in?</h2>');
    expect($railH2)->not->toBeFalse()->toBeLessThan($divisionsH2);
});

// 3. Correction form controls are bound to labels on event, club and range pages.

it('binds visible labels to the correction form on an event, club and range page', function () {
    $club = Organisation::factory()->verified()->create([
        'slug' => 'audit-club',
        'name' => 'Audit Club',
        'type' => OrganisationType::Club,
        'status' => ListingStatus::Published,
    ]);
    $venue = Venue::factory()->create([
        'slug' => 'audit-range',
        'name' => 'Audit Range',
        'status' => ListingStatus::Published,
    ]);
    $event = Event::factory()->confirmed()->create([
        'slug' => 'audit-event',
        'title' => 'Audit Match',
        'host_organisation_id' => $club->id,
        'venue_id' => $venue->id,
    ]);

    $urls = [
        route('events.show', $event->slug),
        route('clubs.show', $club->slug),
        route('ranges.show', $venue->slug),
    ];

    // Visible-to-control label mapping: field name → id stem.
    $bindings = [
        'reason' => 'correction-reason',
        'details' => 'correction-details',
        'submitter_name' => 'correction-name',
        'submitter_email' => 'correction-email',
    ];

    foreach ($urls as $url) {
        $html = $this->get($url)->assertOk()->getContent();

        foreach ($bindings as $name => $idStem) {
            // Each named control must have an id with the subject
            // scope, and there must be a <label for> pointing at an
            // id with the same stem.
            preg_match('/\sname="'.preg_quote($name, '/').'"/i', $html, $nameHit)
                && preg_match('/\sid="('.$idStem.'-[a-z0-9_-]+)"/i', $html, $idHit);

            expect($idHit[1] ?? null)->not->toBeNull("Control $name has no scoped id");
            expect($html)->toContain('<label for="'.$idHit[1].'">');
        }
    }
});

// 4. ?province=Gauteng selects Gauteng in the calendar select, not "Any province".

it('normalises a non-canonical province slug on the calendar so the select agrees with the chip', function () {
    Event::factory()->confirmed()->create([
        'title' => 'Gauteng Match',
        'starts_at' => now()->addWeek(),
    ]);

    $html = $this->get(route('calendar', ['province' => 'Gauteng']))->assertOk()->getContent();

    // Gauteng is selected in the <select>, not "Any province". Blade
    // renders @if(...) selected @endif with surrounding whitespace, so
    // match the pattern instead of an exact substring.
    expect($html)->toMatch('/<option value="gauteng"\s+selected\s*>Gauteng<\/option>/');
});

// 5a. Ranges accept Western-Cape as an alias for western-cape.

it('accepts a hyphenated or capitalised province alias on the ranges index', function () {
    Venue::factory()->create([
        'slug' => 'cape-range',
        'name' => 'Cape Range',
        'status' => ListingStatus::Published,
        'province' => Province::WesternCape,
    ]);
    Venue::factory()->create([
        'slug' => 'gauteng-range',
        'name' => 'Gauteng Range',
        'status' => ListingStatus::Published,
        'province' => Province::Gauteng,
    ]);

    $this->get(route('ranges.index', ['province' => 'Western-Cape']))
        ->assertOk()
        ->assertSee('Cape Range')
        ->assertDontSee('Gauteng Range');
});

// 5b. Unknown province + visitors=1 does not silently broaden the result set.

it('does not broaden the ranges result set when the province value is unknown', function () {
    Venue::factory()->create([
        'slug' => 'visitors-open',
        'name' => 'Open Visitors Range',
        'status' => ListingStatus::Published,
        'province' => Province::Gauteng,
        'access' => VenueAccess::Public,
    ]);

    $this->get(route('ranges.index', ['province' => 'Atlantis', 'visitors' => 1]))
        ->assertOk()
        ->assertDontSee('Open Visitors Range')
        ->assertSee('is not a South African province');
});

// 6. Map page lists an upcoming match with no linked range.

it('lists upcoming matches with no linked range on the map page', function () {
    $club = Organisation::factory()->create([
        'slug' => 'unlinked-club',
        'name' => 'Unlinked Club',
        'type' => OrganisationType::Club,
        'status' => ListingStatus::Published,
    ]);

    Event::factory()->confirmed()->create([
        'slug' => 'unlinked-match',
        'title' => 'Match Without A Range',
        'host_organisation_id' => $club->id,
        'venue_id' => null,
        'starts_at' => now()->addWeek(),
    ]);

    $this->get(route('map'))
        ->assertOk()
        ->assertSee('Upcoming matches with no linked range')
        ->assertSee('Match Without A Range')
        ->assertSee(route('events.show', 'unlinked-match'), false);
});

// 7. Feed empty state links to the magazine.

it('shows a magazine link in the activity feed empty state', function () {
    $this->get(route('feed'))
        ->assertOk()
        ->assertDontSee('No published articles yet.')
        ->assertSee(route('magazines.index'), false)
        ->assertSee('Read the magazine');
});

// 8. Related-match cards on an event page do not repeat the save label.

it('does not repeat the primary save label on related match cards', function () {
    $discipline = Discipline::factory()->create([
        'slug' => 'audit-discipline',
        'name' => 'Audit Discipline',
        'family' => DisciplineFamily::Rifle,
        'is_published' => true,
    ]);

    $host = Organisation::factory()->create([
        'slug' => 'audit-host',
        'name' => 'Audit Host',
        'type' => OrganisationType::Club,
        'status' => ListingStatus::Published,
    ]);

    $main = Event::factory()->confirmed()->create([
        'slug' => 'audit-main-match',
        'title' => 'Audit Main Match',
        'host_organisation_id' => $host->id,
        'starts_at' => now()->addWeek(),
    ]);
    $main->syncDisciplines([$discipline->id], $discipline->id);

    // Need >= 3 related to render x-event-card (compact row path for < 3).
    foreach (range(1, 3) as $index) {
        $related = Event::factory()->confirmed()->create([
            'slug' => 'audit-related-'.$index,
            'title' => 'Audit Related '.$index,
            'host_organisation_id' => $host->id,
            'starts_at' => now()->addWeeks(1 + $index),
        ]);
        $related->syncDisciplines([$discipline->id], $discipline->id);
    }

    $html = $this->get(route('events.show', $main->slug))->assertOk()->getContent();

    // The main event page keeps one save CTA. The related-match grid
    // must not reprint the long label beside each card.
    $saveLabelCount = substr_count($html, 'Save to my Shooting Sports account');
    expect($saveLabelCount)->toBeLessThanOrEqual(1);
});

// 9. Terms page no longer contains the draft sentence.

it('no longer labels the terms page as a draft intended for attorney review', function () {
    $this->get(route('terms'))
        ->assertOk()
        ->assertSee('Terms of Use')
        ->assertDontSee('Draft for public use')
        ->assertDontSee('Intended for attorney review');
});

// 10. Province resolver accepts canonical slug, enum value, label, and code.

it('resolves known province aliases case-insensitively', function () {
    expect(Province::resolve('gauteng'))->toBe(Province::Gauteng)
        ->and(Province::resolve('Gauteng'))->toBe(Province::Gauteng)
        ->and(Province::resolve('GP'))->toBe(Province::Gauteng)
        ->and(Province::resolve('western-cape'))->toBe(Province::WesternCape)
        ->and(Province::resolve('Western-Cape'))->toBe(Province::WesternCape)
        ->and(Province::resolve('western_cape'))->toBe(Province::WesternCape)
        ->and(Province::resolve('Western Cape'))->toBe(Province::WesternCape)
        ->and(Province::resolve('KwaZulu-Natal'))->toBe(Province::KwaZuluNatal)
        ->and(Province::resolve(''))->toBeNull()
        ->and(Province::resolve(null))->toBeNull()
        ->and(Province::resolve('Atlantis'))->toBeNull();
});
