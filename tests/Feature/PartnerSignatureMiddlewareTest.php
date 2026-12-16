<?php

use App\Models\OrganisationPayoutAccount;
use App\Models\PartnerSite;
use App\Services\Partners\PartnerSignature;

/**
 * Signature middleware is the single gate on /api/partner/v1. Every
 * failure mode here is a 401 so a partner integrator sees the same
 * class of error regardless of which check actually failed; the
 * `error` body tells them which one to look at.
 */
function signedPartnerHeaders(PartnerSite $partner, string $body, ?int $timestamp = null, ?string $signingSecret = null): array
{
    $timestamp ??= time();
    $secret = $signingSecret ?? (string) $partner->signing_secret;

    return [
        'X-Partner-Key' => $partner->key_id,
        'X-Partner-Timestamp' => (string) $timestamp,
        'X-Partner-Signature' => PartnerSignature::compute($timestamp, $body, $secret),
    ];
}

it('lets a correctly signed request through', function () {
    $partner = PartnerSite::factory()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);

    $payload = [
        'reference' => 'PPRC-20261215-0001',
        'purpose' => 'membership',
        'amount_cents' => 95000,
        'currency' => 'ZAR',
        'email' => 'member@example.com',
        'customer_name' => 'Jane Smith',
        'description' => 'PPRC membership renewal 2027',
        'return_url' => 'https://pretoriaprc.co.za/payments/card/return',
    ];
    $body = json_encode($payload);

    $this->withHeaders(signedPartnerHeaders($partner, $body))
        ->postJson('/api/partner/v1/checkouts', $payload)
        ->assertCreated();
});

it('rejects a request with a bad signature', function () {
    $partner = PartnerSite::factory()->create();

    $headers = signedPartnerHeaders($partner, '{}', signingSecret: 'wrong-secret-bytes');

    $this->withHeaders($headers)
        ->postJson('/api/partner/v1/checkouts', [])
        ->assertStatus(401)
        ->assertJson(['error' => 'bad_signature']);
});

it('rejects a request with a stale timestamp', function () {
    $partner = PartnerSite::factory()->create();
    $stale = time() - (PartnerSignature::SkewWindowSeconds + 60);

    $headers = signedPartnerHeaders($partner, '{}', timestamp: $stale);

    $this->withHeaders($headers)
        ->postJson('/api/partner/v1/checkouts', [])
        ->assertStatus(401)
        ->assertJson(['error' => 'stale_timestamp']);
});

it('rejects a request with an unknown key', function () {
    $this->withHeaders([
        'X-Partner-Key' => 'psk_doesnotexist',
        'X-Partner-Timestamp' => (string) time(),
        'X-Partner-Signature' => hash_hmac('sha256', time().'.{}', 'anything'),
    ])
        ->postJson('/api/partner/v1/checkouts', [])
        ->assertStatus(401)
        ->assertJson(['error' => 'unknown_or_inactive_key']);
});

it('rejects a request from an inactive partner', function () {
    $partner = PartnerSite::factory()->inactive()->create();

    $this->withHeaders(signedPartnerHeaders($partner, '{}'))
        ->postJson('/api/partner/v1/checkouts', [])
        ->assertStatus(401)
        ->assertJson(['error' => 'unknown_or_inactive_key']);
});

it('rejects a request with missing headers', function () {
    $this->postJson('/api/partner/v1/checkouts', [])
        ->assertStatus(401)
        ->assertJson(['error' => 'missing_signature_headers']);
});
