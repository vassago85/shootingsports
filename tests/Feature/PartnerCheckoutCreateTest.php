<?php

use App\Enums\PartnerCheckoutStatus;
use App\Models\Organisation;
use App\Models\OrganisationPayoutAccount;
use App\Models\PartnerCheckout;
use App\Models\PartnerSite;
use App\Services\Partners\PartnerSignature;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

function createCheckoutPayload(array $overrides = []): array
{
    return array_replace([
        'reference' => 'PPRC-20261215-0042',
        'purpose' => 'membership',
        'amount_cents' => 95000,
        'currency' => 'ZAR',
        'email' => 'member@example.com',
        'customer_name' => 'Jane Smith',
        'description' => 'PPRC membership renewal 2027',
        'return_url' => 'https://pretoriaprc.co.za/payments/card/return',
    ], $overrides);
}

function signedPost(PartnerSite $partner, array $payload): TestResponse
{
    $body = json_encode($payload);
    $timestamp = time();

    return test()->withHeaders([
        'X-Partner-Key' => $partner->key_id,
        'X-Partner-Timestamp' => (string) $timestamp,
        'X-Partner-Signature' => PartnerSignature::compute($timestamp, $body, (string) $partner->signing_secret),
    ])->postJson('/api/partner/v1/checkouts', $payload);
}

beforeEach(function () {
    // Prevent any accidental live calls — the spec says Paystack is
    // NOT called by the create endpoint, only by the pay-page POST.
    Http::preventStrayRequests();
});

it('creates a checkout and returns a pay_url without touching Paystack', function () {
    $partner = PartnerSite::factory()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);

    $response = signedPost($partner, createCheckoutPayload());

    $response->assertCreated()
        ->assertJsonStructure(['reference', 'status', 'pay_url', 'expires_at'])
        ->assertJsonPath('status', 'pending');

    $payUrl = $response->json('pay_url');
    expect($payUrl)->toBeString()
        ->and($payUrl)->toContain('/pay/');

    $checkout = PartnerCheckout::query()->firstOrFail();

    expect($checkout->status)->toBe(PartnerCheckoutStatus::Pending)
        ->and($checkout->partner_site_id)->toBe($partner->id)
        ->and($checkout->partner_reference)->toBe('PPRC-20261215-0042')
        ->and($checkout->customer_name)->toBe('Jane Smith')
        ->and($checkout->paystack_reference)->toBeNull()
        ->and(strlen($checkout->public_token))->toBe(40);

    // expires_at is the created_at + 24h deadline, in ISO-8601, so
    // partners can stop polling once that moment passes.
    $expiresAt = $response->json('expires_at');
    expect($expiresAt)->toBeString()
        ->and($expiresAt)->toBe($checkout->created_at->copy()->addHours(24)->toIso8601String());

    Http::assertNothingSent();
});

it('rejects a create missing the customer_name', function () {
    $partner = PartnerSite::factory()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);

    $payload = createCheckoutPayload();
    unset($payload['customer_name']);

    signedPost($partner, $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['customer_name']);
});

it('returns payee_not_ready when the payout account is not active', function () {
    $partner = PartnerSite::factory()->create();
    // No active payout account on the partner's organisation.

    signedPost($partner, createCheckoutPayload())
        ->assertStatus(422)
        ->assertJson(['error' => 'payee_not_ready']);

    expect(PartnerCheckout::count())->toBe(0);
});

it('rejects a return_url that is not on the allowed host', function () {
    $partner = PartnerSite::factory()->create(['allowed_return_host' => 'pretoriaprc.co.za']);
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);

    signedPost($partner, createCheckoutPayload([
        'return_url' => 'https://evil.example.com/steal',
    ]))
        ->assertStatus(422)
        ->assertJson(['error' => 'return_url_host_not_allowed']);
});

it('refuses a payee_organisation_slug that is not the partner or a child of it', function () {
    $partner = PartnerSite::factory()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);
    $stranger = Organisation::factory()->create(['slug' => 'another-club']);

    signedPost($partner, createCheckoutPayload(['payee_organisation_slug' => $stranger->slug]))
        ->assertStatus(422)
        ->assertJson(['error' => 'payee_not_allowed']);
});

it('accepts a payee_organisation_slug that is a child of the partner organisation and uses its subaccount', function () {
    $partner = PartnerSite::factory()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);

    $child = Organisation::factory()->create([
        'slug' => 'pprc-handgun',
        'parent_id' => $partner->organisation_id,
    ]);
    $childPayout = OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $child->id,
    ]);

    signedPost($partner, createCheckoutPayload(['payee_organisation_slug' => 'pprc-handgun']))
        ->assertCreated();

    $checkout = PartnerCheckout::query()->firstOrFail();

    expect($checkout->payee_organisation_id)->toBe($child->id)
        ->and($checkout->subaccount_code)->toBe($childPayout->paystack_subaccount_code);
});

it('still accepts the deprecated `payee` alias for one release', function () {
    $partner = PartnerSite::factory()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);

    $child = Organisation::factory()->create([
        'slug' => 'pprc-handgun',
        'parent_id' => $partner->organisation_id,
    ]);
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $child->id,
    ]);

    signedPost($partner, createCheckoutPayload(['payee' => 'pprc-handgun']))
        ->assertCreated();

    expect(PartnerCheckout::query()->firstOrFail()->payee_organisation_id)->toBe($child->id);
});

it('returns the same pay_url for a repeat pending reference with the same amount', function () {
    $partner = PartnerSite::factory()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);

    $first = signedPost($partner, createCheckoutPayload())->json('pay_url');
    $second = signedPost($partner, createCheckoutPayload())->json('pay_url');

    expect($first)->toBe($second);
    expect(PartnerCheckout::count())->toBe(1);
});

it('returns 409 already_paid when the reference is already settled', function () {
    $partner = PartnerSite::factory()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);

    PartnerCheckout::factory()->paid()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'partner_reference' => 'PPRC-20261215-0042',
        'amount_cents' => 95000,
    ]);

    signedPost($partner, createCheckoutPayload())
        ->assertStatus(409)
        ->assertJson(['error' => 'already_paid']);
});

it('returns 409 reference_conflict when the amount differs from the pending row', function () {
    $partner = PartnerSite::factory()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $partner->organisation_id,
    ]);

    signedPost($partner, createCheckoutPayload())->assertCreated();

    signedPost($partner, createCheckoutPayload(['amount_cents' => 50000]))
        ->assertStatus(409)
        ->assertJson(['error' => 'reference_conflict']);
});
