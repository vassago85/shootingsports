<?php

use App\Enums\EventLevel;
use App\Enums\EventPublication;
use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Venue;
use Database\Seeders\DisciplineSeeder;
use Database\Seeders\PortElizabethRiflePistolClubSeeder;

it('lists Port Elizabeth Rifle and Pistol Club, its Greenbushes range, and the published calendar', function () {
    $this->travelTo('2026-12-19 09:00:00');
    $this->seed(DisciplineSeeder::class);
    $this->seed(PortElizabethRiflePistolClubSeeder::class);
    $this->seed(PortElizabethRiflePistolClubSeeder::class);

    $club = Organisation::query()->where('slug', 'port-elizabeth-rifle-and-pistol-club')->first();

    expect($club)->not->toBeNull()
        ->and($club->name)->toBe('Port Elizabeth Rifle and Pistol Club')
        ->and($club->short_name)->toBe('PERPC')
        ->and($club->type)->toBe(OrganisationType::Club)
        ->and($club->province)->toBe(Province::EasternCape)
        ->and($club->town)->toBe('Port Elizabeth')
        ->and($club->address)->toBe('Blomme Lane, Greenbushes')
        ->and($club->email)->toBe('info@perpc.co.za')
        ->and($club->phone)->toBe('041 585 0157')
        ->and($club->website_url)->toBe('https://perpc.co.za/')
        ->and($club->logo_path)->toBe('organisation-logos/perpc.png')
        ->and($club->visitors_welcome)->toBeTrue()
        ->and($club->disciplines->pluck('slug')->sort()->values()->all())->toBe([
            'ipsc-practical',
            'steel-challenge',
        ])
        ->and(Organisation::query()->where('slug', 'port-elizabeth-rifle-and-pistol-club')->count())->toBe(1);

    $range = Venue::query()->where('slug', 'port-elizabeth-rifle-and-pistol-club-range')->first();

    expect($range)->not->toBeNull()
        ->and($range->name)->toBe('Port Elizabeth Rifle and Pistol Club Range')
        ->and($range->address)->toBe('Blomme Lane, Greenbushes')
        ->and($range->max_distance_m)->toBe(200)
        ->and($range->access)->toBe(VenueAccess::GuestByArrangement)
        ->and($range->lat)->toBeNull()
        ->and($range->lng)->toBeNull()
        ->and($range->facilities)->toContain('200 m rifle range')
        ->and(Venue::query()->where('slug', 'port-elizabeth-rifle-and-pistol-club-range')->count())->toBe(1);

    $hosted = Event::query()->where('host_organisation_id', $club->id);

    expect($hosted->count())->toBe(12)
        ->and(Event::query()->where('slug', 'perpc-handgun-league-2026-12-05')->exists())->toBeFalse();

    $clubShoot = Event::query()->where('slug', 'perpc-club-shoot-handgun-pcc-2027-01-16')->first();

    expect($clubShoot)->not->toBeNull()
        ->and($clubShoot->venue_id)->toBe($range->id)
        ->and($clubShoot->publication)->toBe(EventPublication::Published)
        ->and($clubShoot->all_day)->toBeTrue()
        ->and($clubShoot->starts_at->toDateString())->toBe('2027-01-16');

    $marchLeague = Event::query()->where('slug', 'perpc-handgun-pcc-league-2027-03-20')->first();

    expect($marchLeague)->not->toBeNull()
        ->and($marchLeague->all_day)->toBeFalse()
        ->and($marchLeague->starts_at->format('Y-m-d H:i'))->toBe('2027-03-20 08:00')
        ->and($marchLeague->ends_at?->format('Y-m-d H:i'))->toBe('2027-03-20 17:00');

    $falcon = Event::query()->where('slug', 'perpc-handgun-pcc-league-falcon-2027-01-16')->first();

    expect($falcon)->not->toBeNull()
        ->and($falcon->venue_id)->toBeNull()
        ->and($falcon->level)->toBe(EventLevel::Series)
        ->and($falcon->description)->toContain('Falcon');

    $nationals = Event::query()->where('slug', 'perpc-sa-handgun-champs-round-2-magnum-2027-06-05')->first();

    expect($nationals)->not->toBeNull()
        ->and($nationals->level)->toBe(EventLevel::National)
        ->and($nationals->ends_at?->toDateString())->toBe('2027-06-06')
        ->and($nationals->venue_id)->toBeNull();

    $this->get(route('clubs.show', 'port-elizabeth-rifle-and-pistol-club'))
        ->assertOk()
        ->assertSee('Port Elizabeth Rifle and Pistol Club')
        ->assertSee('Blomme Lane, Greenbushes')
        ->assertSee('perpc.co.za')
        ->assertSee('R1,150')
        ->assertSee('Safety Orientation Workshop')
        ->assertSee('Club shoot – Handgun & PCC – PERPC')
        ->assertSee('Port Elizabeth Rifle and Pistol Club Range');

    $this->get(route('ranges.show', 'port-elizabeth-rifle-and-pistol-club-range'))
        ->assertOk()
        ->assertSee('Port Elizabeth Rifle and Pistol Club Range')
        ->assertSee('Blomme Lane, Greenbushes')
        ->assertSee('200 m')
        ->assertSee('15 shorter ranges from 5 m to 50 m');

    $this->get(route('events.show', 'perpc-handgun-pcc-league-2027-03-20'))
        ->assertOk()
        ->assertSee('PERPC Handgun & PCC League II')
        ->assertSee('08:00')
        ->assertSee('17:00');
});
