<?php

use App\Enums\ProviderCategory;
use App\Enums\ProviderTier;
use App\Enums\Province;
use App\Models\Provider;
use Database\Seeders\FalconFirearmAcademySeeder;

it('lists Falcon Firearm Academy as an instructor-and-dealer supplier in Port Elizabeth', function () {
    $this->seed(FalconFirearmAcademySeeder::class);
    $this->seed(FalconFirearmAcademySeeder::class);

    $provider = Provider::query()->where('slug', 'falcon-firearm-academy')->first();

    expect($provider)->not->toBeNull()
        ->and($provider->name)->toBe('Falcon Firearm Academy')
        ->and($provider->category)->toBe(ProviderCategory::Instructor)
        ->and($provider->tier)->toBe(ProviderTier::Free)
        ->and($provider->province)->toBe(Province::EasternCape)
        ->and($provider->town)->toBe('Port Elizabeth')
        ->and($provider->email)->toBe('info@falconacademy.co.za')
        ->and($provider->phone)->toBe('041 367 2632')
        ->and($provider->website_url)->toBe('https://falconacademy.co.za/')
        ->and($provider->primaryCategories()->map->value->all())->toBe([
            ProviderCategory::Instructor->value,
            ProviderCategory::Dealer->value,
        ])
        ->and($provider->serviceCategories()->map->value->all())->toBe([
            ProviderCategory::Ammunition->value,
        ])
        ->and($provider->offers(ProviderCategory::Instructor))->toBeTrue()
        ->and($provider->offers(ProviderCategory::Dealer))->toBeTrue()
        ->and($provider->offers(ProviderCategory::Ammunition))->toBeTrue()
        ->and(Provider::query()->where('slug', 'falcon-firearm-academy')->count())->toBe(1);

    $this->get(route('suppliers.show', 'falcon-firearm-academy'))
        ->assertOk()
        ->assertSee('Falcon Firearm Academy')
        ->assertSee('2 Cactus Road')
        ->assertSee('PFTC')
        ->assertSee('falconacademy.co.za');
});
