<?php

use App\Enums\PartnerCheckoutStatus;
use App\Jobs\NotifyPartnerOfCheckout;
use App\Models\PartnerCheckout;
use App\Models\PartnerSite;
use App\Services\Partners\PartnerSignature;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
});

it('signs the outbound notification with the partner webhook secret and stamps notified_at on 2xx', function () {
    $partner = PartnerSite::factory()->create([
        'webhook_url' => 'https://pretoriaprc.co.za/webhooks/shootingsports',
    ]);
    $checkout = PartnerCheckout::factory()->paid()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'partner_reference' => 'PPRC-20261215-0042',
        'amount_cents' => 95000,
        'paystack_reference' => 'ssp_delivered',
    ]);

    Http::fake([
        'https://pretoriaprc.co.za/webhooks/shootingsports' => Http::response('', 200),
    ]);

    (new NotifyPartnerOfCheckout($checkout->id))->handle();

    $fresh = $checkout->fresh();
    expect($fresh->notified_at)->not->toBeNull()
        ->and($fresh->notify_attempts)->toBe(1)
        ->and($fresh->last_notify_error)->toBeNull();

    Http::assertSent(function (Request $request) use ($partner) {
        $timestamp = (int) $request->header('X-Partner-Timestamp')[0];
        $signature = $request->header('X-Partner-Signature')[0];
        $key = $request->header('X-Partner-Key')[0];

        return $request->url() === 'https://pretoriaprc.co.za/webhooks/shootingsports'
            && $key === $partner->key_id
            && PartnerSignature::verify(
                $signature,
                $timestamp,
                $request->body(),
                (string) $partner->webhook_secret,
            )
            && str_contains($request->body(), '"event":"partner_checkout.paid"')
            && str_contains($request->body(), '"reference":"PPRC-20261215-0042"');
    });
});

it('records the error and does not stamp notified_at on a 5xx response', function () {
    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->paid()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
    ]);

    Http::fake([
        $partner->webhook_url => Http::response('oh no', 502),
    ]);

    $job = (new NotifyPartnerOfCheckout($checkout->id))->withFakeQueueInteractions();
    $job->handle();

    $fresh = $checkout->fresh();
    expect($fresh->notified_at)->toBeNull()
        ->and($fresh->notify_attempts)->toBe(1)
        ->and($fresh->last_notify_error)->toContain('502');

    $job->assertReleased();
});

it('is a no-op when the checkout is already notified', function () {
    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->paid()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'notified_at' => now(),
    ]);

    // Would blow up via Http::preventStrayRequests if the job tried
    // to POST. The short-circuit on notified_at keeps us silent.
    (new NotifyPartnerOfCheckout($checkout->id))->handle();

    Http::assertNothingSent();
});

it('sends a .failed body with the reason and no paystack_reference or paid_at', function () {
    $partner = PartnerSite::factory()->create([
        'webhook_url' => 'https://pretoriaprc.co.za/webhooks/shootingsports',
    ]);
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'partner_reference' => 'PPRC-20261215-0042',
        'amount_cents' => 95000,
        'status' => PartnerCheckoutStatus::Failed,
        'paystack_reference' => 'ssp_mismatch',
    ]);

    Http::fake(['https://pretoriaprc.co.za/webhooks/shootingsports' => Http::response('', 200)]);

    (new NotifyPartnerOfCheckout(
        $checkout->id,
        NotifyPartnerOfCheckout::EventFailed,
        'amount_or_currency_mismatch',
    ))->handle();

    Http::assertSent(function (Request $request) {
        $body = json_decode($request->body(), true);

        return $body['event'] === 'partner_checkout.failed'
            && $body['reference'] === 'PPRC-20261215-0042'
            && $body['reason'] === 'amount_or_currency_mismatch'
            && $body['amount_cents'] === 95000
            && ! array_key_exists('paystack_reference', $body)
            && ! array_key_exists('paid_at', $body);
    });
});

it('sends an .expired body with no paystack_reference, no paid_at, no reason', function () {
    $partner = PartnerSite::factory()->create([
        'webhook_url' => 'https://pretoriaprc.co.za/webhooks/shootingsports',
    ]);
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'partner_reference' => 'PPRC-20261215-0099',
        'amount_cents' => 50000,
        'status' => PartnerCheckoutStatus::Expired,
    ]);

    Http::fake(['https://pretoriaprc.co.za/webhooks/shootingsports' => Http::response('', 200)]);

    (new NotifyPartnerOfCheckout(
        $checkout->id,
        NotifyPartnerOfCheckout::EventExpired,
    ))->handle();

    Http::assertSent(function (Request $request) {
        $body = json_decode($request->body(), true);

        return $body['event'] === 'partner_checkout.expired'
            && $body['reference'] === 'PPRC-20261215-0099'
            && $body['amount_cents'] === 50000
            && ! array_key_exists('reason', $body)
            && ! array_key_exists('paystack_reference', $body)
            && ! array_key_exists('paid_at', $body);
    });
});
