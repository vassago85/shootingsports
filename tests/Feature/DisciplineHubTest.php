<?php

use App\Enums\ListingStatus;
use App\Enums\Province;
use App\Jobs\PingIndexNow;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Venue;
use App\Support\PublicCache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->withoutVite();
    Carbon::setTestNow(Carbon::parse('2026-10-31 08:00:00', 'Africa/Johannesburg'));
});

afterEach(function () {
    Carbon::setTestNow();
});

it('301s the short aliases to the canonical discipline hubs', function () {
    $this->get('/prs')->assertStatus(301)->assertRedirect('/disciplines/precision-rifle');
    $this->get('/precision-rifle')->assertStatus(301)->assertRedirect('/disciplines/precision-rifle');
    $this->get('/pr22')->assertStatus(301)->assertRedirect('/disciplines/pr22-rimfire');
});

it('301s the legacy bisley-fullbore hub to the new bisley slug', function () {
    $this->get('/disciplines/bisley-fullbore')
        ->assertStatus(301)
        ->assertRedirect('/disciplines/bisley');

    $this->get('/disciplines/bisley-fullbore/western-cape')
        ->assertStatus(301)
        ->assertRedirect('/disciplines/bisley/western-cape');
});

it('surfaces a parent-tagged event on a child discipline page', function () {
    // A WPBA Bisley meeting is tagged with only the parent `bisley`
    // slug. The three class pages (F-Class, Target Rifle, F-Sporting)
    // must still list that meeting, so a shooter who filters to their
    // own class sees the generic Bisley programme their club runs.
    $bisley = Discipline::factory()->create([
        'slug' => 'bisley',
        'name' => 'Bisley',
        'is_published' => true,
    ]);
    $fClass = Discipline::factory()->create([
        'slug' => 'f-class',
        'name' => 'F-Class',
        'parent_id' => $bisley->id,
        'is_published' => true,
    ]);

    $club = Organisation::factory()->create([
        'slug' => 'bisley-club',
        'name' => 'Bisley Club',
        'status' => ListingStatus::Published,
        'province' => Province::WesternCape,
        'town' => 'Atlantis',
    ]);
    $venue = Venue::factory()->create([
        'slug' => 'bisley-range',
        'name' => 'Bisley Range',
        'province' => Province::WesternCape,
        'town' => 'Atlantis',
        'status' => ListingStatus::Published,
    ]);

    $event = Event::factory()->confirmed()->create([
        'title' => 'WPBA Bisley Meeting',
        'slug' => 'wpba-bisley-meeting',
        'host_organisation_id' => $club->id,
        'venue_id' => $venue->id,
        'starts_at' => Carbon::parse('2026-11-14 09:00:00', 'Africa/Johannesburg'),
    ]);
    $event->syncDisciplines([$bisley->id], $bisley->id);

    $this->get(route('disciplines.show', $fClass->slug))
        ->assertOk()
        ->assertSee('WPBA Bisley Meeting');
});

it('renders the hub and province page with the count, date order, and valid JSON-LD', function () {
    [$discipline, $sooner] = hubFixture();

    $hub = $this->get(route('disciplines.show', $discipline->slug));

    $hub->assertOk()
        ->assertSee('<title>Precision Rifle matches in South Africa: 2 upcoming events · Shooting Sports', false)
        ->assertSee('There are 2 upcoming Precision Rifle matches in South Africa.', false)
        ->assertSee('Sooner Hub Match is at Hub Range, Pretoria, Gauteng on 1 Nov 2026.', false)
        ->assertSee('Later Hub Match is at Hub Range, Pretoria, Gauteng on 10 Nov 2026.', false)
        ->assertSee('<strong>Steel</strong>', false)
        ->assertSee('Upcoming matches', false)
        ->assertSee('Where to shoot by province', false)
        ->assertSee('Clubs that run this discipline', false)
        ->assertSee('Ranges that host it', false)
        ->assertSee('Recent results', false)
        ->assertSee('Governing body and links', false);

    $soonerAt = strpos($hub->getContent(), 'Sooner Hub Match is at');
    $laterAt = strpos($hub->getContent(), 'Later Hub Match is at');

    expect($soonerAt)->toBeInt()->toBeLessThan($laterAt);

    $graph = hubJsonLd($hub->getContent());
    $types = collect($graph['@graph'])->pluck('@type');
    $itemList = collect($graph['@graph'])->first(fn (array $node): bool => ($node['@type'] ?? null) === 'ItemList');

    expect($types)->toContain('ItemList')
        ->toContain('BreadcrumbList')
        ->toContain('SportsEvent')
        ->and($itemList['itemListElement'][0]['name'])->toBe('Sooner Hub Match')
        ->and($itemList['itemListElement'][1]['name'])->toBe('Later Hub Match')
        ->and($itemList['numberOfItems'])->toBe(2);

    $this->get(route('disciplines.province', [$discipline->slug, 'gauteng']))
        ->assertOk()
        ->assertSee('<title>Precision Rifle matches in Gauteng: 2 upcoming · Shooting Sports', false)
        ->assertSee('Sooner Hub Match is at Hub Range, Pretoria, Gauteng on 1 Nov 2026.', false);

    $this->get(route('events.show', $sooner->slug))
        ->assertOk()
        ->assertSee(route('disciplines.show', $discipline->slug), false)
        ->assertSee(route('disciplines.province', [$discipline->slug, 'gauteng']), false);
});

it('noindexes any province slice with zero upcoming matches and drops it from the sitemap', function () {
    $discipline = Discipline::factory()->create([
        'slug' => 'precision-rifle',
        'name' => 'Precision Rifle',
        'is_published' => true,
        'intro' => null,
    ]);

    // Limpopo has a club but zero upcoming matches. Previous rule
    // ("any related record") kept it indexable and Google rated it a
    // soft 404. New rule: a page without upcoming matches is thin
    // regardless of the club list — render for humans, noindex, drop
    // from the sitemap. The discipline hub itself carries the signal.
    Organisation::factory()->create([
        'name' => 'Hub Limpopo Club',
        'slug' => 'hub-limpopo-club',
        'province' => Province::Limpopo,
        'status' => ListingStatus::Published,
    ])->attachDiscipline($discipline);

    $limpopo = $this->get(route('disciplines.province', [$discipline->slug, 'limpopo']));

    $limpopo->assertOk()
        ->assertSee('Hub Limpopo Club')
        ->assertSee('No upcoming Precision Rifle match is listed in Limpopo.')
        ->assertSee('<meta name="robots" content="noindex,follow">', false);

    $empty = $this->get(route('disciplines.province', [$discipline->slug, 'northern-cape']));

    $empty->assertOk()
        ->assertSee('<meta name="robots" content="noindex,follow">', false)
        ->assertSee('No upcoming Precision Rifle match is listed in Northern Cape.');

    PublicCache::forgetSitemaps();

    $xml = $this->get('/sitemaps/disciplines.xml')->assertOk()->getContent();

    expect($xml)->not->toContain(route('disciplines.province', [$discipline->slug, 'limpopo']))
        ->not->toContain(route('disciplines.province', [$discipline->slug, 'northern-cape']));
});

it('keeps a province slice indexable once it has at least one upcoming match', function () {
    [$discipline] = hubFixture();

    // hubFixture() creates two upcoming matches in Gauteng, so the
    // Gauteng slice must be indexable and live in the sitemap.
    $this->get(route('disciplines.province', [$discipline->slug, 'gauteng']))
        ->assertOk()
        ->assertDontSee('<meta name="robots" content="noindex,follow">', false);

    PublicCache::forgetSitemaps();

    $xml = $this->get('/sitemaps/disciplines.xml')->assertOk()->getContent();

    expect($xml)->toContain(route('disciplines.province', [$discipline->slug, 'gauteng']));
});

it('lists every sport shooting this weekend and leaves the others off', function () {
    $clay = Discipline::factory()->create(['name' => 'Clay Target', 'slug' => 'clay-target']);
    $ipsc = Discipline::factory()->create(['name' => 'IPSC', 'slug' => 'ipsc']);
    $later = Discipline::factory()->create(['name' => 'Precision Rifle', 'slug' => 'precision-rifle']);

    $clayMatch = Event::factory()->confirmed()->create([
        'title' => 'Sunday Clay',
        'starts_at' => Carbon::parse('2026-11-01 09:00:00', 'Africa/Johannesburg'),
    ]);
    $clayMatch->attachDiscipline($clay, true);

    $ipscMatch = Event::factory()->confirmed()->create([
        'title' => 'Sunday IPSC',
        'starts_at' => Carbon::parse('2026-11-01 10:00:00', 'Africa/Johannesburg'),
    ]);
    $ipscMatch->attachDiscipline($ipsc, true);

    $december = Event::factory()->confirmed()->create([
        'title' => 'December Rifle',
        'starts_at' => Carbon::parse('2026-12-05 09:00:00', 'Africa/Johannesburg'),
    ]);
    $december->attachDiscipline($later, true);

    $home = $this->get('/');

    $home->assertSee('Sunday Clay')
        ->assertSee('Clay Target')
        ->assertSee('Sunday IPSC')
        ->assertSee('IPSC')
        ->assertDontSee('December Rifle')
        ->assertDontSee('Precision Rifle');

    $clayAt = strpos($home->getContent(), 'Clay Target');
    $ipscAt = strpos($home->getContent(), 'IPSC');

    expect($clayAt)->toBeInt()->toBeLessThan($ipscAt);

    $this->get('/calendar')
        ->assertSee('>Clay Target matches<', false)
        ->assertSee('>IPSC matches<', false)
        ->assertDontSee('>Precision Rifle matches<', false);
});

it('links a weekend match tagged with an unpublished child to the published sport', function () {
    $parent = Discipline::factory()->create([
        'name' => 'Precision Rifle',
        'slug' => 'precision-rifle',
        'is_published' => true,
    ]);
    $child = Discipline::factory()->create([
        'name' => 'PRS',
        'slug' => 'prs',
        'parent_id' => $parent->id,
        'is_published' => false,
    ]);
    $event = Event::factory()->confirmed()->create([
        'starts_at' => Carbon::parse('2026-11-01 09:00:00', 'Africa/Johannesburg'),
    ]);
    $event->attachDiscipline($child, true);

    $this->get('/')
        ->assertSee($event->title)
        ->assertDontSee(route('disciplines.show', 'prs'), false);

    $this->get('/calendar')
        ->assertSee('>Precision Rifle matches<', false)
        ->assertSee(route('disciplines.show', 'precision-rifle'), false)
        ->assertDontSee(route('disciplines.show', 'prs'), false);
});

it('uses next weekend sports when nothing is listed this weekend', function () {
    $clay = Discipline::factory()->create(['name' => 'Clay Target', 'slug' => 'clay-target']);
    $parked = Discipline::factory()->create(['name' => 'PR22 Rimfire', 'slug' => 'pr22-rimfire']);

    $next = Event::factory()->confirmed()->create([
        'title' => 'Next Friday Clay',
        'starts_at' => Carbon::parse('2026-11-06 09:00:00', 'Africa/Johannesburg'),
    ]);
    $next->attachDiscipline($clay, true);

    $later = Event::factory()->confirmed()->create([
        'starts_at' => Carbon::parse('2026-12-12 09:00:00', 'Africa/Johannesburg'),
    ]);
    $later->attachDiscipline($parked, true);

    $this->get('/')
        ->assertSee('Next weekend')
        ->assertSee('Next Friday Clay')
        ->assertSee('Clay Target')
        ->assertDontSee('PR22 Rimfire');

    $this->get('/calendar')
        ->assertSee('>Clay Target matches<', false)
        ->assertDontSee('>PR22 Rimfire matches<', false);
});

it('does not pin sports when no weekend has a match', function () {
    $rifle = Discipline::factory()->create(['name' => 'Precision Rifle', 'slug' => 'precision-rifle']);
    $pr22 = Discipline::factory()->create(['name' => 'PR22 Rimfire', 'slug' => 'pr22-rimfire']);
    $event = Event::factory()->confirmed()->create([
        'starts_at' => Carbon::parse('2026-12-12 09:00:00', 'Africa/Johannesburg'),
    ]);
    $event->attachDiscipline($rifle, true);
    $event->attachDiscipline($pr22, true);

    $this->get('/')
        ->assertSee('Next up')
        ->assertDontSee('>Precision Rifle matches<', false)
        ->assertDontSee('>PR22 Rimfire matches<', false);
});

it('ignores a sport whose only weekend match is cancelled', function () {
    $clay = Discipline::factory()->create(['name' => 'Clay Target', 'slug' => 'clay-target']);
    $event = Event::factory()->cancelled()->create([
        'starts_at' => Carbon::parse('2026-11-01 09:00:00', 'Africa/Johannesburg'),
    ]);
    $event->attachDiscipline($clay, true);

    $this->get('/')->assertDontSee('>Clay Target matches<', false);
});

it('pings the discipline hub and province page when an event changes', function () {
    config([
        'services.indexnow.enabled' => true,
        'services.indexnow.key' => 'test-key',
    ]);
    Queue::fake();

    [, $sooner] = hubFixture();

    $sooner->update(['title' => 'Renamed Hub Match']);

    Queue::assertPushed(PingIndexNow::class, fn (PingIndexNow $job): bool => $job->url === route('disciplines.show', 'precision-rifle'));
    Queue::assertPushed(PingIndexNow::class, fn (PingIndexNow $job): bool => $job->url === route('disciplines.province', ['precision-rifle', 'gauteng']));
});

/**
 * @return array{0: Discipline, 1: Event}
 */
function hubFixture(): array
{
    $discipline = Discipline::factory()->create([
        'slug' => 'precision-rifle',
        'name' => 'Precision Rifle',
        'is_published' => true,
        'intro' => '**Steel** at unknown distance.',
    ]);
    $club = Organisation::factory()->create([
        'name' => 'Hub Club',
        'slug' => 'hub-club',
        'status' => ListingStatus::Published,
        'province' => Province::Gauteng,
        'town' => 'Pretoria',
    ]);
    $club->attachDiscipline($discipline);
    $venue = Venue::factory()->create([
        'name' => 'Hub Range',
        'slug' => 'hub-range',
        'province' => Province::Gauteng,
        'town' => 'Pretoria',
        'status' => ListingStatus::Published,
    ]);
    $venue->disciplines()->attach($discipline->id);

    $sooner = Event::factory()->confirmed()->create([
        'title' => 'Sooner Hub Match',
        'slug' => 'sooner-hub-match',
        'host_organisation_id' => $club->id,
        'venue_id' => $venue->id,
        'starts_at' => Carbon::parse('2026-11-01 09:00:00', 'Africa/Johannesburg'),
        'ends_at' => Carbon::parse('2026-11-01 16:00:00', 'Africa/Johannesburg'),
    ]);
    $later = Event::factory()->confirmed()->create([
        'title' => 'Later Hub Match',
        'slug' => 'later-hub-match',
        'host_organisation_id' => $club->id,
        'venue_id' => $venue->id,
        'starts_at' => Carbon::parse('2026-11-10 09:00:00', 'Africa/Johannesburg'),
        'ends_at' => Carbon::parse('2026-11-10 16:00:00', 'Africa/Johannesburg'),
    ]);
    $sooner->syncDisciplines([$discipline->id], $discipline->id);
    $later->syncDisciplines([$discipline->id], $discipline->id);

    return [$discipline, $sooner];
}

it('names a repeating series once in the hub intro and caps the upcoming list at ten', function () {
    [$discipline, $sooner] = hubFixture();

    foreach (range(1, 11) as $week) {
        $repeat = Event::factory()->confirmed()->create([
            'title' => 'Sooner Hub Match',
            'host_organisation_id' => $sooner->host_organisation_id,
            'venue_id' => $sooner->venue_id,
            'starts_at' => Carbon::parse('2026-11-01 09:00:00', 'Africa/Johannesburg')->addWeeks($week),
        ]);
        $repeat->syncDisciplines([$discipline->id], $discipline->id);
    }

    $html = $this->get(route('disciplines.show', $discipline->slug))->assertOk()->getContent();

    expect(substr_count($html, 'Sooner Hub Match is at'))->toBe(1)
        ->and($html)->toContain('There are 13 upcoming Precision Rifle matches in South Africa.')
        ->and(substr_count($html, 'class="match-row"'))->toBe(10)
        ->and($html)->toContain('See all 13 Precision Rifle matches in the calendar');
});

it('falls back to the tile photo for the sport header when no image is uploaded', function () {
    $trap = Discipline::factory()->create(['slug' => 'trap', 'name' => 'Trap', 'is_published' => true, 'image_path' => null]);

    $this->get(route('disciplines.show', $trap->slug))
        ->assertOk()
        ->assertSee('dhero has-photo', false)
        ->assertSee(asset($trap->tilePhoto()), false);
});

function hubJsonLd(string $html): array
{
    preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);

    $decoded = json_decode(html_entity_decode($matches[1] ?? ''), true);

    expect($decoded)->toBeArray()->toHaveKey('@graph');

    return $decoded;
}
