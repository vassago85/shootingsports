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

it('expires a stale pending checkout with no paystack reference and dispatches a .expired notification', function () {
    Queue::fake();

    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'paystack_reference' => null,
        'created_at' => now()->subHours(48),
        'updated_at' => now()->subHours(48),
    ]);

    $this->artisan('partners:expire-checkouts')->assertSuccessful();

    expect($checkout->fresh()->status)->toBe(PartnerCheckoutStatus::Expired);

    Queue::assertPushed(
        NotifyPartnerOfCheckout::class,
        fn (NotifyPartnerOfCheckout $job) => $job->partnerCheckoutId === $checkout->id
            && $job->event === NotifyPartnerOfCheckout::EventExpired,
    );
});

it('leaves a recent pending checkout alone', function () {
    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'created_at' => now()->subMinutes(30),
        'updated_at' => now()->subMinutes(30),
    ]);

    $this->artisan('partners:expire-checkouts')->assertSuccessful();

    expect($checkout->fresh()->status)->toBe(PartnerCheckoutStatus::Pending);
});

it('settles instead of expiring when the final Paystack verify says success', function () {
    Queue::fake();

    $partner = PartnerSite::factory()->create();
    $checkout = PartnerCheckout::factory()->create([
        'partner_site_id' => $partner->id,
        'payee_organisation_id' => $partner->organisation_id,
        'paystack_reference' => 'ssp_late_success',
        'amount_cents' => 95000,
        'created_at' => now()->subHours(48),
        'updated_at' => now()->subHours(48),
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/verify/ssp_late_success' => Http::response([
            'status' => true,
            'data' => [
                'status' => 'success',
                'reference' => 'ssp_late_success',
                'amount' => 95000,
                'currency' => 'ZAR',
                'paid_at' => '2026-12-15T06:58:12+02:00',
                'metadata' => ['partner_checkout_id' => $checkout->id],
            ],
        ]),
    ]);

    $this->artisan('partners:expire-checkouts')->assertSuccessful();

    expect($checkout->fresh()->status)->toBe(PartnerCheckoutStatus::Paid);
    Queue::assertPushed(NotifyPartnerOfCheckout::class);
});
