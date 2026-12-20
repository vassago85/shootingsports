<?php

use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Models\Organisation;
use App\Models\Venue;
use Database\Seeders\DisciplineSeeder;
use Database\Seeders\NorthcliffAirRifleSeeder;
use Database\Seeders\PretoriaEastAirgunClubSeeder;
use Database\Seeders\SaaraAndSaftaaSeeder;

beforeEach(function (): void {
    $this->seed(DisciplineSeeder::class);
});

it('seeds SAARA and SAFTAA as national air rifle associations', function () {
    $this->seed(SaaraAndSaftaaSeeder::class);
    $this->seed(SaaraAndSaftaaSeeder::class);

    expect(Organisation::query()->whereIn('slug', ['saara', 'saftaa'])->count())->toBe(2);

    $saara = Organisation::query()->where('slug', 'saara')->first();

    expect($saara)->not->toBeNull()
        ->and($saara->name)->toBe('South African Airgun Rifle Association')
        ->and($saara->short_name)->toBe('SAARA')
        ->and($saara->type)->toBe(OrganisationType::Association)
        ->and($saara->province)->toBeNull()
        ->and($saara->website_url)->toBe('https://www.saara.org.za/')
        ->and($saara->disciplines->pluck('slug')->all())->toBe(['10m-air-rifle']);

    $saftaa = Organisation::query()->where('slug', 'saftaa')->first();

    expect($saftaa)->not->toBeNull()
        ->and($saftaa->name)->toBe('South African Field Target Airgun Association')
        ->and($saftaa->short_name)->toBe('SAFTAA')
        ->and($saftaa->type)->toBe(OrganisationType::Association)
        ->and($saftaa->email)->toBe('saftaa.mail@gmail.com')
        ->and($saftaa->website_url)->toBe('https://www.saftaa.co.za/')
        ->and($saftaa->disciplines->pluck('slug')->sort()->values()->all())->toBe([
            'field-target',
            'hunter-field-target',
        ])
        ->and($saftaa->disciplines->firstWhere('pivot.is_primary', true)?->slug)->toBe('field-target');

    $this->get(route('clubs.show', 'saara'))
        ->assertOk()
        ->assertSee('South African Airgun Rifle Association')
        ->assertSee('www.saara.org.za');

    $this->get(route('clubs.show', 'saftaa'))
        ->assertOk()
        ->assertSee('South African Field Target Airgun Association')
        ->assertSee('www.saftaa.co.za')
        ->assertSee('World Field Target Federation');
});

it('seeds Pretoria East Airgun Club at Sandonia Golf Club', function () {
    $this->seed(PretoriaEastAirgunClubSeeder::class);
    $this->seed(PretoriaEastAirgunClubSeeder::class);

    $club = Organisation::query()->where('slug', 'pretoria-east-airgun-club')->first();

    expect($club)->not->toBeNull()
        ->and($club->name)->toBe('Pretoria East Airgun Club')
        ->and($club->short_name)->toBe('POLK')
        ->and($club->type)->toBe(OrganisationType::Club)
        ->and($club->province)->toBe(Province::Gauteng)
        ->and($club->town)->toBe('Pretoria')
        ->and($club->address)->toBe('23 Reier Road, Kameeldrift East')
        ->and($club->email)->toBe('info@polk.co.za')
        ->and($club->phone)->toBe('083 940 4006')
        ->and($club->website_url)->toBe('https://polk-hft.co.za/')
        ->and($club->visitors_welcome)->toBeTrue()
        ->and($club->disciplines->pluck('slug')->sort()->values()->all())->toBe([
            'field-target',
            'hunter-field-target',
        ])
        ->and($club->disciplines->firstWhere('pivot.is_primary', true)?->slug)
        ->toBe('hunter-field-target');

    $range = Venue::query()->where('slug', 'sandonia-golf-club')->first();

    expect($range)->not->toBeNull()
        ->and($range->name)->toBe('Sandonia Golf Club')
        ->and($range->address)->toBe('23 Reier Road, Kameeldrift East')
        ->and((float) $range->lat)->toBe(-25.663721)
        ->and((float) $range->lng)->toBe(28.332691)
        ->and($range->max_distance_m)->toBe(42)
        ->and($range->access)->toBe(VenueAccess::GuestByArrangement)
        ->and($range->facilities)->toContain('Hunter Field Target course up to 42 m')
        ->and(Venue::query()->where('slug', 'sandonia-golf-club')->count())->toBe(1);

    $this->get(route('clubs.show', 'pretoria-east-airgun-club'))
        ->assertOk()
        ->assertSee('Pretoria East Airgun Club')
        ->assertSee('Sandonia')
        ->assertSee('Hunter Field Target');

    $this->get(route('ranges.show', 'sandonia-golf-club'))
        ->assertOk()
        ->assertSee('Sandonia Golf Club')
        ->assertSee('Kameeldrift East');
});

it('seeds the Northcliff Country Club air rifle section', function () {
    $this->seed(NorthcliffAirRifleSeeder::class);
    $this->seed(NorthcliffAirRifleSeeder::class);

    $club = Organisation::query()->where('slug', 'northcliff-country-club-air-rifle')->first();

    expect($club)->not->toBeNull()
        ->and($club->name)->toBe('Northcliff Country Club Air Rifle')
        ->and($club->type)->toBe(OrganisationType::Club)
        ->and($club->province)->toBe(Province::Gauteng)
        ->and($club->town)->toBe('Johannesburg')
        ->and($club->address)->toBe('Corner Fir and Pendoring Road, Northcliff')
        ->and($club->email)->toBe('manager@northcliffcountryclub.co.za')
        ->and($club->phone)->toBe('065 604 9227')
        ->and($club->visitors_welcome)->toBeTrue()
        ->and($club->disciplines->pluck('slug')->all())->toBe(['10m-air-rifle']);

    $range = Venue::query()->where('slug', 'northcliff-country-club')->first();

    expect($range)->not->toBeNull()
        ->and($range->name)->toBe('Northcliff Country Club')
        ->and($range->lat)->toBeNull()
        ->and($range->lng)->toBeNull()
        ->and($range->access)->toBe(VenueAccess::GuestByArrangement)
        ->and($range->facilities)->toContain('Last-Sunday-of-the-month club air rifle shoot');

    $this->get(route('clubs.show', 'northcliff-country-club-air-rifle'))
        ->assertOk()
        ->assertSee('Northcliff Country Club Air Rifle')
        ->assertSee('last Sunday of every month');

    $this->get(route('ranges.show', 'northcliff-country-club'))
        ->assertOk()
        ->assertSee('Northcliff Country Club');
});

it('lists the four new organisations in the air rifle division page', function () {
    $this->seed(SaaraAndSaftaaSeeder::class);
    $this->seed(PretoriaEastAirgunClubSeeder::class);
    $this->seed(NorthcliffAirRifleSeeder::class);

    $this->get(route('divisions.show', 'air-rifle'))
        ->assertOk()
        ->assertSee('Pretoria East Airgun Club')
        ->assertSee('Northcliff Country Club Air Rifle');
});
