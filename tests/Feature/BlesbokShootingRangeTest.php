<?php

use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Models\Venue;

it('lists Blesbok Shooting Range at Struisbult and keeps Zincor as an alias', function () {
    $venue = Venue::query()->where('slug', 'blesbok-shooting-range')->first();

    expect($venue)->not->toBeNull()
        ->and($venue->province)->toBe(Province::Gauteng)
        ->and($venue->town)->toBe('Springs')
        ->and($venue->address)->toBe('Plover Street, Struisbult, Springs')
        ->and($venue->access)->toBe(VenueAccess::GuestByArrangement)
        ->and($venue->max_distance_m)->toBe(300)
        ->and($venue->lat)->toBeNull()
        ->and($venue->lng)->toBeNull()
        ->and($venue->aliases()->pluck('name')->sort()->values()->all())->toBe([
            'Zincor',
            'Zincor Shooting Range',
        ]);

    $this->get(route('ranges.show', 'blesbok-shooting-range'))
        ->assertOk()
        ->assertSee('Blesbok Shooting Range')
        ->assertSee('Plover Street, Struisbult, Springs')
        ->assertSee('also known as Zincor Shooting Range')
        ->assertSee('300 m grass pad')
        ->assertSee('082 976 6133')
        ->assertSee('SAPS accreditation 3000382')
        ->assertSee('Shaded rifle benches from 50 m to 200 m, about 14 shooters, any calibre')
        ->assertSee('https://www.blesbokshooting.co.za/', false)
        ->assertDontSee('data-test="range-map"', false)
        ->assertDontSee('Older community posts');

    $this->get(route('ranges.index', ['province' => 'gauteng']))
        ->assertOk()
        ->assertSee('Blesbok Shooting Range')
        ->assertSee('Springs');

    $this->get(route('ranges.show', 'zincor'))
        ->assertRedirect(route('ranges.show', 'blesbok-shooting-range'));
});
