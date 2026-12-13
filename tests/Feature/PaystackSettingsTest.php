<?php

use App\Filament\Pages\ManagePaystackSettings;
use App\Filament\Pages\Settings as AdminSettingsPage;
use App\Models\Setting;
use App\Models\User;
use App\Support\PaystackSettings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

function saveBothPaystackModes(bool $testMode): void
{
    PaystackSettings::save([
        'test_mode' => $testMode,
        'pro_sales_open' => true,
        'test_public_key' => 'pk_test_public',
        'test_secret_key' => 'sk_test_secret',
        'test_plan_monthly' => 'PLN_test_monthly',
        'live_public_key' => 'pk_live_public',
        'live_secret_key' => 'sk_live_secret',
        'live_plan_monthly' => 'PLN_live_monthly',
    ]);
}

it('applies the test or live keys and plan codes depending on the test-mode switch', function (bool $testMode, string $secret, string $plan) {
    saveBothPaystackModes($testMode);

    expect(config('services.paystack.secret_key'))->toBe($secret)
        ->and(config('services.paystack.plan_codes.monthly'))->toBe($plan)
        ->and(PaystackSettings::isTestMode())->toBe($testMode)
        ->and(config('plans.pro_enabled'))->toBeTrue();
})->with([
    'test mode' => [true, 'sk_test_secret', 'PLN_test_monthly'],
    'live mode' => [false, 'sk_live_secret', 'PLN_live_monthly'],
]);

it('stores secrets encrypted and keeps them on a blank save', function () {
    saveBothPaystackModes(true);

    expect(Setting::get('paystack.test_secret_key'))->not->toBe('sk_test_secret');

    PaystackSettings::save(['test_secret_key' => '', 'pro_sales_open' => false]);

    expect(config('services.paystack.secret_key'))->toBe('sk_test_secret')
        ->and(config('plans.pro_enabled'))->toBeFalse();
});

it('falls back to the .env keys only for the mode they belong to', function () {
    config([
        'services.paystack.secret_key' => 'sk_live_from_env',
        'services.paystack.plan_codes.monthly' => 'PLN_env',
        'services.paystack_env' => null,
    ]);

    PaystackSettings::apply();

    expect(PaystackSettings::isTestMode())->toBeFalse()
        ->and(config('services.paystack.secret_key'))->toBe('sk_live_from_env')
        ->and(PaystackSettings::details()['test_secret_key'])->toBeNull();

    PaystackSettings::save(['test_mode' => true]);

    expect(config('services.paystack.secret_key'))->toBeNull()
        ->and(config('services.paystack.plan_codes.monthly'))->toBeNull();
});

it('tells shooters payments are in test mode at checkout, and only in test mode', function (bool $testMode) {
    saveBothPaystackModes($testMode);

    $response = $this->actingAs(User::factory()->create())->get(route('upgrade'));

    $response->assertOk()->assertSee('Continue to secure checkout');

    if ($testMode) {
        $response->assertSee('Payments are in test mode.');
    } else {
        $response->assertDontSee('Payments are in test mode.');
    }
})->with(['test mode' => true, 'live mode' => false]);

it('closes /upgrade to the waitlist when staff turn Pro sales off', function () {
    saveBothPaystackModes(true);
    PaystackSettings::save(['pro_sales_open' => false]);

    $this->actingAs(User::factory()->create())
        ->get(route('upgrade'))
        ->assertOk()
        ->assertSee('Pro is coming');
});

it('lets staff reach the Paystack settings and keeps everyone else out', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(ManagePaystackSettings::getUrl())
        ->assertOk()
        ->assertSee('Test mode')
        ->assertSee(route('paystack.webhook'));

    $this->actingAs(User::factory()->staff()->create())
        ->get(AdminSettingsPage::getUrl())
        ->assertSee(ManagePaystackSettings::getUrl());

    $this->actingAs(User::factory()->create())
        ->get(ManagePaystackSettings::getUrl())
        ->assertRedirect()
        ->assertDontSee('Secret key');
});

it('saves keys from the form and rejects a live key in the test box', function () {
    $this->actingAs(User::factory()->staff()->create());

    Livewire::test(ManagePaystackSettings::class)
        ->fillForm(['test_secret_key' => 'sk_live_wrong_box'])
        ->call('save')
        ->assertHasFormErrors(['test_secret_key' => 'regex']);

    Livewire::test(ManagePaystackSettings::class)
        ->fillForm([
            'test_mode' => true,
            'test_public_key' => 'pk_test_public',
            'test_secret_key' => 'sk_test_secret',
            'test_plan_monthly' => 'PLN_monthly',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertFormSet(['test_secret_key' => '']);

    expect(config('services.paystack.secret_key'))->toBe('sk_test_secret');
});

it('creates the Pro plans on the active Paystack account and saves their codes for that mode', function () {
    $this->actingAs(User::factory()->staff()->create());
    PaystackSettings::save(['test_mode' => true, 'test_secret_key' => 'sk_test_secret']);

    Http::fake(function (Request $request) {
        if ($request->method() === 'GET') {
            return Http::response(['status' => true, 'data' => []]);
        }

        $cycle = $request['interval'] === 'annually' ? 'ANNUAL' : 'MONTHLY';

        return Http::response(['status' => true, 'data' => ['plan_code' => "PLN_{$cycle}", 'name' => $request['name'], 'interval' => $request['interval'], 'amount' => $request['amount']]]);
    });

    Livewire::test(ManagePaystackSettings::class)
        ->callAction('createPlans')
        ->assertFormSet(['test_plan_monthly' => 'PLN_MONTHLY', 'live_plan_monthly' => null]);

    expect(config('services.paystack.plan_codes.monthly'))->toBe('PLN_MONTHLY');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request['name'] === 'Shooting Sports Pro (Monthly)'
        && $request['amount'] === config('plans.pricing.monthly.amount_cents'));
});
