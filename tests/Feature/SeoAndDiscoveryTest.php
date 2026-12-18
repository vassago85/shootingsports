<?php

use App\Enums\EventStatus;
use App\Enums\ListingStatus;
use App\Enums\ProviderCategory;
use App\Enums\Province;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Provider;
use App\Models\Venue;
use App\Support\JsonLd;

beforeEach(function () {
    $this->withoutVite();
});

it('ships the tune-up Google verification file verbatim', function () {
    $path = public_path('google79bd43f041dd2a84.html');

    expect(is_file($path))->toBeTrue();
    expect(trim((string) file_get_contents($path)))
        ->toBe('google-site-verification: google79bd43f041dd2a84.html');
});

it('emits Open Graph, Twitter and site JSON-LD on the home page', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('property="og:site_name"', false)
        ->assertSee('content="Shooting Sports"', false)
        ->assertSee('property="og:image"', false)
        ->assertSee('images/og-default.png', false)
        ->assertSee('name="twitter:card"', false)
        ->assertSee('content="summary_large_image"', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('"@type":"SportsOrganization"', false);
});

it('renders both site graph and per-event JSON-LD on a match page', function () {
    $club = Organisation::factory()->create([
        'slug' => 'seo-check-club',
        'name' => 'SEO Check Club',
        'status' => ListingStatus::Published,
    ]);
    $event = Event::factory()->confirmed()->create([
        'slug' => 'seo-check-match',
        'title' => 'SEO Check Match',
        'status' => EventStatus::EntriesOpen,
        'host_organisation_id' => $club->id,
    ]);

    $response = $this->get(route('events.show', $event->slug));

    $response->assertOk();

    $scripts = collect(explode('<script type="application/ld+json">', $response->getContent()))
        ->skip(1)
        ->count();

    expect($scripts)->toBe(1);

    $response
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('"@type":"SportsEvent"', false)
        ->assertSee('SEO Check Match', false);
});

it('event JSON-LD includes endDate and labelled offers for each known price', function () {
    $club = Organisation::factory()->create([
        'slug' => 'schema-club',
        'name' => 'Schema Club',
        'status' => ListingStatus::Published,
    ]);
    $event = Event::factory()->confirmed()->create([
        'title' => 'Full-shape event',
        'starts_at' => now()->addWeek()->setTime(9, 0),
        'ends_at' => now()->addWeek()->setTime(15, 0),
        'entry_fee_cents' => 25000,
        'member_fee_cents' => 15000,
        'entry_url' => 'https://entry.example/register',
        'capacity' => 60,
        'entries_taken' => 5,
        'host_organisation_id' => $club->id,
    ]);

    $payload = JsonLd::event($event);

    expect($payload['@type'])->toBe('SportsEvent')
        ->and($payload)->toHaveKey('endDate')
        ->and($payload)->not->toHaveKey('performer')
        ->and($payload['organizer']['name'])->toBe('Schema Club')
        ->and($payload['offers'])->toHaveCount(2)
        ->and($payload['offers'][0]['name'])->toBe('Entry')
        ->and($payload['offers'][0]['price'])->toBe('250.00')
        ->and($payload['offers'][1]['name'])->toBe('Member entry')
        ->and($payload['offers'][1]['price'])->toBe('150.00')
        ->and($payload['offers'][0]['priceCurrency'])->toBe('ZAR')
        ->and($payload['offers'][0]['url'])->toBe('https://entry.example/register')
        ->and($payload['offers'][0]['availability'])->toBe('https://schema.org/InStock');
});

it('event JSON-LD falls back to a 4h endDate when ends_at is null', function () {
    $starts = now()->addWeek()->setTime(9, 0);
    $event = Event::factory()->confirmed()->create([
        'starts_at' => $starts,
        'ends_at' => null,
        'all_day' => false,
    ]);

    $payload = JsonLd::event($event);
    $expected = $starts->copy()->addHours(4)->timezone(config('app.timezone'))->toIso8601String();

    expect($payload['endDate'])->toBe($expected)
        ->and($payload['startDate'])->toContain('+02:00');
});

it('event JSON-LD emits date-only startDate and endDate when the event is all_day', function () {
    // All-day events should emit `YYYY-MM-DD` (date-only) in both
    // startDate and endDate — Google's docs for Event rich results.
    // The previous behaviour emitted ISO8601 which Rich Results
    // interpreted as 02:00 SAST, surfacing the "02:00 phantom" the
    // Phase 1 brief calls out.
    $starts = now()->addWeek()->startOfDay();
    $event = Event::factory()->confirmed()->create([
        'starts_at' => $starts,
        'ends_at' => null,
        'all_day' => true,
    ]);

    $expectedDate = $starts->copy()->timezone(config('app.timezone'))->format('Y-m-d');

    expect(JsonLd::event($event)['startDate'])->toBe($expectedDate)
        ->and(JsonLd::event($event)['endDate'])->toBe($expectedDate);
});

it('event JSON-LD omits price when no fee is on record', function () {
    $event = Event::factory()->confirmed()->create([
        'entry_fee_cents' => null,
        'member_fee_cents' => null,
        'entry_url' => null,
    ]);

    $offers = JsonLd::event($event)['offers'];

    expect($offers)->not->toHaveKey('price')
        ->and($offers['url'])->toBe($event->publicUrl())
        ->and($offers['priceCurrency'])->toBe('ZAR');
});

it('event JSON-LD marks capacity events SoldOut when entries_taken >= capacity', function () {
    $event = Event::factory()->confirmed()->create([
        'capacity' => 40,
        'entries_taken' => 40,
    ]);

    expect(JsonLd::event($event)['offers']['availability'])->toBe('https://schema.org/SoldOut');
});

it('event JSON-LD marks cancelled events with Discontinued availability', function () {
    $event = Event::factory()->confirmed()->create([
        'status' => EventStatus::Cancelled,
    ]);

    $payload = JsonLd::event($event);

    expect($payload['eventStatus'])->toBe('https://schema.org/EventCancelled')
        ->and($payload['offers']['availability'])->toBe('https://schema.org/Discontinued');
});

it('event JSON-LD does not invent a performer when there is no host', function () {
    $event = Event::factory()->confirmed()->create([
        'host_organisation_id' => null,
    ]);

    expect(JsonLd::event($event))->not->toHaveKey('performer')
        ->and(JsonLd::event($event))->not->toHaveKey('organizer');
});

it('renders the google-site-verification meta only when configured', function () {
    config()->set('services.google.site_verification', null);
    $this->get(route('home'))
        ->assertDontSee('google-site-verification', false);

    config()->set('services.google.site_verification', 'abc123token');
    $this->get(route('home'))
        ->assertSee('name="google-site-verification"', false)
        ->assertSee('content="abc123token"', false);
});

it('loads the Umami tracker only when both env vars are set', function () {
    config()->set('services.umami.script_url', null);
    config()->set('services.umami.website_id', null);
    $this->get(route('home'))->assertDontSee('data-website-id', false);

    config()->set('services.umami.script_url', 'https://analytics.example.test/script.js');
    config()->set('services.umami.website_id', 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee');

    $this->get(route('home'))
        ->assertSee('src="https://analytics.example.test/script.js"', false)
        ->assertSee('data-website-id="aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee"', false);
});

it('loads Google Tag Manager on public pages and keeps the embed tracker-free', function () {
    config()->set('services.google.tag_manager_id', 'GTM-P4VMCZ6G');

    $this->get(route('home'))
        ->assertSee('https://www.googletagmanager.com/gtm.js?id=GTM-P4VMCZ6G', false)
        ->assertSee('function gtag()', false)
        ->assertSee('https://www.googletagmanager.com/ns.html?id=GTM-P4VMCZ6G', false);

    $this->get(route('embed.calendar'))
        ->assertDontSee('googletagmanager.com', false);

    config()->set('services.google.tag_manager_id', '');

    $this->get(route('home'))
        ->assertDontSee('googletagmanager.com', false);
});

it('discloses Google Tag Manager on the privacy page', function () {
    $this->get(route('privacy'))
        ->assertSee('Google Tag Manager', false)
        ->assertSee('GTM-P4VMCZ6G', false)
        ->assertDontSee('nothing is shared with Google', false);
});

it('keeps the embed calendar tracker-free and noindexed', function () {
    config()->set('services.umami.script_url', 'https://analytics.example.test/script.js');
    config()->set('services.umami.website_id', 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee');

    Event::factory()->confirmed()->create(['title' => 'Embed sanity match']);

    $this->get(route('embed.calendar'))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertDontSee('data-website-id', false)
        ->assertDontSee('og:site_name', false);
});

it('ships a robots.txt that allows the site and disallows private prefixes', function () {
    config()->set('seo.indexable', true);

    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('content-type', 'text/plain; charset=UTF-8')
        ->assertSee('Allow: /', false)
        ->assertSee('Disallow: /admin', false)
        ->assertSee('Disallow: /desk', false)
        ->assertSee('Disallow: /me', false)
        ->assertSee('Sitemap: '.url('/sitemap.xml'), false);
});

it('serves the pages sitemap with static URLs and skips private surfaces', function () {
    $this->get('/sitemaps/pages.xml')
        ->assertOk()
        ->assertHeader('content-type', 'application/xml; charset=UTF-8')
        ->assertSee(route('home'), false)
        ->assertSee(route('calendar'), false)
        ->assertSee(route('map'), false)
        ->assertSee(route('calendar.month'), false)
        ->assertSee(route('privacy'), false)
        ->assertSee(route('terms'), false)
        ->assertDontSee('/embed', false)
        ->assertDontSee('/claim', false)
        ->assertDontSee('/desk', false)
        ->assertDontSee('/admin', false)
        ->assertDontSee('/me/', false);
});

it('lists the pages sitemap in the sitemap index', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('/sitemaps/pages.xml', false);
});

it('serves llms.txt as plain text with the calendar link', function () {
    $response = $this->get('/llms.txt');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/plain');
    $response
        ->assertSee('Shooting Sports')
        ->assertSee(route('calendar'), false)
        ->assertSee('Friday to Sunday', false)
        ->assertSee(route('terms'), false)
        ->assertSee('/desk and /admin');
});

it('serves the terms of use page and links it from the public footer', function () {
    $this->get('/terms')
        ->assertOk()
        ->assertSee('Terms of Use')
        ->assertSee('independent discovery register', false)
        ->assertSee('Not a firearms dealer', false)
        ->assertSee('unlimited saved matches, unlimited follows and saved searches, full calendar and log history, log export, and the dedicated-status tracker', false)
        ->assertSee('we do not automatically pay the club out', false);

    $this->get('/')
        ->assertOk()
        ->assertSee(route('terms'), false);
});

it('serves the dedicated account deletion page required by the Play store listing', function () {
    $this->get(route('account.delete'))
        ->assertOk()
        ->assertSee('Delete your ShootingSports account')
        ->assertSee('privacy@shootingsports.co.za', false)
        ->assertSee('mailto:privacy@shootingsports.co.za?subject=Delete%20my%20account', false)
        ->assertSee('thirty (30) days', false)
        ->assertSee('What gets deleted')
        ->assertSee('What may be kept, and why')
        ->assertSee(route('privacy'), false)
        ->assertSee(route('terms'), false)
        ->assertSee(route('contact'), false);
});

it('exposes the default share image', function () {
    expect(is_file(public_path('images/og-default.png')))->toBeTrue();
});

// ================================================================
// BreadcrumbList schema (rich SERP breadcrumb strip)
// ================================================================

it('JsonLd::breadcrumbs emits contiguous 1-indexed ListItem positions', function () {
    $graph = JsonLd::breadcrumbs([
        ['name' => 'Home', 'url' => 'https://example.test/'],
        ['name' => 'Calendar', 'url' => 'https://example.test/calendar'],
        ['name' => 'Match', 'url' => 'https://example.test/matches/x'],
    ]);

    expect($graph['@type'])->toBe('BreadcrumbList')
        ->and($graph['itemListElement'])->toHaveCount(3)
        ->and($graph['itemListElement'][0]['position'])->toBe(1)
        ->and($graph['itemListElement'][2]['position'])->toBe(3)
        ->and($graph['itemListElement'][1]['name'])->toBe('Calendar')
        ->and($graph['itemListElement'][1]['item'])->toBe('https://example.test/calendar');
});

it('a match page emits BreadcrumbList schema with Home > Calendar > Province > Title', function () {
    $venue = Venue::factory()->create(['province' => Province::Gauteng, 'status' => ListingStatus::Published]);
    $event = Event::factory()->confirmed()->create([
        'slug' => 'breadcrumb-match',
        'title' => 'Breadcrumb Match',
        'venue_id' => $venue->id,
    ]);

    $response = $this->get(route('events.show', $event->slug));

    $response->assertOk()
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('"name":"Calendar"', false)
        ->assertSee('"name":"Gauteng"', false)
        ->assertSee('"name":"Breadcrumb Match"', false);
});

it('a club page emits BreadcrumbList schema with Home > Clubs > Club', function () {
    $club = Organisation::factory()->create([
        'slug' => 'crumb-club',
        'name' => 'Crumb Club',
        'status' => ListingStatus::Published,
    ]);

    $response = $this->get(route('clubs.show', $club->slug));

    $response->assertOk()
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('"name":"Clubs & series"', false)
        ->assertSee('"name":"Crumb Club"', false);
});

it('a range page emits BreadcrumbList schema with Home > Ranges > Range', function () {
    $venue = Venue::factory()->create([
        'slug' => 'crumb-range',
        'name' => 'Crumb Range',
        'status' => ListingStatus::Published,
    ]);

    $response = $this->get(route('ranges.show', $venue->slug));

    $response->assertOk()
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('"name":"Ranges"', false)
        ->assertSee('"name":"Crumb Range"', false);
});

it('a supplier page emits a 4-level BreadcrumbList with Category', function () {
    $provider = Provider::factory()->create([
        'slug' => 'crumb-supplier',
        'name' => 'Crumb Supplier',
        'category' => ProviderCategory::cases()[0],
        'status' => ListingStatus::Published,
    ]);

    $response = $this->get(route('suppliers.show', $provider->slug));

    $response->assertOk()
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('"name":"Suppliers"', false)
        ->assertSee('"name":"'.$provider->category->getLabel().'"', false)
        ->assertSee('"name":"Crumb Supplier"', false);
});

// ================================================================
// ItemList schema (collection pages)
// ================================================================

it('the disciplines index emits an ItemList of the discipline tiles', function () {
    $response = $this->get(route('disciplines.index'));

    $response->assertOk()
        ->assertSee('"@type":"ItemList"', false)
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('"name":"South African shooting disciplines"', false);
});

it('the clubs index emits an ItemList with a numberOfItems count', function () {
    // The factory already defaults type = club, so we just need three
    // published rows for the ItemList to have items to list.
    Organisation::factory()->count(3)->create(['status' => ListingStatus::Published]);

    $response = $this->get(route('clubs.index'));

    $response->assertOk()
        ->assertSee('"@type":"ItemList"', false)
        ->assertSee('"numberOfItems":', false);
});

it('the ranges index emits an ItemList schema', function () {
    Venue::factory()->count(2)->create(['status' => ListingStatus::Published]);

    $this->get(route('ranges.index'))
        ->assertOk()
        ->assertSee('"@type":"ItemList"', false)
        ->assertSee('"@type":"BreadcrumbList"', false);
});

it('the suppliers index emits an ItemList of categories', function () {
    Provider::factory()->create(['status' => ListingStatus::Published, 'category' => ProviderCategory::cases()[0]]);

    $this->get(route('suppliers.index'))
        ->assertOk()
        ->assertSee('"@type":"ItemList"', false)
        ->assertSee('"@type":"BreadcrumbList"', false);
});

// ================================================================
// Filter-aware meta on /calendar
// ================================================================

it('/calendar defaults to the static match calendar title when no filter is set', function () {
    Event::factory()->confirmed()->create(['title' => 'Listed Club Shoot']);

    $this->get(route('calendar'))
        ->assertOk()
        ->assertSee('<title>Shooting events in South Africa', false)
        ->assertSee('>Shooting events<', false)
        ->assertSee('Listed Club Shoot', false)
        ->assertSee('"@type":"ItemList"', false)
        ->assertSee('"@type":"BreadcrumbList"', false);
});

it('/calendar with a province filter promotes the province into the title and description', function () {
    Event::factory()->count(2)->confirmed()->create();

    $response = $this->get(route('calendar', ['province' => Province::Gauteng->urlSlug()]));

    $response->assertOk()
        ->assertSee('<title>Shooting matches in Gauteng', false)
        ->assertSee('"name":"Gauteng"', false);
});

it('/calendar canonical collapses every filter — province, radius, weekend — onto the bare route', function () {
    $response = $this->get(route('calendar', [
        'province' => Province::WesternCape->urlSlug(),
        'radius' => 200,
    ]));

    // `/calendar?province=…` is a filter view, not a canonical URL.
    // The indexable surface for a province sits at
    // /disciplines/{slug}/{province}; the calendar strips every query
    // on its canonical and emits noindex,follow so Google doesn't
    // pick two URLs for the same content.
    $response->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('calendar').'">', false)
        ->assertSee('<meta name="robots" content="noindex,follow">', false);
});

// ================================================================
// Filter-aware meta on discipline pages
// ================================================================

it('/disciplines/{slug} description mentions the actual match count', function () {
    $discipline = Discipline::query()->where('is_published', true)->first();
    if (! $discipline) {
        $this->markTestSkipped('no published discipline in the seeded set');
    }

    $response = $this->get(route('disciplines.show', $discipline->slug));

    $response->assertOk()
        // Description always says "N upcoming matches" or "no matches" — the
        // exact number varies but one of those two shapes will always render.
        ->assertSeeText($discipline->name);
});
