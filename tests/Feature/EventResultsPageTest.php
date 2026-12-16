<?php

use App\Enums\EventStatus;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\User;

function publishedEventWithDisciplines(array $disciplines = ['Standard Rifle']): Event
{
    $models = collect($disciplines)->map(
        fn (string $name) => Discipline::factory()->create(['name' => $name, 'is_published' => true]),
    );

    $event = Event::factory()->create(['status' => EventStatus::Completed]);
    $event->syncDisciplines($models->pluck('id')->all(), $models->first()->id);

    return $event->refresh();
}

it('404s for a draft event', function () {
    $event = Event::factory()->create(['status' => EventStatus::Draft]);

    $this->get("/events/{$event->slug}/results")->assertNotFound();
});

it('renders an empty state when the event has no results', function () {
    $event = publishedEventWithDisciplines();

    $this->get("/events/{$event->slug}/results")
        ->assertOk()
        ->assertSee($event->title)
        ->assertSee('No results have been published yet.');
});

it('groups rows by discipline and division with the podium at the top', function () {
    $event = publishedEventWithDisciplines(['Standard Rifle']);
    $discipline = $event->disciplines->first();

    EventResult::factory()->create([
        'event_id' => $event->id,
        'discipline_id' => $discipline->id,
        'division' => 'Open',
        'display_name' => 'Gold Winner',
        'placing' => 1,
        'field_size' => 12,
        'score' => '482.3',
    ]);
    EventResult::factory()->create([
        'event_id' => $event->id,
        'discipline_id' => $discipline->id,
        'division' => 'Open',
        'display_name' => 'Silver Runner',
        'placing' => 2,
        'score' => '478.9',
    ]);
    EventResult::factory()->create([
        'event_id' => $event->id,
        'discipline_id' => $discipline->id,
        'division' => 'Open',
        'display_name' => 'Did Not Place',
        'placing' => null,
    ]);

    $response = $this->get("/events/{$event->slug}/results")->assertOk();

    $body = $response->getContent();
    // Discipline + division headers rendered.
    expect($body)->toContain('Standard Rifle');
    expect($body)->toContain('Open');
    // Field size summary.
    expect($body)->toContain('Field: 12 shooters');
    // Podium highlight medal glyph.
    expect($body)->toContain('🥇');
    // Null placing renders the dash sentinel in its own row.
    expect($body)->toContain('Did Not Place');
    expect($body)->toContain('—');
    // Gold row appears before silver row (placing ASC).
    expect(strpos($body, 'Gold Winner'))->toBeLessThan(strpos($body, 'Silver Runner'));
    // And both appear before the null-placing row.
    expect(strpos($body, 'Silver Runner'))->toBeLessThan(strpos($body, 'Did Not Place'));
});

it('links a linked shooter to their public calendar page', function () {
    $event = publishedEventWithDisciplines();
    $shooter = User::factory()->create(['name' => 'Linked Shooter']);
    $shooter->ensureCalendarSlug();

    EventResult::factory()->forShooter($shooter->refresh())->create([
        'event_id' => $event->id,
        'discipline_id' => $event->disciplines->first()->id,
        'division' => 'Open',
        'placing' => 1,
    ]);

    $this->get("/events/{$event->slug}/results")
        ->assertOk()
        ->assertSee(route('shooters.show', $shooter->calendar_slug), escape: false)
        ->assertSee('Linked Shooter');
});

it('renders separate blocks for each discipline on a multi-discipline event', function () {
    $event = publishedEventWithDisciplines(['Precision Rifle', 'Service Rifle']);
    [$precision, $service] = $event->disciplines->all();

    EventResult::factory()->create([
        'event_id' => $event->id,
        'discipline_id' => $precision->id,
        'division' => 'Open',
        'display_name' => 'Precision Winner',
        'placing' => 1,
    ]);
    EventResult::factory()->create([
        'event_id' => $event->id,
        'discipline_id' => $service->id,
        'division' => 'Standard',
        'display_name' => 'Service Winner',
        'placing' => 1,
    ]);

    $response = $this->get("/events/{$event->slug}/results")->assertOk();

    $response->assertSee('Precision Rifle')
        ->assertSee('Service Rifle')
        ->assertSee('Precision Winner')
        ->assertSee('Service Winner')
        ->assertSee('Open')
        ->assertSee('Standard');
});
