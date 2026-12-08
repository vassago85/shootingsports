<?php

use App\Enums\EventLevel;
use App\Enums\EventStatus;
use App\Enums\GeocodeSource;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Imports\CgpsaCalendarImporter;
use App\Imports\MpsaCalendarImporter;
use App\Imports\SapfCalendarImporter;
use App\Imports\SaprfCalendarImporter;
use App\Imports\VektorCalendarImporter;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Venue;
use App\Support\CalendarImportSettings;
use App\Support\VenueProvinceCorrection;
use Illuminate\Support\Facades\Http;

it('lists scrape and sell sources', function () {
    // Sanity-check that the --list CLI runs cleanly against the
    // current registry. Content assertions live in the next test so
    // narrow test-terminal wrapping does not create false failures.
    $this->artisan('calendar:import --list')->assertSuccessful();
});

it('registers every expected federation and club source', function () {
    // The registry is the source of truth — assert on it directly
    // rather than parsing a Symfony table whose wrapping depends on
    // the current terminal width.
    $sources = collect(config('calendar_sources'))->keyBy('key');

    // Importers: every active scraper and the class that runs it.
    expect($sources->get('saprf'))->toMatchArray(['mode' => 'import', 'importer' => SaprfCalendarImporter::class])
        ->and($sources->get('mpsa'))->toMatchArray(['mode' => 'import', 'importer' => MpsaCalendarImporter::class])
        ->and($sources->get('cgpsa'))->toMatchArray(['mode' => 'import', 'importer' => CgpsaCalendarImporter::class])
        ->and($sources->get('vektor'))->toMatchArray(['mode' => 'import', 'importer' => VektorCalendarImporter::class])
        ->and($sources->get('sapf'))->toMatchArray(['mode' => 'import', 'importer' => SapfCalendarImporter::class]);

    // Sell-mode bodies: no feed worth scraping, we tell them to use
    // the embed. Keep the whole set listed so the audit does not
    // silently lose one on a merge conflict.
    foreach (['ctsasa', 'sapsa', 'nrapa', 'idpa', 'sahunters', 'sashf', 'nrlhunter', 'kaapjag', 'send-it-elr', 'alrha'] as $key) {
        expect($sources->get($key))->not->toBeNull()
            ->and($sources->get($key)['mode'])->toBe('sell');
    }
});

it('resolves every registered importer to an invokable class with an import() method', function () {
    foreach (CalendarImportSettings::sources() as $source) {
        $importer = app($source['importer']);

        expect($importer)->toBeObject()
            ->and(method_exists($importer, 'import'))->toBeTrue();
    }
});

beforeEach(function (): void {
    config(['services.saprf.feed_token' => 'test-saprf-feed-token']);
});

/**
 * One match as the SAPRF feed sends it.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function saprfFeedRow(array $overrides = []): array
{
    $id = $overrides['id'] ?? 104;

    return [
        'id' => $id,
        'name' => 'Centrefire WC 2-Day National',
        'url' => 'https://saprf.co.za/events/'.$id,
        'discipline' => 'PRS',
        'level' => 'national',
        'season' => '2026',
        'starts_on' => '2026-10-24',
        'ends_on' => null,
        'status' => 'open',
        'registration_status' => 'open',
        'province' => 'Western Cape',
        'province_code' => 'WC',
        'venue_name' => 'Darling Steel Valley',
        'town' => null,
        'host_club' => null,
        ...$overrides,
    ];
}

/**
 * @param  list<array<string, mixed>>  $rows
 */
function fakeSaprfFeed(array $rows): void
{
    Http::fake([
        'saprf.co.za/api/v1/events/feed' => Http::response(['data' => $rows], 200),
    ]);
}

it('imports SAPRF feed rows without touching staff matches', function () {
    Discipline::factory()->create(['slug' => 'pr22-rimfire', 'name' => 'PR22']);
    Discipline::factory()->create(['slug' => 'prs', 'name' => 'PRS']);

    Event::factory()->confirmed()->create([
        'slug' => 'leave-me',
        'title' => 'Staff Match',
        'entry_url' => 'https://saprf.co.za/events/111',
        'source' => ListingSource::Staff,
    ]);

    fakeSaprfFeed([
        saprfFeedRow([
            'id' => 111,
            'name' => 'Rimfire PR22 MP Provincial',
            'discipline' => 'PR22',
            'level' => 'provincial',
            'starts_on' => '2026-10-17',
            'province' => 'Mpumalanga',
            'province_code' => 'MP',
            'venue_name' => 'Balmoral Farm',
        ]),
        saprfFeedRow(['id' => 104, 'ends_on' => '2026-10-25', 'town' => 'Darling']),
    ]);

    $this->artisan('calendar:import saprf')->assertSuccessful();

    $imported = Event::query()->where('slug', 'saprf-event-104')->first();

    expect(Event::query()->where('title', 'Staff Match')->value('source'))->toBe(ListingSource::Staff)
        ->and(Event::query()->where('title', 'Staff Match')->value('entry_url'))->toBe('https://saprf.co.za/events/111')
        ->and($imported)
        ->title->toBe('Centrefire WC 2-Day National')
        ->level->toBe(EventLevel::National)
        ->status->toBe(EventStatus::EntriesOpen)
        ->entry_url->toBe('https://saprf.co.za/events/104')
        ->needs_review->toBeFalse()
        ->and($imported->starts_at->toDateString())->toBe('2026-10-24')
        ->and($imported->ends_at?->toDateString())->toBe('2026-10-25')
        ->and($imported->venue?->name)->toBe('Darling Steel Valley')
        ->and($imported->venue?->town)->toBe('Darling')
        ->and($imported->venue?->province)->toBe(Province::WesternCape)
        ->and($imported->disciplines->pluck('slug')->all())->toBe(['prs']);

    expect(Organisation::query()->where('slug', 'saprf')->first())
        ->type->toBe(OrganisationType::Federation)
        ->status->toBe(ListingStatus::Published);
});

it('updates an existing SAPRF listing by entry URL instead of creating a second row', function () {
    Discipline::factory()->create(['slug' => 'pr22-rimfire', 'name' => 'PR22']);

    $existing = Event::factory()->confirmed()->create([
        'slug' => 'saprf-pr22-mp-provincial-2026',
        'title' => 'Rimfire PR22 MP Provincial',
        'entry_url' => 'https://saprf.co.za/events/111',
        'source' => ListingSource::Import,
    ]);

    fakeSaprfFeed([
        saprfFeedRow([
            'id' => 111,
            'name' => 'Rimfire PR22 MP Provincial',
            'discipline' => 'PR22',
            'level' => 'provincial',
            'starts_on' => '2026-10-17',
            'province' => 'Mpumalanga',
            'province_code' => 'MP',
            'venue_name' => 'Balmoral Farm',
        ]),
    ]);

    $this->artisan('calendar:import saprf')->assertSuccessful();

    expect(Event::query()->where('entry_url', 'https://saprf.co.za/events/111')->count())->toBe(1)
        ->and($existing->fresh()->slug)->toBe('saprf-pr22-mp-provincial-2026')
        ->and($existing->fresh()->status)->toBe(EventStatus::EntriesOpen);
});

it('cancels an imported SAPRF match when the feed says it is cancelled, without reading any match page', function () {
    $this->travelTo('2026-10-11 12:00:00');
    Discipline::factory()->create(['slug' => 'pr22-rimfire', 'name' => 'PR22']);

    $cancelled = Event::factory()->create([
        'title' => 'Rimfire PR22 MP Provincial',
        'entry_url' => 'https://saprf.co.za/events/111',
        'starts_at' => '2026-10-17 08:00:00',
        'status' => EventStatus::EntriesOpen,
        'source' => ListingSource::Import,
    ]);

    $stillOpen = Event::factory()->create([
        'title' => 'PR 22 GP Provincial',
        'entry_url' => 'https://saprf.co.za/events/122',
        'starts_at' => '2026-10-17 08:00:00',
        'status' => EventStatus::EntriesOpen,
        'source' => ListingSource::Import,
    ]);

    fakeSaprfFeed([
        saprfFeedRow([
            'id' => 111,
            'name' => 'Rimfire PR22 MP Provincial',
            'discipline' => 'PR22',
            'level' => 'provincial',
            'starts_on' => '2026-10-17',
            'status' => 'cancelled',
            'registration_status' => 'cancelled',
            'province' => 'Mpumalanga',
            'province_code' => 'MP',
            'venue_name' => 'Balmoral Farm',
        ]),
        saprfFeedRow([
            'id' => 122,
            'name' => 'PR 22 GP Provincial',
            'discipline' => 'PR22',
            'level' => 'provincial',
            'starts_on' => '2026-10-17',
            'province' => 'Gauteng',
            'province_code' => 'GP',
            'venue_name' => 'Danielsrust',
        ]),
    ]);

    $this->artisan('calendar:import saprf')->assertSuccessful();

    expect($cancelled->fresh()->status)->toBe(EventStatus::Cancelled)
        ->and($stillOpen->fresh()->status)->toBe(EventStatus::EntriesOpen);

    Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'saprf.co.za/events/'));
});

it('only lists SAPRF entries as open when SAPRF is taking entries', function (string $matchStatus, string $entryState, EventStatus $expected) {
    $matches = app(SaprfCalendarImporter::class)->parse([
        'data' => [saprfFeedRow(['status' => $matchStatus, 'registration_status' => $entryState])],
    ]);

    expect($matches)->toHaveCount(1)
        ->and($matches[0]->status)->toBe($expected);
})->with([
    'not open yet' => ['open', 'upcoming', EventStatus::Confirmed],
    'taking entries' => ['open', 'open', EventStatus::EntriesOpen],
    'full' => ['open', 'full', EventStatus::Full],
    'waiting list' => ['open', 'waitlist', EventStatus::Full],
    'entries closed' => ['closed', 'closed', EventStatus::Confirmed],
    'still being set up' => ['open', 'setup_incomplete', EventStatus::Confirmed],
    'cancelled' => ['cancelled', 'cancelled', EventStatus::Cancelled],
]);

it('maps each SAPRF level onto a calendar level', function (string $saprfLevel, EventLevel $expected) {
    $matches = app(SaprfCalendarImporter::class)->parse([
        'data' => [saprfFeedRow(['level' => $saprfLevel])],
    ]);

    expect($matches[0]->level)->toBe($expected)
        ->and($matches[0]->needsReview)->toBeFalse();
})->with([
    'championship final' => ['final', EventLevel::National],
    'national' => ['national', EventLevel::National],
    'international' => ['international', EventLevel::International],
    'provincial' => ['provincial', EventLevel::Provincial],
    'club only' => ['club_only', EventLevel::Club],
    'club and provincial' => ['club_provincial', EventLevel::Club],
]);

it('flags a SAPRF level it does not know instead of quietly calling it a club match', function () {
    $matches = app(SaprfCalendarImporter::class)->parse([
        'data' => [saprfFeedRow(['level' => 'regional'])],
    ]);

    expect($matches[0]->level)->toBe(EventLevel::Club)
        ->and($matches[0]->needsReview)->toBeTrue()
        ->and($matches[0]->importNotes)->toContain('regional');
});

it('leaves a SAPRF match unlinked when the feed names a town but no range', function () {
    Discipline::factory()->create(['slug' => 'prs', 'name' => 'PRS']);

    fakeSaprfFeed([
        saprfFeedRow([
            'id' => 132,
            'name' => 'Centrefire SA Champs 2027',
            'level' => 'final',
            'starts_on' => '2027-11-13',
            'ends_on' => '2027-11-14',
            'registration_status' => 'upcoming',
            'province' => 'North West',
            'province_code' => 'NW',
            'venue_name' => null,
            'town' => 'Klerksdorp',
        ]),
    ]);

    $this->artisan('calendar:import saprf')->assertSuccessful();

    $event = Event::query()->where('slug', 'saprf-event-132')->firstOrFail();

    expect($event->venue_id)->toBeNull()
        ->and($event->needs_review)->toBeTrue()
        ->and($event->import_notes)->toContain('Klerksdorp, North West')
        ->and($event->level)->toBe(EventLevel::National)
        ->and($event->status)->toBe(EventStatus::Confirmed)
        ->and($event->ends_at?->toDateString())->toBe('2027-11-14')
        ->and(Venue::query()->where('name', 'Klerksdorp')->exists())->toBeFalse();
});

it('skips SAPRF feed rows that have no id, name, link or start date', function (array $broken) {
    $matches = app(SaprfCalendarImporter::class)->parse([
        'data' => [saprfFeedRow($broken), saprfFeedRow(['id' => 105])],
    ]);

    expect($matches)->toHaveCount(1)
        ->and($matches[0]->externalId)->toBe('saprf-event-105');
})->with([
    'no id' => [['id' => null]],
    'no name' => [['name' => '']],
    'no link' => [['url' => null]],
    'no start date' => [['starts_on' => null]],
    'unreadable start date' => [['starts_on' => 'not a date']],
]);

it('records a failed SAPRF import when the feed is not a list of matches', function () {
    Http::fake([
        'saprf.co.za/api/v1/events/feed' => Http::response('<html><body>Events</body></html>', 200),
    ]);

    $this->artisan('calendar:import saprf')->assertFailed();

    expect(Event::query()->count())->toBe(0);
});

it('sends the shared bearer token to SAPRF on every feed request', function () {
    fakeSaprfFeed([]);

    $this->artisan('calendar:import saprf')->assertSuccessful();

    Http::assertSent(fn ($request): bool => $request->url() === 'https://saprf.co.za/api/v1/events/feed'
        && $request->hasHeader('Authorization', 'Bearer test-saprf-feed-token'));
});

it('records a failed SAPRF import when SAPRF_FEED_TOKEN is not set, without calling SAPRF', function () {
    config(['services.saprf.feed_token' => null]);
    Http::fake();

    $this->artisan('calendar:import saprf')->assertFailed();

    Http::assertNothingSent();
    expect(Event::query()->count())->toBe(0);
});

it('parses MPSA season dates that wrap a month', function () {
    Discipline::factory()->create(['slug' => 'ipsc-practical', 'name' => 'IPSC']);

    $matches = app(MpsaCalendarImporter::class)->parse(<<<'HTML'
        <table>
            <tr><th>Date</th><th>Venue</th><th>Description</th><th>Level</th></tr>
            <tr><td>2026-01-31/01</td><td>Teks</td><td>MPSA Handgun/PCC League #1</td><td>II</td></tr>
            <tr><td>2026-06-06</td><td>White River</td><td>MPSA Handgun/PCC League #4</td><td>II</td></tr>
        </table>
        HTML);

    expect($matches)->toHaveCount(2)
        ->and($matches[0]->startsAt->toDateString())->toBe('2026-01-31')
        ->and($matches[0]->endsAt?->toDateString())->toBe('2026-02-01')
        ->and($matches[0]->level)->toBe(EventLevel::Series)
        ->and($matches[1]->endsAt)->toBeNull()
        ->and($matches[1]->startsAt->toDateString())->toBe('2026-06-06');
});

it('places an MPSA match in the venue province when the town is known', function (string $venue, Province $province) {
    $matches = app(MpsaCalendarImporter::class)->parse(<<<HTML
        <table>
            <tr><td>2026-10-31</td><td>{$venue}</td><td>SA Champs</td><td>III</td></tr>
        </table>
        HTML);

    expect($matches)->toHaveCount(1)
        ->and($matches[0]->province)->toBe($province);
})->with([
    'Kraaifontein' => ['Kraaifontein', Province::WesternCape],
    'KSSC address' => ['KSSC, Amadeus Drive, Kraaifontein', Province::WesternCape],
    'Polokwane' => ['Polokwane', Province::Limpopo],
    'PE Club' => ['PE Club', Province::EasternCape],
    'White River' => ['White River', Province::Mpumalanga],
]);

it('imports CGPSA Events Calendar JSON without inventing fees', function () {
    // Pin "now" so hardcoded 2026-10-03 fixture dates remain in the
    // future — otherwise the importer stamps them Completed when the
    // suite is run after October 2026 and the Confirmed assertion
    // below fails for the wrong reason.
    $this->travelTo('2026-09-15 09:00:00');

    Discipline::factory()->create(['slug' => 'ipsc-practical', 'name' => 'IPSC']);
    Discipline::factory()->create(['slug' => 'steel-challenge', 'name' => 'Steel Challenge']);

    Http::fake([
        'cgpsa.co.za/wp-json/tribe/events/v1/events*' => Http::response([
            'events' => [
                [
                    'id' => 2353,
                    'title' => 'CGPSA League 9',
                    'url' => 'https://cgpsa.co.za/events/cgpsa-league-9-3/',
                    'start_date' => '2026-10-03 00:00:00',
                    'end_date' => '2026-10-04 23:59:59',
                    'description' => '',
                    'categories' => [['slug' => 'league', 'name' => 'League Shoot']],
                    'venue' => [
                        'venue' => 'Golden City Shooting Club',
                        'city' => 'Alberton',
                        'province' => 'Gauteng',
                    ],
                ],
                [
                    'id' => 2372,
                    'title' => 'Steel Challenge',
                    'url' => 'https://cgpsa.co.za/events/steel-challenge-13/',
                    'start_date' => '2026-11-01 00:00:00',
                    'end_date' => '2026-11-01 23:59:59',
                    'description' => '',
                    'categories' => [],
                    'venue' => [
                        'venue' => 'Golden City Shooting Club',
                        'city' => 'Alberton',
                    ],
                ],
            ],
        ], 200),
    ]);

    $this->artisan('calendar:import cgpsa')->assertSuccessful();

    $league = Event::query()->where('slug', 'cgpsa-event-2353')->first();

    expect($league)->not->toBeNull()
        ->and($league->title)->toBe('CGPSA League 9')
        ->and($league->starts_at->toDateString())->toBe('2026-10-03')
        ->and($league->ends_at?->toDateString())->toBe('2026-10-04')
        ->and($league->level)->toBe(EventLevel::Series)
        ->and($league->status)->toBe(EventStatus::Confirmed)
        ->and($league->entry_fee_cents)->toBeNull()
        ->and($league->entry_url)->toBe('https://cgpsa.co.za/events/cgpsa-league-9-3/')
        ->and($league->venue?->name)->toBe('Golden City Shooting Club')
        ->and($league->venue?->town)->toBe('Alberton')
        ->and($league->venue?->province)->toBe(Province::Gauteng)
        ->and($league->disciplines->pluck('slug')->all())->toBe(['ipsc-practical']);

    $steel = Event::query()->where('slug', 'cgpsa-event-2372')->first();

    expect($steel)->not->toBeNull()
        ->and($steel->level)->toBe(EventLevel::Club)
        ->and($steel->disciplines->pluck('slug')->all())->toBe(['steel-challenge']);

    expect(Organisation::query()->where('slug', 'cgpsa')->first())
        ->type->toBe(OrganisationType::ProvincialBody)
        ->name->toBe('Central Gauteng Practical Shooting Association');
});

it('parses a CGPSA shotgun title onto sporting clays', function () {
    $matches = app(CgpsaCalendarImporter::class)->parse([
        'events' => [
            [
                'id' => 1,
                'title' => 'Shotgun Club Shoot',
                'url' => 'https://cgpsa.co.za/events/shotgun-club-shoot/',
                'start_date' => '2026-09-12 00:00:00',
                'end_date' => '2026-09-12 23:59:59',
                'venue' => ['venue' => 'Golden City Shooting Club', 'city' => 'Alberton'],
            ],
        ],
    ]);

    expect($matches)->toHaveCount(1)
        ->and($matches[0]->disciplineSlug)->toBe('sporting-clays')
        ->and($matches[0]->level)->toBe(EventLevel::Club);
});

it('imports Vektor Events Calendar JSON onto the Centurion club range', function () {
    // Pin "now" so hardcoded 2026-10-10 fixture dates remain in the
    // future — otherwise the importer stamps them Completed and the
    // Confirmed assertion below fails for the wrong reason.
    $this->travelTo('2026-09-15 09:00:00');

    Discipline::factory()->create(['slug' => 'ipsc-practical', 'name' => 'IPSC']);
    Discipline::factory()->create(['slug' => 'multigun', 'name' => 'Multigun']);
    Discipline::factory()->create(['slug' => 'sporting-clays', 'name' => 'Sporting Clays']);

    Http::fake([
        'www.vektor.co.za/wp-json/tribe/events/v1/events*' => Http::response([
            'events' => [
                [
                    'id' => 9791,
                    'title' => 'Handgun Club Shoot &#8211; Jan 2026',
                    'url' => 'https://www.vektor.co.za/event/handgun-club-shoot-jan-2026/',
                    'start_date' => '2026-10-10 08:00:00',
                    'end_date' => '2026-10-10 16:00:00',
                    'description' => '<p>Visitors R150.</p>',
                    'categories' => [],
                    'venue' => [],
                ],
                [
                    'id' => 9795,
                    'title' => 'Rifle &#038; PCC Club Shoot &#8211; Jan',
                    'url' => 'https://www.vektor.co.za/event/rifle-pcc-club-shoot-jan/',
                    'start_date' => '2026-10-24 08:00:00',
                    'end_date' => '2026-10-24 16:00:00',
                    'description' => '',
                    'categories' => [],
                    'venue' => [],
                ],
                [
                    'id' => 9794,
                    'title' => 'Shotgun Club Shoot &#8211; Jan 2026',
                    'url' => 'https://www.vektor.co.za/event/shotgun-club-shoot-jan-2026/',
                    'start_date' => '2026-10-24 08:00:00',
                    'end_date' => '2026-10-24 16:00:00',
                    'description' => '',
                    'categories' => [],
                    'venue' => [],
                ],
            ],
        ], 200),
    ]);

    $this->artisan('calendar:import vektor')->assertSuccessful();

    $handgun = Event::query()->where('slug', 'vektor-event-9791')->first();

    expect($handgun)->not->toBeNull()
        ->and($handgun->title)->toBe('Handgun Club Shoot – Jan 2026')
        ->and($handgun->starts_at->toDateString())->toBe('2026-10-10')
        ->and($handgun->level)->toBe(EventLevel::Club)
        ->and($handgun->status)->toBe(EventStatus::Confirmed)
        ->and($handgun->entry_fee_cents)->toBeNull()
        ->and($handgun->entry_url)->toBe('https://www.vektor.co.za/event/handgun-club-shoot-jan-2026/')
        ->and($handgun->venue?->name)->toBe('Vektor Shooting Club')
        ->and($handgun->venue?->town)->toBe('Centurion')
        ->and($handgun->venue?->province)->toBe(Province::Gauteng)
        ->and($handgun->disciplines->pluck('slug')->all())->toBe(['ipsc-practical']);

    $rifle = Event::query()->where('slug', 'vektor-event-9795')->first();
    expect($rifle)->not->toBeNull()
        ->and($rifle->title)->toBe('Rifle & PCC Club Shoot – Jan')
        ->and($rifle->disciplines->pluck('slug')->all())->toBe(['multigun']);

    $shotgun = Event::query()->where('slug', 'vektor-event-9794')->first();
    expect($shotgun)->not->toBeNull()
        ->and($shotgun->disciplines->pluck('slug')->all())->toBe(['sporting-clays']);

    expect(Organisation::query()->where('slug', 'vektor')->first())
        ->type->toBe(OrganisationType::Club)
        ->name->toBe('Vektor Shooting Club')
        ->town->toBe('Centurion');
});

it('moves a Kraaifontein range out of Mpumalanga when the town or address says so', function () {
    $byTown = Venue::factory()->create([
        'name' => 'Kraaifontein',
        'town' => 'Kraaifontein',
        'province' => Province::Mpumalanga,
        'lat' => -25.5653,
        'lng' => 30.5279,
        'geocode_source' => GeocodeSource::Nominatim,
    ]);
    $byAddress = Venue::factory()->create([
        'name' => 'KSSC',
        'town' => '',
        'address' => 'Amadeus Drive, Kraaifontein',
        'province' => Province::Mpumalanga,
    ]);
    $leftAlone = Venue::factory()->create([
        'name' => 'Teks',
        'town' => 'Teks',
        'province' => Province::Mpumalanga,
    ]);

    expect(VenueProvinceCorrection::apply())->toBe(2);

    expect($byTown->fresh()->province)->toBe(Province::WesternCape)
        ->and($byTown->fresh()->lat)->toBeNull()
        ->and($byAddress->fresh()->province)->toBe(Province::WesternCape)
        ->and($leftAlone->fresh()->province)->toBe(Province::Mpumalanga);
});

it('tells staff to sell the embed when a source has no feed', function () {
    $this->artisan('calendar:import sapsa')
        ->assertSuccessful()
        ->expectsOutputToContain('Sell them the calendar embed');
});
