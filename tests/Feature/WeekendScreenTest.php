<?php

use App\Enums\Province;
use App\Models\Event;
use App\Models\Venue;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->withoutVite();
    config()->set('coming-soon.enabled', false);
});

it('shows this weekend events with a province picker', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 9, 16, 10, 0, 0, 'Africa/Johannesburg'));

    $gautengVenue = Venue::factory()->create([
        'province' => Province::Gauteng,
        'town' => 'Pretoria',
    ]);

    Event::factory()->confirmed()->create([
        'title' => 'Weekend Steel',
        'starts_at' => Carbon::create(2026, 9, 19, 8, 0, 0, 'Africa/Johannesburg'),
        'venue_id' => $gautengVenue->id,
    ]);

    Event::factory()->confirmed()->create([
        'title' => 'Next Week PRS',
        'starts_at' => Carbon::create(2026, 9, 26, 8, 0, 0, 'Africa/Johannesburg'),
        'venue_id' => $gautengVenue->id,
    ]);

    $this->get(route('weekend'))
        ->assertOk()
        ->assertSee('Weekend Steel', false)
        ->assertDontSee('Next Week PRS', false)
        ->assertSee('Gauteng');

    Carbon::setTestNow();
});

it('filters by province when the query string carries one', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 9, 16, 10, 0, 0, 'Africa/Johannesburg'));

    $gauteng = Venue::factory()->create(['province' => Province::Gauteng, 'town' => 'Pretoria']);
    $wc = Venue::factory()->create(['province' => Province::WesternCape, 'town' => 'Cape Town']);

    Event::factory()->confirmed()->create([
        'title' => 'Pretoria Rifle',
        'starts_at' => Carbon::create(2026, 9, 19, 8, 0, 0, 'Africa/Johannesburg'),
        'venue_id' => $gauteng->id,
    ]);
    Event::factory()->confirmed()->create([
        'title' => 'Cape Shotgun',
        'starts_at' => Carbon::create(2026, 9, 19, 8, 0, 0, 'Africa/Johannesburg'),
        'venue_id' => $wc->id,
    ]);

    $this->get(route('weekend', ['province' => 'gauteng']))
        ->assertOk()
        ->assertSee('Pretoria Rifle', false)
        ->assertDontSee('Cape Shotgun', false);

    Carbon::setTestNow();
});

it('persists the province picker on the device via a cookie', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 9, 16, 10, 0, 0, 'Africa/Johannesburg'));

    $gauteng = Venue::factory()->create(['province' => Province::Gauteng, 'town' => 'Pretoria']);
    Event::factory()->confirmed()->create([
        'title' => 'Gauteng Match',
        'starts_at' => Carbon::create(2026, 9, 19, 8, 0, 0, 'Africa/Johannesburg'),
        'venue_id' => $gauteng->id,
    ]);

    // First visit sets the cookie.
    $this->get(route('weekend', ['province' => 'gauteng']))
        ->assertOk()
        ->assertCookie('weekend_province', 'gauteng');

    // A follow-up visit with no province query reads the cookie.
    $this->withCookie('weekend_province', 'gauteng')
        ->get(route('weekend'))
        ->assertOk()
        ->assertSee('Gauteng');

    Carbon::setTestNow();
});

it('shows a friendly empty state when no events are listed', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 9, 16, 10, 0, 0, 'Africa/Johannesburg'));

    $this->get(route('weekend'))
        ->assertOk()
        ->assertSee('No events this weekend')
        ->assertSee(route('calendar', ['weekend' => '1']));

    Carbon::setTestNow();
});

it('does not 500 when the province slug is unknown', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 9, 16, 10, 0, 0, 'Africa/Johannesburg'));

    $this->get(route('weekend', ['province' => 'atlantis']))
        ->assertOk();

    Carbon::setTestNow();
});

it('keeps the weekend and province flags on the calendar link', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 9, 16, 10, 0, 0, 'Africa/Johannesburg'));

    $html = $this->get(route('weekend', ['province' => 'gauteng']))->assertOk()->getContent();
    $decoded = html_entity_decode((string) $html);

    expect($decoded)->toContain(route('calendar', ['weekend' => '1', 'province' => 'gauteng']));

    Carbon::setTestNow();
});
