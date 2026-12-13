<?php

use App\Enums\DisciplineFamily;
use App\Filament\Support\EventDisciplineSelect;
use App\Models\Discipline;

it('offers unpublished disciplines so imported chips render a name, not an id', function () {
    // SAPRF imports tag centerfire matches with the `prs` slug, which
    // lives as an unpublished child under Precision Rifle. The staff
    // event form has to resolve that id to "PRS" or the chip prints
    // the bare database id (what this test guards against).
    $parent = Discipline::factory()->create([
        'slug' => 'precision-rifle',
        'name' => 'Precision Rifle',
        'family' => DisciplineFamily::Rifle,
        'is_published' => true,
    ]);

    $prs = Discipline::factory()->create([
        'slug' => 'prs',
        'name' => 'PRS',
        'family' => DisciplineFamily::Rifle,
        'parent_id' => $parent->id,
        'is_published' => false,
    ]);

    $options = EventDisciplineSelect::groupedOptions();

    $rifle = $options['Rifle'] ?? [];

    expect($rifle)->toHaveKey($prs->id)
        ->and($rifle[$prs->id])->toBe('PRS')
        ->and($rifle)->toHaveKey($parent->id)
        ->and($rifle[$parent->id])->toBe('Precision Rifle');
});
