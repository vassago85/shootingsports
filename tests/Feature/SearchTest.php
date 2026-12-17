<?php

use App\Enums\EventStatus;
use App\Enums\ListingStatus;
use App\Enums\ProviderCategory;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Provider;
use App\Models\Venue;
use App\Support\SearchTokens;

beforeEach(function (): void {
    $this->withoutVite();
    config()->set('coming-soon.enabled', false);
});

// ---- Tokeniser unit tests ------------------------------------------

it('lowercases, splits and dedupes tokens', function () {
    expect(SearchTokens::from('NG Gemeente  Gong GONG'))->toBe(['ng', 'gemeente', 'gong']);
});

it('drops tokens shorter than two characters', function () {
    expect(SearchTokens::from('a bb c ddd'))->toBe(['bb', 'ddd']);
});

it('caps at six tokens', function () {
    expect(SearchTokens::from('aa bb cc dd ee ff gg hh'))->toHaveCount(6);
});

it('returns an empty list for null, empty or whitespace input', function () {
    expect(SearchTokens::from(null))->toBe([])
        ->and(SearchTokens::from(''))->toBe([])
        ->and(SearchTokens::from('   '))->toBe([]);
});

it('escapes SQL LIKE wildcards in the user input', function () {
    expect(SearchTokens::likePattern('50% off'))->toBe('%50\% off%')
        ->and(SearchTokens::likePattern('a_b'))->toBe('%a\_b%');
});

// ---- Page render ---------------------------------------------------

it('renders the search page with an input and prompt when no query is given', function () {
    $this->get(route('search'))
        ->assertOk()
        ->assertSee('Search Shooting Sports')
        ->assertSee('images/pages/search.jpg', false)
        ->assertSee('Hands typing a search on a laptop', false)
        ->assertSee('name="q"', false)
        ->assertSee('Type a name, place or sport');
});

it('shows a friendly empty state when nothing matches', function () {
    $this->get(route('search', ['q' => 'xzxzxzxz nothing matches']))
        ->assertOk()
        ->assertSee('Nothing matched')
        ->assertSee('Clubs')
        ->assertSee('Ranges');
});

// ---- End-to-end: the user's canonical query ------------------------

it('finds NG Gemeente Delmas Gongskiet when the user searches "ng gemeente gong shoot"', function () {
    $host = Organisation::factory()->create([
        'name' => 'NG Gemeente Delmas',
        'slug' => 'ng-gemeente-delmas',
        'status' => ListingStatus::Published,
    ]);

    // Upcoming event whose title doesn't include every token on its
    // own — "shoot" only matches via the title ("Gongskiet" doesn't
    // contain "shoot") so to make the test honest we put the fourth
    // token in the description, where the controller does look.
    $event = Event::factory()->create([
        'title' => 'NG Gemeente Delmas Gongskiet',
        'slug' => 'ng-gemeente-delmas-gongskiet',
        'host_organisation_id' => $host->id,
        'status' => EventStatus::Confirmed,
        'starts_at' => now()->addWeeks(2),
        'description' => 'A friendly steel-plate shoot at the church range.',
    ]);

    // Only the event matches all four tokens — "ng" and "gemeente"
    // via the host organisation's name, "gong" via the event title,
    // "shoot" via the description. The host club on its own contains
    // "ng" and "gemeente" but not "gong" or "shoot", so AND-matching
    // correctly does not surface the club for this query.
    $this->get(route('search', ['q' => 'ng gemeente gong shoot']))
        ->assertOk()
        ->assertSee('NG Gemeente Delmas Gongskiet')
        ->assertSee(route('events.show', $event->slug), false);
});

it('matches a club on its own text when every token is in its row', function () {
    $host = Organisation::factory()->create([
        'name' => 'NG Gemeente Delmas',
        'slug' => 'ng-gemeente-delmas',
        'status' => ListingStatus::Published,
        'description' => 'A small-town congregation that runs a monthly gong shoot.',
    ]);

    $this->get(route('search', ['q' => 'ng gemeente gong shoot']))
        ->assertOk()
        ->assertSee('NG Gemeente Delmas')
        ->assertSee(route('clubs.show', $host->slug), false);
});

// ---- AND semantics across tokens -----------------------------------

it('requires every token to appear somewhere before a row matches', function () {
    Organisation::factory()->create([
        'name' => 'Delmas Rifle Club',
        'slug' => 'delmas-rifle-club',
        'status' => ListingStatus::Published,
        'description' => 'A friendly rural club.',
    ]);

    // All tokens appear in the row above — "delmas" in name, "rifle"
    // in name, "friendly" in description — so it must match.
    $this->get(route('search', ['q' => 'delmas rifle friendly']))
        ->assertOk()
        ->assertSee('Delmas Rifle Club');

    // "elephant" appears nowhere on the row, so the whole query must
    // fail to match even though "delmas" and "rifle" would on their own.
    $this->get(route('search', ['q' => 'delmas rifle elephant']))
        ->assertOk()
        ->assertSee('Nothing matched')
        ->assertDontSee('Delmas Rifle Club');
});

// ---- Status / scope filters ----------------------------------------

it('does not return past events', function () {
    $host = Organisation::factory()->create([
        'name' => 'Boshoek',
        'slug' => 'boshoek',
        'status' => ListingStatus::Published,
    ]);

    Event::factory()->create([
        'title' => 'Historical Boshoek Gongskiet',
        'slug' => 'historical-boshoek-gongskiet',
        'host_organisation_id' => $host->id,
        'status' => EventStatus::Confirmed,
        'starts_at' => now()->subMonth(),
        'ends_at' => now()->subMonth()->addDays(2),
    ]);

    $this->get(route('search', ['q' => 'boshoek gongskiet']))
        ->assertOk()
        ->assertDontSee('Historical Boshoek Gongskiet');
});

it('does not return draft events', function () {
    $host = Organisation::factory()->create(['status' => ListingStatus::Published]);

    Event::factory()->draft()->create([
        'title' => 'Secret Draft Zebra Shoot',
        'host_organisation_id' => $host->id,
        'starts_at' => now()->addWeek(),
    ]);

    $this->get(route('search', ['q' => 'zebra']))
        ->assertOk()
        ->assertDontSee('Secret Draft Zebra Shoot');
});

it('does not return pending or archived clubs, ranges, or suppliers', function () {
    Organisation::factory()->create(['name' => 'Pending Zebra Club', 'status' => ListingStatus::Pending]);
    Venue::factory()->create(['name' => 'Archived Zebra Range', 'status' => ListingStatus::Archived]);
    Provider::factory()->create([
        'name' => 'Pending Zebra Shop',
        'status' => ListingStatus::Pending,
        'category' => ProviderCategory::Dealer,
    ]);

    $this->get(route('search', ['q' => 'zebra']))
        ->assertOk()
        ->assertSee('Nothing matched');
});

it('does not list distributor suppliers (advertising accounts only)', function () {
    Provider::factory()->create([
        'name' => 'Zebra Distribution Africa',
        'status' => ListingStatus::Published,
        'category' => ProviderCategory::Distributor,
    ]);

    $this->get(route('search', ['q' => 'zebra']))
        ->assertOk()
        ->assertSee('Nothing matched');
});

// ---- Grouping in results -------------------------------------------

it('groups results under the right headings', function () {
    Organisation::factory()->create(['name' => 'Zebra Shooting Club', 'status' => ListingStatus::Published]);
    Venue::factory()->create(['name' => 'Zebra Mountain Range', 'status' => ListingStatus::Published]);
    Provider::factory()->create([
        'name' => 'Zebra Gun Shop',
        'status' => ListingStatus::Published,
        'category' => ProviderCategory::Dealer,
    ]);

    $this->get(route('search', ['q' => 'zebra']))
        ->assertOk()
        ->assertSee('Clubs &amp; associations', false)
        ->assertSee('Ranges')
        ->assertSee('Suppliers')
        ->assertSee('Zebra Shooting Club')
        ->assertSee('Zebra Mountain Range')
        ->assertSee('Zebra Gun Shop');
});

// ---- Nav wiring ----------------------------------------------------

it('points the nav magnifying glass at /search', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('search').'"', false)
        ->assertSee('Search the site');
});
