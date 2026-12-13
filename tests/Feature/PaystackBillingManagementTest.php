<?php

use App\Enums\Plan;
use App\Enums\SubscriptionSource;
use App\Mail\ProRenewalFailed;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    $this->withoutVite();
    config([
        'coming-soon.enabled' => false,
        'services.paystack.secret_key' => 'sk_test_dummy',
        'services.paystack.webhook_secret' => null,
        'services.paystack.base_url' => 'https://api.paystack.co',
    ]);
});

function postSignedPaystackWebhook(array $payload): TestResponse
{
    $body = json_encode($payload);

    return test()->call(
        method: 'POST',
        uri: '/paystack/webhook',
        server: ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_dummy')],
        content: $body,
    );
}

function paystackSubscriber(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'plan' => Plan::Pro,
        'plan_billing_cycle' => 'monthly',
        'plan_expires_at' => now()->addDays(2),
        'paystack_customer_code' => 'CUS_billing',
        'paystack_subscription_code' => 'SUB_billing',
        'subscription_source' => SubscriptionSource::Paystack->value,
    ], $overrides));
}

it('records Paystack as the subscription source on the first charge', function () {
    $user = User::factory()->create(['email' => 'first@example.com', 'plan' => Plan::Free]);

    postSignedPaystackWebhook([
        'id' => 'evt_source',
        'event' => 'charge.success',
        'data' => [
            'reference' => 'ref_source',
            'customer' => ['email' => 'first@example.com', 'customer_code' => 'CUS_source'],
            'plan' => ['interval' => 'monthly'],
            'plan_object' => ['subscription_code' => 'SUB_source'],
            'paid_at' => now()->toIso8601String(),
        ],
    ])->assertOk();

    expect($user->fresh()->subscription_source)->toBe(SubscriptionSource::Paystack->value);
});

it('emails the subscriber when a renewal charge fails and leaves Pro until expiry', function () {
    Mail::fake();
    $user = paystackSubscriber();
    $expiry = $user->plan_expires_at;

    postSignedPaystackWebhook([
        'id' => 'evt_failed',
        'event' => 'invoice.payment_failed',
        'data' => [
            'subscription' => ['subscription_code' => 'SUB_billing'],
            'customer' => ['email' => $user->email],
        ],
    ])->assertOk();

    Mail::assertQueued(ProRenewalFailed::class, fn (ProRenewalFailed $mail): bool => $mail->user->is($user));

    $user->refresh();
    expect($user->isPro())->toBeTrue()
        ->and(abs($user->plan_expires_at->diffInSeconds($expiry)))->toBeLessThan(2);
});

it('does not email a shooter when a club plan renewal fails', function () {
    Mail::fake();
    Organisation::factory()->create(['paystack_subscription_code' => 'SUB_club']);
    $admin = paystackSubscriber(['paystack_subscription_code' => 'SUB_personal']);

    postSignedPaystackWebhook([
        'id' => 'evt_club_failed',
        'event' => 'invoice.payment_failed',
        'data' => [
            'subscription' => ['subscription_code' => 'SUB_club'],
            'customer' => ['email' => $admin->email],
        ],
    ])->assertOk();

    Mail::assertNothingQueued();
});

it('redirects the mobile paywall billing link to the plan card', function () {
    $this->actingAs(User::factory()->create())
        ->get('/me/billing')
        ->assertRedirect('/me/settings#plan');
});

it('sends a Paystack subscriber to the hosted card update page', function () {
    Http::fake([
        'https://api.paystack.co/subscription/SUB_billing/manage/link' => Http::response([
            'status' => true,
            'data' => ['link' => 'https://paystack.com/manage/subscriptions/abc'],
        ]),
    ]);

    $this->actingAs(paystackSubscriber())
        ->post('/me/billing/card')
        ->assertRedirect('https://paystack.com/manage/subscriptions/abc');
});

it('refuses the card update for an account without a Paystack subscription', function () {
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->post('/me/billing/card')
        ->assertRedirect(route('me.settings'));

    Http::assertNothingSent();
});

it('shows Update card and Cancel Pro on the plan card for an active Paystack subscriber', function () {
    $this->actingAs(paystackSubscriber(['plan_expires_at' => now()->addMonth()]))
        ->get('/me/settings')
        ->assertOk()
        ->assertSee('Update card')
        ->assertSee('Cancel Pro');
});
