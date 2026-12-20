<?php

use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Models\Organisation;
use App\Models\Venue;
use Database\Seeders\DisciplineSeeder;
use Database\Seeders\PrecisionBenchrestSeeder;

it('publishes SAPSSF, FSBSA and Excalibur Shooting Club with the WRABF-rules benchrest range', function () {
    $this->seed(DisciplineSeeder::class);
    $this->seed(PrecisionBenchrestSeeder::class);
    $this->seed(PrecisionBenchrestSeeder::class);

    $sapssf = Organisation::query()->where('slug', 'sapssf')->first();

    expect($sapssf)->not->toBeNull()
        ->and($sapssf->type)->toBe(OrganisationType::Federation)
        ->and($sapssf->province)->toBeNull()
        ->and($sapssf->town)->toBeNull()
        ->and($sapssf->email)->toBeNull()
        ->and($sapssf->website_url)->toBe('https://www.sapssf.com/')
        ->and($sapssf->accredited)->toBeTrue()
        ->and($sapssf->disciplines->pluck('slug')->sort()->values()->all())->toBe([
            'benchrest-airgun',
            'rimfire-benchrest',
        ]);

    $fsbsa = Organisation::query()->where('slug', 'fsbsa')->first();

    expect($fsbsa)->not->toBeNull()
        ->and($fsbsa->type)->toBe(OrganisationType::ProvincialBody)
        ->and($fsbsa->province)->toBe(Province::FreeState)
        ->and($fsbsa->town)->toBe('Welkom')
        ->and($fsbsa->email)->toBe('zs4nsv51@gmail.com')
        ->and($fsbsa->phone)->toBeNull()
        ->and($fsbsa->description)->not->toContain('Schoonwinkel')
        ->and($fsbsa->description)->not->toContain('Nick');

    $excalibur = Organisation::query()->where('slug', 'excalibur-shooting-club')->first();

    expect($excalibur)->not->toBeNull()
        ->and($excalibur->type)->toBe(OrganisationType::Club)
        ->and($excalibur->province)->toBe(Province::FreeState)
        ->and($excalibur->town)->toBe('Welkom')
        ->and($excalibur->address)->toBe('Badenhorst Street, Welkom Mines')
        ->and($excalibur->phone)->toBe('081 247 6214')
        ->and($excalibur->disciplines->pluck('slug')->sort()->values()->all())->toBe([
            'benchrest-airgun',
            'rimfire-benchrest',
        ]);

    $range = Venue::query()->where('slug', 'excalibur-firearms-range')->first();

    expect($range)->not->toBeNull()
        ->and($range->town)->toBe('Welkom')
        ->and($range->address)->toBe('Badenhorst Street, Welkom Mines, 9460')
        ->and((float) $range->lat)->toBe(-28.0137)
        ->and((float) $range->lng)->toBe(26.748119)
        ->and($range->max_distance_m)->toBe(50)
        ->and($range->access)->toBe(VenueAccess::GuestByArrangement)
        ->and($range->facilities)->toContain('25 m Air Rifle Benchrest line')
        ->and($range->facilities)->toContain('50 m Rimfire Benchrest line');

    expect(Organisation::query()->where('slug', 'sapssf')->count())->toBe(1)
        ->and(Organisation::query()->where('slug', 'fsbsa')->count())->toBe(1)
        ->and(Organisation::query()->where('slug', 'excalibur-shooting-club')->count())->toBe(1)
        ->and(Venue::query()->where('slug', 'excalibur-firearms-range')->count())->toBe(1);

    $this->get(route('federations.show', 'sapssf'))
        ->assertOk()
        ->assertSee('South African Precision Sport Shooting Federation')
        ->assertSee('WRABF');

    $this->get(route('federations.show', 'fsbsa'))
        ->assertOk()
        ->assertSee('Free State Benchrest Shooting Association')
        ->assertSee('Excalibur FireArms Range')
        ->assertDontSee('Schoonwinkel');

    $this->get(route('clubs.show', 'excalibur-shooting-club'))
        ->assertOk()
        ->assertSee('Excalibur Shooting Club')
        ->assertSee('Badenhorst Street');

    $this->get(route('ranges.show', 'excalibur-firearms-range'))
        ->assertOk()
        ->assertSee('Excalibur FireArms Range')
        ->assertSee('25 m Air Rifle Benchrest');
});

it('surfaces the Excalibur club on the air rifle division via benchrest-airgun', function () {
    $this->seed(DisciplineSeeder::class);
    $this->seed(PrecisionBenchrestSeeder::class);

    $this->get(route('divisions.show', 'air-rifle'))
        ->assertOk()
        ->assertSee('Excalibur Shooting Club');
});
