<?php

use App\Enums\DisciplineFamily;
use App\Models\Discipline;
use App\Models\Event;

beforeEach(function (): void {
    $this->withoutVite();
});

it('collapses a child discipline onto its parent name', function () {
    $parent = Discipline::factory()->create([
        'slug' => 'precision-rifle',
        'name' => 'Precision Rifle',
        'family' => DisciplineFamily::Rifle,
    ]);

    $child = Discipline::factory()->create([
        'slug' => 'prs',
        'name' => 'PRS',
        'parent_id' => $parent->id,
        'family' => DisciplineFamily::Rifle,
    ]);

    expect($child->displayName())->toBe('Precision Rifle');
    expect($parent->displayName())->toBe('Precision Rifle');
});

it('serializes an event tagged with a child discipline using the specific name and the rolled-up display name', function () {
    // The app card and the website event page have to agree on what
    // shooters are looking at. Both surfaces show the specific
    // discipline ("PRS"); the rolled-up label ("Precision Rifle") is
    // still available for anywhere that needs the parent grouping,
    // under `display_name`.
    $parent = Discipline::factory()->create([
        'slug' => 'precision-rifle',
        'name' => 'Precision Rifle',
        'family' => DisciplineFamily::Rifle,
    ]);

    $child = Discipline::factory()->create([
        'slug' => 'prs',
        'name' => 'PRS',
        'parent_id' => $parent->id,
        'family' => DisciplineFamily::Rifle,
    ]);

    $event = Event::factory()->confirmed()->create();
    $event->disciplines()->attach($child->id, ['is_primary' => true]);

    $row = $this->getJson(route('api.v1.events.show', ['event' => $event->slug]))
        ->assertOk()
        ->json('data');

    $disciplines = collect($row['disciplines']);
    $prs = $disciplines->firstWhere('slug', 'prs');

    expect($prs)->not->toBeNull()
        ->and($prs['name'])->toBe('PRS')
        ->and($prs['display_name'])->toBe('Precision Rifle')
        ->and($prs['family'])->toBe('rifle')
        ->and($prs['family_label'])->toBe('Rifle');
});
