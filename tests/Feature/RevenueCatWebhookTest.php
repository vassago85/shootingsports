<?php

use App\Enums\Plan;
use App\Enums\SubscriptionSource;
use App\Models\RevenueCatWebhookEvent;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/*
 * Mobile in-app purchase webhook. Covers:
 *
 *   - Feature flag off (503)
 *   - Auth: missing header, wrong header, correct header
 *   - Idempotency: same event.id twice = one DB row, one applier call
 *   - Each event type we act on
 *   - Crossgrade: Paystack web sub + iOS IAP = iOS wins
 *   - Expiration from a different source does not downgrade
 */

beforeEach(function (): void {
    config()->set('services.revenuecat.enabled', true);
    config()->set('services.revenuecat.webhook_secret', 'rc-sekrit');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function rcPayload(array $overrides = []): array
{
    $event = array_merge([
        'id' => 'evt_'.bin2hex(random_bytes(6)),
        'type' => 'INITIAL_PURCHASE',
        'app_user_id' => '1',
        'aliases' => [],
        'store' => 'APP_STORE',
        'product_id' => 'shootingsports_pro_monthly_45',
        'original_transaction_id' => 'txn_abc',
        'environment' => 'PRODUCTION',
        'event_timestamp_ms' => now()->getTimestampMs(),
        'expiration_at_ms' => now()->addMonth()->getTimestampMs(),
    ], $overrides);

    return ['event' => $event];
}

function postRevenueCat(array $payload, string $auth = 'rc-sekrit'): TestResponse
{
    return test()->postJson('/webhooks/revenuecat', $payload, [
        'Authorization' => $auth,
    ]);
}

it('503s when RevenueCat is disabled', function () {
    config()->set('services.revenuecat.enabled', false);

    postRevenueCat(rcPayload())->assertStatus(503);
});

it('401s a request with the wrong Authorization header', function () {
    postRevenueCat(rcPayload(['app_user_id' => '1']), 'not-the-secret')
        ->assertStatus(401);

    expect(RevenueCatWebhookEvent::query()->count())->toBe(0);
});

it('401s a request with no Authorization header', function () {
    test()->postJson('/webhooks/revenuecat', rcPayload())
        ->assertStatus(401);
});

it('grants Pro on INITIAL_PURCHASE from the App Store', function () {
    $user = User::factory()->create();

    postRevenueCat(rcPayload(['app_user_id' => (string) $user->id]))
        ->assertOk()
        ->assertJson(['applied' => 'INITIAL_PURCHASE']);

    $user->refresh();
    expect($user->plan)->toBe(Plan::Pro)
        ->and($user->subscription_source)->toBe(SubscriptionSource::Ios->value)
        ->and($user->store_product_id)->toBe('shootingsports_pro_monthly_45')
        ->and($user->store_original_transaction_id)->toBe('txn_abc')
        ->and($user->plan_expires_at)->not->toBeNull();
});

it('grants Pro on INITIAL_PURCHASE from Google Play with the android source', function () {
    $user = User::factory()->create();

    postRevenueCat(rcPayload([
        'app_user_id' => (string) $user->id,
        'store' => 'PLAY_STORE',
        'product_id' => 'pro_monthly_45',
    ]))->assertOk();

    expect($user->fresh()->subscription_source)->toBe(SubscriptionSource::Android->value);
});

it('is idempotent: a replay of the same event.id does not double-apply', function () {
    $user = User::factory()->create();
    $payload = rcPayload(['app_user_id' => (string) $user->id]);

    postRevenueCat($payload)->assertOk()->assertJson(['dedup' => false]);
    postRevenueCat($payload)->assertOk()->assertJson(['dedup' => true]);

    expect(RevenueCatWebhookEvent::query()->count())->toBe(1);
});

it('extends expiry on RENEWAL using the payload expiration', function () {
    $user = User::factory()->pro()->create([
        'plan_expires_at' => now()->addDays(2),
        'subscription_source' => SubscriptionSource::Ios->value,
    ]);

    $newExpiry = now()->addMonth()->startOfSecond();

    postRevenueCat(rcPayload([
        'app_user_id' => (string) $user->id,
        'type' => 'RENEWAL',
        'expiration_at_ms' => $newExpiry->getTimestampMs(),
    ]))->assertOk();

    $user->refresh();
    expect($user->plan_expires_at->getTimestamp())->toBe($newExpiry->getTimestamp());
});

it('marks cancelled but keeps Pro live on CANCELLATION', function () {
    $user = User::factory()->pro()->create([
        'plan_expires_at' => now()->addMonth(),
        'subscription_source' => SubscriptionSource::Ios->value,
    ]);

    postRevenueCat(rcPayload([
        'app_user_id' => (string) $user->id,
        'type' => 'CANCELLATION',
    ]))->assertOk();

    $user->refresh();
    expect($user->plan)->toBe(Plan::Pro)
        ->and($user->plan_cancelled_at)->not->toBeNull()
        ->and($user->plan_expires_at->isFuture())->toBeTrue();
});

it('downgrades to Free on EXPIRATION for the same source', function () {
    $user = User::factory()->pro()->create([
        'plan_expires_at' => now()->subDay(),
        'subscription_source' => SubscriptionSource::Ios->value,
    ]);

    postRevenueCat(rcPayload([
        'app_user_id' => (string) $user->id,
        'type' => 'EXPIRATION',
    ]))->assertOk();

    $user->refresh();
    expect($user->plan)->toBe(Plan::Free)
        ->and($user->plan_expires_at)->toBeNull()
        ->and($user->subscription_source)->toBeNull();
});

it('ignores EXPIRATION when a different source now owns the entitlement', function () {
    // User used to pay via iOS, cancelled, then started a Paystack
    // web sub. A late Apple EXPIRATION webhook must not downgrade
    // them.
    $user = User::factory()->pro()->create([
        'plan_expires_at' => now()->addMonth(),
        'subscription_source' => SubscriptionSource::Paystack->value,
    ]);

    postRevenueCat(rcPayload([
        'app_user_id' => (string) $user->id,
        'type' => 'EXPIRATION',
        'store' => 'APP_STORE',
    ]))->assertOk();

    $user->refresh();
    expect($user->plan)->toBe(Plan::Pro)
        ->and($user->subscription_source)->toBe(SubscriptionSource::Paystack->value);
});

it('crossgrades: Paystack user buys on iOS and iOS becomes the new source', function () {
    $user = User::factory()->pro()->create([
        'plan_expires_at' => now()->addDays(10),
        'subscription_source' => SubscriptionSource::Paystack->value,
        'paystack_subscription_code' => 'SUB_123',
    ]);

    postRevenueCat(rcPayload([
        'app_user_id' => (string) $user->id,
        'type' => 'INITIAL_PURCHASE',
        'expiration_at_ms' => now()->addMonth()->getTimestampMs(),
    ]))->assertOk();

    $user->refresh();
    expect($user->subscription_source)->toBe(SubscriptionSource::Ios->value)
        ->and($user->store_original_transaction_id)->toBe('txn_abc')
        // We keep the Paystack code on the row so staff can cancel
        // the stale web sub manually. The applier never touches
        // Paystack from a webhook.
        ->and($user->paystack_subscription_code)->toBe('SUB_123');
});

it('logs BILLING_ISSUE without changing the plan', function () {
    $user = User::factory()->pro()->create([
        'plan_expires_at' => now()->addMonth(),
        'subscription_source' => SubscriptionSource::Ios->value,
    ]);

    postRevenueCat(rcPayload([
        'app_user_id' => (string) $user->id,
        'type' => 'BILLING_ISSUE',
    ]))->assertOk();

    expect($user->fresh()->plan)->toBe(Plan::Pro);
});

it('accepts a webhook where the user matches via aliases, not app_user_id', function () {
    // RevenueCat sends the old anonymous id in app_user_id and the
    // real id in aliases after the first logIn() call.
    $user = User::factory()->create();

    postRevenueCat(rcPayload([
        'app_user_id' => '$RCAnonymousID:abc',
        'aliases' => ['$RCAnonymousID:abc', (string) $user->id],
    ]))->assertOk();

    expect($user->fresh()->plan)->toBe(Plan::Pro);
});

it('stores the event and 200s when the user id does not match any row', function () {
    postRevenueCat(rcPayload(['app_user_id' => '999999']))
        ->assertOk()
        ->assertJson(['user' => 'missing']);

    expect(RevenueCatWebhookEvent::query()->count())->toBe(1);
});

it('422s a payload without an event.id or event.type', function () {
    postRevenueCat(['event' => ['app_user_id' => '1']])
        ->assertStatus(422);
});
