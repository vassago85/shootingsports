<?php

use App\Enums\PartnerCheckoutStatus;
use App\Jobs\NotifyPartnerOfCheckout;
use App\Models\PartnerCheckout;
use App\Models\PartnerSite;
use App\Models\PaystackEvent;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config([
        'services.paystack.secret_key' => 'sk_test_dummy',
        'services.paystack.webhook_secret' => null,
    ]);
});

function sendPartnerChargeWebhook(array $data, string $eventId = 'evt_partner_1'): TestResponse
{
    $payload = [
        'id' => $eventId,
        'event' => 'charge.success',
        'data' => $data,
    ];

    $body = json_encode($payload);
    $signature = hash_hmac('sha512', $body, 'sk_test_dummy');

    return test()->call(
        method: 'POST',
        uri: '/paystack/webhook',
        parameters: [],
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
        ],
        content: $body,
    );
}

it('marks the partner checkout paid and dispatches the notify job', function () {
    Queue::fake();

    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'amount_cents' => 95000,
        'paystack_reference' => 'ssp_pending',
    ]);

    sendPartnerChargeWebhook([
        'reference' => 'ssp_pending',
        'amount' => 95000,
        'currency' => 'ZAR',
        'channel' => 'card',
        'paid_at' => '2026-12-15T06:58:12+02:00',
        'metadata' => [
            'purpose' => 'partner_checkout',
            'partner_checkout_id' => $checkout->id,
            'partner_reference' => $checkout->partner_reference,
        ],
    ])->assertStatus(200);

    $fresh = $checkout->fresh();
    expect($fresh->status)->toBe(PartnerCheckoutStatus::Paid)
        ->and($fresh->paid_at)->not->toBeNull()
        ->and($fresh->paystack_payload)->toBeArray();

    Queue::assertPushed(
        NotifyPartnerOfCheckout::class,
        fn (NotifyPartnerOfCheckout $job) => $job->partnerCheckoutId === $checkout->id,
    );
});

it('is a no-op on a duplicate webhook for the same checkout', function () {
    Queue::fake();

    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'amount_cents' => 95000,
        'paystack_reference' => 'ssp_ref',
    ]);

    $data = [
        'reference' => 'ssp_ref',
        'amount' => 95000,
        'currency' => 'ZAR',
        'paid_at' => '2026-12-15T06:58:12+02:00',
        'metadata' => [
            'purpose' => 'partner_checkout',
            'partner_checkout_id' => $checkout->id,
        ],
    ];

    sendPartnerChargeWebhook($data, eventId: 'evt_first')->assertStatus(200);
    sendPartnerChargeWebhook($data, eventId: 'evt_second')->assertStatus(200);

    Queue::assertPushed(NotifyPartnerOfCheckout::class, 1);

    // Both events are recorded, but the second lookup also protects
    // against double-settlement via the lockForUpdate in the settler.
    expect(PaystackEvent::count())->toBe(2)
        ->and($checkout->fresh()->status)->toBe(PartnerCheckoutStatus::Paid);
});

it('flags a mismatched amount as failed and dispatches a .failed notification', function () {
    Queue::fake();

    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'amount_cents' => 95000,
        'paystack_reference' => 'ssp_mismatch',
    ]);

    sendPartnerChargeWebhook([
        'reference' => 'ssp_mismatch',
        'amount' => 50000, // Paystack charged the wrong amount
        'currency' => 'ZAR',
        'metadata' => [
            'purpose' => 'partner_checkout',
            'partner_checkout_id' => $checkout->id,
        ],
    ])->assertStatus(200);

    expect($checkout->fresh()->status)->toBe(PartnerCheckoutStatus::Failed);

    Queue::assertPushed(
        NotifyPartnerOfCheckout::class,
        fn (NotifyPartnerOfCheckout $job) => $job->partnerCheckoutId === $checkout->id
            && $job->event === NotifyPartnerOfCheckout::EventFailed
            && $job->reason === 'amount_or_currency_mismatch',
    );
});
