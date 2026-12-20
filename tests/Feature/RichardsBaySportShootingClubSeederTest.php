<?php

use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Venue;
use Database\Seeders\DisciplineSeeder;
use Database\Seeders\RichardsBaySportShootingClubSeeder;

it('lists Richards Bay Sport Shooting Club and its range without inventing an address', function () {
    $this->seed(DisciplineSeeder::class);
    $this->seed(RichardsBaySportShootingClubSeeder::class);
    $this->seed(RichardsBaySportShootingClubSeeder::class);

    $club = Organisation::query()->where('slug', 'richards-bay-sport-shooting-club')->first();

    expect($club)->not->toBeNull()
        ->and($club->name)->toBe('Richards Bay Sport Shooting Club')
        ->and($club->short_name)->toBe('RBSSC')
        ->and($club->type)->toBe(OrganisationType::Club)
        ->and($club->province)->toBe(Province::KwaZuluNatal)
        ->and($club->town)->toBe('Richards Bay')
        ->and($club->address)->toBeNull()
        ->and($club->email)->toBe('rbsportshootingclub@gmail.com')
        ->and($club->website_url)->toBe('https://rbssc.co.za/')
        ->and($club->visitors_welcome)->toBeTrue()
        ->and($club->disciplines->pluck('slug')->sort()->values()->all())->toBe([
            'ipsc-practical',
            'ipsc-rifle',
            'pcc',
        ])
        ->and($club->disciplines->firstWhere('pivot.is_primary', true)?->slug)->toBe('ipsc-practical')
        ->and(Organisation::query()->where('slug', 'richards-bay-sport-shooting-club')->count())->toBe(1);

    $range = Venue::query()->where('slug', 'richards-bay-sport-shooting-club-range')->first();

    expect($range)->not->toBeNull()
        ->and($range->name)->toBe('Richards Bay Sport Shooting Club Range')
        ->and($range->address)->toBeNull()
        ->and($range->lat)->toBeNull()
        ->and($range->lng)->toBeNull()
        ->and($range->max_distance_m)->toBe(100)
        ->and($range->bay_count)->toBe(10)
        ->and($range->access)->toBe(VenueAccess::GuestByArrangement)
        ->and($range->facilities)->toContain('Two 100 m rifle ranges')
        ->and($range->facilities)->toContain('50 m shotgun range')
        ->and(Venue::query()->where('slug', 'richards-bay-sport-shooting-club-range')->count())->toBe(1);

    expect(Event::query()->where('host_organisation_id', $club->id)->count())->toBe(0);

    $this->get(route('clubs.show', 'richards-bay-sport-shooting-club'))
        ->assertOk()
        ->assertSee('Richards Bay Sport Shooting Club')
        ->assertSee('KZNPSA')
        ->assertSee('rbssc.co.za')
        ->assertSee('270 members');

    $this->get(route('ranges.show', 'richards-bay-sport-shooting-club-range'))
        ->assertOk()
        ->assertSee('Richards Bay Sport Shooting Club Range')
        ->assertSee('100 m')
        ->assertSee('Tyre house');
});
