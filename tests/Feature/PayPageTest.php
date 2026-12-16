<?php

use App\Enums\PartnerCheckoutStatus;
use App\Models\OrganisationPayoutAccount;
use App\Models\PartnerCheckout;
use App\Models\PartnerSite;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.paystack.secret_key' => 'sk_test_dummy',
        'services.paystack.base_url' => 'https://api.paystack.co',
        'services.paystack.currency' => 'ZAR',
    ]);
    Http::preventStrayRequests();
});

it('shows the pay button, amount, payer name, and masked email for a pending checkout', function () {
    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'email' => 'member@example.com',
        'customer_name' => 'Jane Smith',
        'amount_cents' => 95000,
        'description' => 'PPRC membership renewal 2027',
    ]);

    $response = $this->get('/pay/'.$checkout->public_token);

    $response->assertOk()
        ->assertSee('Pay R950.00 by card')
        ->assertSee('PPRC membership renewal 2027')
        ->assertSee('Jane Smith')
        ->assertSee('me•••@example.com')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('404s on an unknown token', function () {
    // Use a 40-char value so the route regex matches; the controller
    // should then 404 on the missing DB row.
    $this->get('/pay/'.str_repeat('a', 40))->assertStatus(404);
});

it('calls Paystack with the split payload and the payer name in custom_fields, and redirects on POST', function () {
    $partner = PartnerSite::factory()->create();
    $payout = OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'subaccount_code' => $payout->paystack_subaccount_code,
        'amount_cents' => 95000,
        'customer_name' => 'Jane Smith',
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/go',
                'access_code' => 'acc_123',
                'reference' => 'ssp_new_reference',
            ],
        ]),
    ]);

    $response = $this->post('/pay/'.$checkout->public_token);

    $response->assertRedirect('https://checkout.paystack.com/go');

    expect($checkout->fresh()->paystack_reference)->toBe('ssp_new_reference');

    Http::assertSent(function (Request $request) use ($payout) {
        $body = json_decode($request->body(), true);
        $customFields = $body['metadata']['custom_fields'] ?? [];

        return $request->url() === 'https://api.paystack.co/transaction/initialize'
            && $body['subaccount'] === $payout->paystack_subaccount_code
            && $body['transaction_charge'] === 0
            && $body['bearer'] === 'subaccount'
            && $body['amount'] === 95000
            && ($body['metadata']['purpose'] ?? null) === 'partner_checkout'
            && count($customFields) === 1
            && $customFields[0]['variable_name'] === 'payer_name'
            && $customFields[0]['value'] === 'Jane Smith';
    });
});

it('falls back to a status message when Paystack initialise fails', function () {
    $partner = PartnerSite::factory()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'subaccount_code' => 'ACCT_club',
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => false,
            'message' => 'Paystack is down',
        ], 500),
    ]);

    $response = $this->post('/pay/'.$checkout->public_token);

    $response->assertRedirect(route('pay.show', ['token' => $checkout->public_token]));
    $response->assertSessionHas('status');

    expect($checkout->fresh()->paystack_reference)->toBeNull();
});

it('shows the paid receipt with a Back-to-partner link', function () {
    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->paid()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'return_url' => 'https://pretoriaprc.co.za/payments/card/return',
        'partner_reference' => 'PPRC-20261215-0042',
    ]);

    $response = $this->get('/pay/'.$checkout->public_token);

    $response->assertOk()
        ->assertSee('Payment received')
        ->assertSee('Back to '.$partner->organisation->name)
        ->assertSee('https://pretoriaprc.co.za/payments/card/return?reference=PPRC-20261215-0042', escape: false);
});

it('shows the expired state for an expired checkout', function () {
    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'status' => PartnerCheckoutStatus::Expired,
    ]);

    $response = $this->get('/pay/'.$checkout->public_token);

    $response->assertOk()->assertSee('This payment link has expired');
});
