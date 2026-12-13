<?php

use App\Models\Discipline;
use Database\Seeders\DisciplineSeeder;
use Illuminate\Support\Facades\Storage;

it('publishes a hero image for the Bisley discipline', function () {
    Storage::fake('media');

    $this->seed(DisciplineSeeder::class);

    $discipline = Discipline::query()->where('slug', 'bisley')->first();

    expect($discipline)->not->toBeNull()
        ->and($discipline->image_path)->toBe('discipline-images/bisley.jpg');

    Storage::disk('media')->assertExists('discipline-images/bisley.jpg');
});

it('reparents F-Class, Target Rifle and F-Sporting under the Bisley discipline', function () {
    $this->seed(DisciplineSeeder::class);

    $bisley = Discipline::query()->where('slug', 'bisley')->first();

    expect($bisley)->not->toBeNull()
        ->and($bisley->name)->toBe('Bisley')
        ->and($bisley->parent_id)->toBeNull();

    foreach (['f-class', 'target-rifle', 'f-sporting'] as $slug) {
        $child = Discipline::query()->where('slug', $slug)->first();

        expect($child)->not->toBeNull()
            ->and($child->parent_id)->toBe($bisley->id)
            ->and($child->is_published)->toBeTrue();
    }
});

it('renames an existing bisley-fullbore row to bisley in place', function () {
    // A database that was seeded before the slug change carries the old
    // `bisley-fullbore` slug. The seeder must rename it without losing
    // the primary key — otherwise event and organisation pivots to it
    // would orphan.
    $original = Discipline::factory()->create([
        'slug' => 'bisley-fullbore',
        'name' => 'Bisley & Fullbore',
    ]);

    $this->seed(DisciplineSeeder::class);

    expect(Discipline::query()->where('slug', 'bisley-fullbore')->exists())->toBeFalse()
        ->and(Discipline::query()->whereKey($original->id)->value('slug'))->toBe('bisley');
});

it('publishes a backing image for the Action / Defensive discipline', function () {
    Storage::fake('media');

    $this->seed(DisciplineSeeder::class);

    $discipline = Discipline::query()->where('slug', 'action-defensive')->first();

    expect($discipline)->not->toBeNull()
        ->and($discipline->image_path)->toBe('discipline-images/action-defensive.jpg');

    Storage::disk('media')->assertExists('discipline-images/action-defensive.jpg');

    $this->get(route('disciplines.show', 'action-defensive'))
        ->assertOk()
        ->assertSee('has-photo', false)
        ->assertSee('discipline-images/action-defensive.jpg', false);
});

it('shows each sport photo on the sports directory', function () {
    Storage::fake('media');

    $this->seed(DisciplineSeeder::class);

    $this->get(route('disciplines.index'))
        ->assertOk()
        ->assertSee('images/disciplines/nrl-hunter.jpg', false)
        ->assertSee('images/disciplines/ipsc-practical.jpg', false)
        ->assertSee('images/disciplines/steel-challenge.jpg', false)
        ->assertSee('images/disciplines/gong-shooting.jpg', false)
        ->assertSee('images/disciplines/multigun.jpg', false)
        ->assertSee('images/disciplines/precision-rifle.jpg', false);
});

it('publishes a backing image for the gong shoot discipline', function () {
    Storage::fake('media');

    $this->seed(DisciplineSeeder::class);

    $discipline = Discipline::query()->where('slug', 'gong-shooting')->first();

    expect($discipline)->not->toBeNull()
        ->and($discipline->image_path)->toBe('discipline-images/gong-shooting.jpg');

    Storage::disk('media')->assertExists('discipline-images/gong-shooting.jpg');

    $this->get(route('disciplines.show', 'gong-shooting'))
        ->assertOk()
        ->assertSee('has-photo', false)
        ->assertSee('discipline-images/gong-shooting.jpg', false);
});

it('shares the valley photograph across the long-range rifle disciplines without their own hero', function () {
    Storage::fake('media');

    $this->seed(DisciplineSeeder::class);

    $slugs = ['22lr-elr', 'f-class', 'target-rifle', 'pr22-rimfire'];

    expect(Discipline::query()->whereIn('slug', $slugs)->pluck('image_path', 'slug')->all())
        ->toEqual(array_fill_keys($slugs, 'discipline-images/long-range.jpg'));

    Storage::disk('media')->assertExists('discipline-images/long-range.jpg');

    $this->get(route('disciplines.show', 'f-class'))
        ->assertOk()
        ->assertSee('has-photo', false)
        ->assertSee('discipline-images/long-range.jpg', false);
});

it('moves ELR and NRL Hunter off the shared valley photograph onto their own heroes', function () {
    Storage::fake('media');

    $this->seed(DisciplineSeeder::class);

    Discipline::query()->whereIn('slug', ['elr', 'nrl-hunter'])->update([
        'image_path' => 'discipline-images/long-range.jpg',
    ]);

    $this->seed(DisciplineSeeder::class);

    expect(Discipline::query()->whereIn('slug', ['elr', 'nrl-hunter', 'ipsc-practical', 'steel-challenge'])->pluck('image_path', 'slug')->all())
        ->toEqual([
            'elr' => 'discipline-images/elr.jpg',
            'nrl-hunter' => 'discipline-images/nrl-hunter.jpg',
            'ipsc-practical' => 'discipline-images/ipsc-practical.jpg',
            'steel-challenge' => 'discipline-images/steel-challenge.jpg',
        ]);
});

it('gives precision rifle its own hero instead of the shared valley photograph', function () {
    Storage::fake('media');

    $this->seed(DisciplineSeeder::class);

    Discipline::query()->where('slug', 'precision-rifle')->update([
        'image_path' => 'discipline-images/long-range.jpg',
    ]);

    $this->seed(DisciplineSeeder::class);

    $discipline = Discipline::query()->where('slug', 'precision-rifle')->first();

    expect($discipline)->not->toBeNull()
        ->and($discipline->image_path)->toBe('discipline-images/precision-rifle.jpg');

    Storage::disk('media')->assertExists('discipline-images/precision-rifle.jpg');

    $this->get(route('disciplines.show', 'precision-rifle'))
        ->assertOk()
        ->assertSee('discipline-images/precision-rifle.jpg', false);
});

it('publishes a backing image for the Multigun discipline', function () {
    Storage::fake('media');

    $this->seed(DisciplineSeeder::class);

    $discipline = Discipline::query()->where('slug', 'multigun')->first();

    expect($discipline)->not->toBeNull()
        ->and($discipline->image_path)->toBe('discipline-images/multigun.jpg');

    Storage::disk('media')->assertExists('discipline-images/multigun.jpg');

    $this->get(route('disciplines.show', 'multigun'))
        ->assertOk()
        ->assertSee('has-photo', false)
        ->assertSee('discipline-images/multigun.jpg', false);
});

it('leaves a staff-curated hero image on a discipline alone', function () {
    Storage::fake('media');

    $this->seed(DisciplineSeeder::class);

    Discipline::query()
        ->where('slug', 'bisley')
        ->update(['image_path' => 'discipline-images/custom-upload.jpg']);

    $this->seed(DisciplineSeeder::class);

    expect(Discipline::query()->where('slug', 'bisley')->value('image_path'))
        ->toBe('discipline-images/custom-upload.jpg');
});
