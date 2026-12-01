<?php

use App\Enums\Plan;
use App\Enums\SubscriptionSource;
use App\Models\User;

beforeEach(function (): void {
    config()->set('services.revenuecat.entitlement_id', 'pro');
});

it('returns disabled IAP config when the feature flag is off', function () {
    config()->set('services.revenuecat.enabled', false);
    config()->set('services.revenuecat.ios_api_key', 'appl_should_be_null');
    config()->set('services.revenuecat.android_api_key', 'goog_should_be_null');

    $response = $this->getJson('/api/v1/mobile/bootstrap')
        ->assertOk()
        ->json();

    expect($response['iap']['enabled'])->toBeFalse()
        ->and($response['iap']['ios_api_key'])->toBeNull()
        ->and($response['iap']['android_api_key'])->toBeNull()
        ->and($response['iap']['entitlement_id'])->toBe('pro');
});

it('returns the RevenueCat keys when the feature flag is on', function () {
    config()->set('services.revenuecat.enabled', true);
    config()->set('services.revenuecat.ios_api_key', 'appl_xyz');
    config()->set('services.revenuecat.android_api_key', 'goog_abc');

    $response = $this->getJson('/api/v1/mobile/bootstrap')
        ->assertOk()
        ->json();

    expect($response['iap']['enabled'])->toBeTrue()
        ->and($response['iap']['ios_api_key'])->toBe('appl_xyz')
        ->and($response['iap']['android_api_key'])->toBe('goog_abc');
});

it('includes subscription.source and manage_url on /api/v1/me for iOS subscribers', function () {
    $user = User::factory()->pro()->create([
        'subscription_source' => SubscriptionSource::Ios->value,
        'store_product_id' => 'shootingsports_pro_monthly_45',
    ]);

    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/me')
        ->assertOk()
        ->json();

    expect($response['data']['subscription']['source'])->toBe('ios')
        ->and($response['data']['subscription']['store_product_id'])->toBe('shootingsports_pro_monthly_45')
        ->and($response['data']['subscription']['manage_url'])->toBe('https://apps.apple.com/account/subscriptions');
});

it('emits null manage_url on /api/v1/me for Paystack subscribers', function () {
    $user = User::factory()->pro()->create([
        'subscription_source' => SubscriptionSource::Paystack->value,
    ]);

    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/me')
        ->assertOk()
        ->json();

    expect($response['data']['subscription']['source'])->toBe('paystack')
        ->and($response['data']['subscription']['manage_url'])->toBeNull();
});

it('emits a null subscription source for Free users', function () {
    $user = User::factory()->create(['plan' => Plan::Free]);
    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/me')
        ->assertOk()
        ->json();

    expect($response['data']['subscription']['source'])->toBeNull()
        ->and($response['data']['subscription']['manage_url'])->toBeNull();
});
