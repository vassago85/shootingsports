<?php

use App\Enums\ListingStatus;
use App\Enums\ProviderCategory;
use App\Enums\Province;
use App\Models\Provider;

beforeEach(function () {
    $this->withoutVite();
});

it('treats every entry in primary_services as a primary role alongside category', function () {
    $provider = Provider::factory()->create([
        'name' => 'Test Multi Primary',
        'slug' => 'test-multi-primary',
        'category' => ProviderCategory::Dealer,
        'primary_services' => [ProviderCategory::Gunsmith->value, ProviderCategory::ChassisStocks->value],
        'services' => [ProviderCategory::Optics->value],
        'status' => ListingStatus::Published,
        'province' => Province::Gauteng,
    ]);

    expect($provider->primaryCategories()->pluck('value')->all())->toBe([
        ProviderCategory::Dealer->value,
        ProviderCategory::Gunsmith->value,
        ProviderCategory::ChassisStocks->value,
    ])
        ->and($provider->serviceCategories()->pluck('value')->all())->toBe([
            ProviderCategory::Optics->value,
        ])
        ->and($provider->isPrimary(ProviderCategory::Gunsmith))->toBeTrue()
        ->and($provider->isPrimary(ProviderCategory::ChassisStocks))->toBeTrue()
        ->and($provider->isPrimary(ProviderCategory::Dealer))->toBeTrue()
        ->and($provider->isPrimary(ProviderCategory::Optics))->toBeFalse()
        ->and($provider->offers(ProviderCategory::Optics))->toBeTrue();
});

it('lists a multi-primary supplier under Primary on every matching category page', function () {
    Provider::factory()->create([
        'name' => 'Multi Primary Audit',
        'slug' => 'multi-primary-audit',
        'category' => ProviderCategory::Dealer,
        'primary_services' => [ProviderCategory::Gunsmith->value, ProviderCategory::ChassisStocks->value],
        'services' => null,
        'status' => ListingStatus::Published,
        'province' => Province::Gauteng,
    ]);

    foreach ([
        ProviderCategory::Dealer,
        ProviderCategory::Gunsmith,
        ProviderCategory::ChassisStocks,
    ] as $category) {
        $html = $this->get(route('suppliers.category', $category->urlSlug()))
            ->assertOk()
            ->getContent();

        $primaryPos = strpos($html, 'Multi Primary Audit');
        $secondaryPos = strpos($html, 'class="dir-secondary"');

        expect($primaryPos)->not->toBeFalse(
            "Multi Primary Audit missing from /suppliers/{$category->urlSlug()}",
        );

        // Supplier must render before the "Secondary" heading, if one is present.
        if ($secondaryPos !== false) {
            expect($primaryPos)->toBeLessThan(
                $secondaryPos,
                "Multi Primary Audit landed under Secondary on /suppliers/{$category->urlSlug()}",
            );
        }
    }
});

it('still lists an unrelated category page under Secondary when the supplier only has services there', function () {
    Provider::factory()->create([
        'name' => 'Primary Plus Side',
        'slug' => 'primary-plus-side',
        'category' => ProviderCategory::Dealer,
        'primary_services' => [ProviderCategory::Gunsmith->value],
        'services' => [ProviderCategory::Optics->value],
        'status' => ListingStatus::Published,
        'province' => Province::Gauteng,
    ]);

    $html = $this->get(route('suppliers.category', ProviderCategory::Optics->urlSlug()))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Primary Plus Side')
        ->toContain('class="dir-secondary"');

    $primaryPos = strpos($html, 'Primary Plus Side');
    $secondaryPos = strpos($html, 'class="dir-secondary"');
    expect($primaryPos)->toBeGreaterThan($secondaryPos);
});

it('renders every primary role on the supplier profile page', function () {
    $provider = Provider::factory()->create([
        'name' => 'Profile Primary Roles',
        'slug' => 'profile-primary-roles',
        'category' => ProviderCategory::Dealer,
        'primary_services' => [ProviderCategory::Gunsmith->value, ProviderCategory::ChassisStocks->value],
        'services' => [ProviderCategory::Optics->value],
        'status' => ListingStatus::Published,
        'province' => Province::Gauteng,
    ]);

    $this->get(route('suppliers.show', $provider->slug))
        ->assertOk()
        ->assertSee('Dealer')
        ->assertSee('Gunsmith')
        ->assertSee('Chassis')
        ->assertSee('Optics')
        ->assertSee('Secondary');
});
