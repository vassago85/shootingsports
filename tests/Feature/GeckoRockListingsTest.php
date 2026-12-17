<?php

use App\Enums\ProviderCategory;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Models\Provider;
use App\Models\Venue;

it('lists Gecko Rock Range as an appointment range near Touwsrivier', function () {
    $venue = Venue::query()->where('slug', 'gecko-rock-range')->first();

    expect($venue)->not->toBeNull()
        ->and($venue->province)->toBe(Province::WesternCape)
        ->and($venue->town)->toBe('Touwsrivier')
        ->and($venue->access)->toBe(VenueAccess::GuestByArrangement)
        ->and((float) $venue->lat)->toEqual(-33.53445)
        ->and((float) $venue->lng)->toEqual(20.11852);

    $this->get(route('ranges.show', 'gecko-rock-range'))
        ->assertOk()
        ->assertSee('Gecko Rock Range')
        ->assertSee('Nougaspoort Valley, Touwsrivier, 6880')
        ->assertSee('about 25 km from Touwsrivier')
        ->assertSee('Zero Points Down Academy')
        ->assertSee('Access is by appointment')
        ->assertSee('082 493 8733')
        ->assertSee('Handgun, rifle and shotgun bays')
        ->assertSee('https://geckorock.co.za/activities/shooting/', false)
        ->assertSee('data-test="range-map"', false)
        ->assertDontSee('jonathan@zeropointsdownacademy.com');

    $this->get(route('ranges.index', ['province' => 'western-cape']))
        ->assertOk()
        ->assertSee('Gecko Rock Range')
        ->assertSee('Touwsrivier');
});

it('lists Zero Points Down Academy as a firearm training provider at Gecko Rock', function () {
    $provider = Provider::query()->where('slug', 'zero-points-down-academy')->first();

    expect($provider)->not->toBeNull()
        ->and($provider->category)->toBe(ProviderCategory::Instructor)
        ->and($provider->province)->toBe(Province::WesternCape)
        ->and($provider->town)->toBe('Touwsrivier')
        ->and($provider->phone)->toBe('076 838 5150');

    $this->get(route('suppliers.show', 'zero-points-down-academy'))
        ->assertOk()
        ->assertSee('Zero Points Down Academy')
        ->assertSee('Instructor / academy')
        ->assertSee('PFTC and SAPS accredited firearm training at Gecko Rock, Touwsrivier.')
        ->assertSee('Gecko Rock Range')
        ->assertSee('R3,250')
        ->assertSee('076 838 5150')
        ->assertSee('https://www.zeropointsdownacademy.com/#book', false)
        ->assertDontSee('jonathan@zeropointsdownacademy.com');

    $this->get(route('suppliers.category', 'instructor'))
        ->assertOk()
        ->assertSee('Zero Points Down Academy')
        ->assertSee('Touwsrivier');
});
