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

it('stores Paystack secrets encrypted, applies them to config and keeps them on a blank save', function () {
    PaystackSettings::save([
        'public_key' => 'pk_test_public',
        'secret_key' => 'sk_test_secret',
        'webhook_secret' => '',
        'plan_monthly' => 'PLN_monthly',
        'plan_annual' => '',
        'pro_sales_open' => true,
    ]);

    expect(Setting::get('paystack.secret_key'))->not->toBe('sk_test_secret')
        ->and(config('services.paystack.public_key'))->toBe('pk_test_public')
        ->and(config('services.paystack.secret_key'))->toBe('sk_test_secret')
        ->and(config('services.paystack.plan_codes.monthly'))->toBe('PLN_monthly')
        ->and(config('plans.pro_enabled'))->toBeTrue();

    PaystackSettings::save([
        'public_key' => 'pk_test_public',
        'secret_key' => '',
        'plan_monthly' => 'PLN_monthly',
        'pro_sales_open' => false,
    ]);

    expect(config('services.paystack.secret_key'))->toBe('sk_test_secret')
        ->and(config('plans.pro_enabled'))->toBeFalse();
});

it('closes /upgrade to the waitlist when staff turn Pro sales off', function () {
    PaystackSettings::save(['secret_key' => 'sk_test_secret', 'plan_monthly' => 'PLN_monthly', 'pro_sales_open' => false]);

    $this->actingAs(User::factory()->create())
        ->get(route('upgrade'))
        ->assertOk()
        ->assertSee('Pro is coming');
});

it('lets staff reach the Paystack settings and keeps everyone else out', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(ManagePaystackSettings::getUrl())
        ->assertOk()
        ->assertSee('Paystack')
        ->assertSee(route('paystack.webhook'));

    $this->actingAs(User::factory()->staff()->create())
        ->get(AdminSettingsPage::getUrl())
        ->assertSee(ManagePaystackSettings::getUrl());

    $this->actingAs(User::factory()->create())
        ->get(ManagePaystackSettings::getUrl())
        ->assertRedirect()
        ->assertDontSee('Secret key');
});

it('saves keys from the form and rejects a key in the wrong field', function () {
    $this->actingAs(User::factory()->staff()->create());

    Livewire::test(ManagePaystackSettings::class)
        ->fillForm(['public_key' => 'sk_test_wrong_field'])
        ->call('save')
        ->assertHasFormErrors(['public_key' => 'regex']);

    Livewire::test(ManagePaystackSettings::class)
        ->fillForm([
            'public_key' => 'pk_test_public',
            'secret_key' => 'sk_test_secret',
            'plan_monthly' => 'PLN_monthly',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertFormSet(['secret_key' => '']);

    expect(config('services.paystack.secret_key'))->toBe('sk_test_secret');
});

it('creates the Pro plans on Paystack and saves their codes', function () {
    $this->actingAs(User::factory()->staff()->create());
    PaystackSettings::save(['secret_key' => 'sk_test_secret']);

    Http::fake(function (Request $request) {
        if ($request->method() === 'GET') {
            return Http::response(['status' => true, 'data' => []]);
        }

        $cycle = $request['interval'] === 'annually' ? 'ANNUAL' : 'MONTHLY';

        return Http::response(['status' => true, 'data' => ['plan_code' => "PLN_{$cycle}", 'name' => $request['name'], 'interval' => $request['interval'], 'amount' => $request['amount']]]);
    });

    Livewire::test(ManagePaystackSettings::class)
        ->callAction('createPlans')
        ->assertFormSet(['plan_monthly' => 'PLN_MONTHLY']);

    expect(config('services.paystack.plan_codes.monthly'))->toBe('PLN_MONTHLY');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request['name'] === 'Shooting Sports Pro (Monthly)'
        && $request['amount'] === config('plans.pricing.monthly.amount_cents'));
});
