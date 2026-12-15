<?php

use App\Enums\PartnerCheckoutStatus;
use App\Jobs\NotifyPartnerOfCheckout;
use App\Models\PartnerCheckout;
use App\Models\PartnerSite;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    config([
        'services.paystack.secret_key' => 'sk_test_dummy',
        'services.paystack.base_url' => 'https://api.paystack.co',
    ]);
    Http::preventStrayRequests();
});

it('redirects a partner_checkout callback to the pay page after settlement', function () {
    Queue::fake();

    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'amount_cents' => 95000,
        'paystack_reference' => 'ssp_callback_ref',
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/verify/ssp_callback_ref' => Http::response([
            'status' => true,
            'data' => [
                'status' => 'success',
                'reference' => 'ssp_callback_ref',
                'amount' => 95000,
                'currency' => 'ZAR',
                'channel' => 'card',
                'paid_at' => '2026-12-15T06:58:12+02:00',
                'metadata' => [
                    'purpose' => 'partner_checkout',
                    'partner_checkout_id' => $checkout->id,
                ],
            ],
        ]),
    ]);

    $response = $this->get('/paystack/callback?reference=ssp_callback_ref');

    $response->assertRedirect(route('pay.show', ['token' => $checkout->public_token]));

    expect($checkout->fresh()->status)->toBe(PartnerCheckoutStatus::Paid);
    Queue::assertPushed(NotifyPartnerOfCheckout::class);
});
