<?php

use App\Enums\PartnerCheckoutStatus;
use App\Models\PartnerCheckout;
use App\Models\PartnerSite;
use App\Services\Partners\PartnerSignature;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

function signedGet(PartnerSite $partner, string $url): TestResponse
{
    $timestamp = time();

    return test()->withHeaders([
        'X-Partner-Key' => $partner->key_id,
        'X-Partner-Timestamp' => (string) $timestamp,
        // GET requests sign an empty body per the spec.
        'X-Partner-Signature' => PartnerSignature::compute($timestamp, '', (string) $partner->signing_secret),
    ])->getJson($url);
}

beforeEach(function () {
    config([
        'services.paystack.secret_key' => 'sk_test_dummy',
        'services.paystack.base_url' => 'https://api.paystack.co',
    ]);
    Http::preventStrayRequests();
});

it('returns the checkout for the partner that owns it', function () {
    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'partner_reference' => 'PPRC-20261215-0042',
    ]);

    $response = signedGet($partner, '/api/partner/v1/checkouts/'.$checkout->partner_reference);

    $response->assertOk()
        ->assertJson([
            'reference' => 'PPRC-20261215-0042',
            'status' => 'pending',
            'amount_cents' => 95000,
            'currency' => 'ZAR',
        ])
        ->assertJsonPath('expires_at', $checkout->created_at->copy()->addHours(24)->toIso8601String());
});

it('returns 404 when the reference belongs to another partner', function () {
    $partnerA = PartnerSite::factory()->create();
    $partnerB = PartnerSite::factory()->create();

    PartnerCheckout::factory()->create([
        'partner_site_id' => $partnerA->id,
        'partner_reference' => 'PPRC-OTHER-0001',
    ]);

    signedGet($partnerB, '/api/partner/v1/checkouts/PPRC-OTHER-0001')
        ->assertStatus(404)
        ->assertJson(['error' => 'not_found']);
});

it('verifies against Paystack and settles when a pending checkout has a reference', function () {
    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'partner_reference' => 'PPRC-20261215-0042',
        'paystack_reference' => 'ssp_pending_ref',
        'amount_cents' => 95000,
        'currency' => 'ZAR',
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/verify/ssp_pending_ref' => Http::response([
            'status' => true,
            'data' => [
                'status' => 'success',
                'reference' => 'ssp_pending_ref',
                'amount' => 95000,
                'currency' => 'ZAR',
                'channel' => 'card',
                'paid_at' => '2026-12-15T06:58:12+02:00',
                'metadata' => ['partner_checkout_id' => $checkout->id],
            ],
        ]),
    ]);

    $response = signedGet($partner, '/api/partner/v1/checkouts/'.$checkout->partner_reference);

    $response->assertOk()
        ->assertJson([
            'status' => 'paid',
            'channel' => 'card',
        ])
        ->assertJsonPath('paystack_reference', 'ssp_pending_ref');

    expect($checkout->fresh()->status)->toBe(PartnerCheckoutStatus::Paid);
});

it('does not call Paystack on show when the local status is already paid', function () {
    $partner = PartnerSite::factory()->create();
    PartnerCheckout::factory()->paid()->create([
        'partner_site_id' => $partner->id,
        'partner_reference' => 'PPRC-20261215-0042',
    ]);

    // Http::preventStrayRequests() will blow up if we call Paystack.
    signedGet($partner, '/api/partner/v1/checkouts/PPRC-20261215-0042')
        ->assertOk()
        ->assertJson(['status' => 'paid']);
});
