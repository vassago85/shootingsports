<?php

namespace App\Services\RevenueCat;

use App\Enums\Plan;
use App\Enums\SubscriptionSource;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Idempotent "given one RevenueCat webhook event, put the user into
 * the right subscription state" applier. Modelled on
 * SubscriptionApplier (Paystack side) so the two surfaces behave the
 * same — one per-event call, no side effects outside users + logging.
 *
 * Event types we act on (full list:
 * https://www.revenuecat.com/docs/integrations/webhooks/event-types):
 *
 *   - INITIAL_PURCHASE / NON_RENEWING_PURCHASE  -> grant Pro
 *   - RENEWAL / UNCANCELLATION / PRODUCT_CHANGE -> extend Pro
 *   - CANCELLATION                              -> mark cancelled, keep Pro until expires_at
 *   - EXPIRATION                                -> downgrade to Free
 *   - BILLING_ISSUE                             -> log + keep Pro (RC gives a grace period;
 *                                                  if the user never pays, EXPIRATION arrives)
 *   - SUBSCRIBER_ALIAS / TRANSFER / TEST        -> ignored (no entitlement change)
 *
 * Crossgrade handling: if the user was Paystack and buys on iOS, this
 * applier overwrites subscription_source + store ids but leaves the
 * paystack_* codes on the row so staff can see where the old sub lived.
 * Cancelling the old Paystack sub is a staff action — we never touch
 * Paystack from a RevenueCat webhook because the two systems don't
 * share an idempotency key.
 */
class ApplyRevenueCatEvent
{
    /**
     * @param  array<string, mixed>  $event  the `event` member of the webhook envelope
     */
    public function apply(User $user, array $event): void
    {
        $type = (string) ($event['type'] ?? '');
        $store = (string) ($event['store'] ?? '');
        $productId = (string) ($event['product_id'] ?? '');
        $originalTransactionId = (string) ($event['original_transaction_id']
            ?? $event['transaction_id']
            ?? '');
        $expiresAtMs = $event['expiration_at_ms'] ?? null;

        $source = $this->sourceFromStore($store);

        match ($type) {
            'INITIAL_PURCHASE',
            'NON_RENEWING_PURCHASE' => $this->grant(
                $user, $source, $productId, $originalTransactionId, $expiresAtMs,
            ),
            'RENEWAL',
            'UNCANCELLATION',
            'PRODUCT_CHANGE' => $this->extend(
                $user, $source, $productId, $originalTransactionId, $expiresAtMs,
            ),
            'CANCELLATION' => $this->cancel($user, $source, $expiresAtMs),
            'EXPIRATION' => $this->expire($user, $source),
            'BILLING_ISSUE' => $this->billingIssue($user, $event),
            default => Log::info('revenuecat.event.ignored', [
                'type' => $type, 'user_id' => $user->id,
            ]),
        };
    }

    private function grant(User $user, ?SubscriptionSource $source, string $productId, string $originalTransactionId, mixed $expiresAtMs): void
    {
        $user->forceFill([
            'plan' => Plan::Pro,
            'plan_billing_cycle' => 'monthly',
            'plan_expires_at' => $this->millisToCarbon($expiresAtMs) ?? now()->addMonth(),
            'plan_cancelled_at' => null,
            'subscription_source' => $source?->value,
            'store_product_id' => $productId !== '' ? $productId : $user->store_product_id,
            'store_original_transaction_id' => $originalTransactionId !== ''
                ? $originalTransactionId
                : $user->store_original_transaction_id,
        ])->save();
    }

    /**
     * Extend uses expires_at from the event payload, not "current
     * expiry + 1 cycle" like the Paystack side. RevenueCat already
     * computes the new expiration server-side from the store receipt,
     * so trusting the payload avoids clock drift and promotional
     * price windows throwing off the math.
     */
    private function extend(User $user, ?SubscriptionSource $source, string $productId, string $originalTransactionId, mixed $expiresAtMs): void
    {
        $newExpiry = $this->millisToCarbon($expiresAtMs);

        $user->forceFill([
            'plan' => Plan::Pro,
            'plan_billing_cycle' => 'monthly',
            'plan_expires_at' => $newExpiry ?? $user->plan_expires_at ?? now()->addMonth(),
            'plan_cancelled_at' => null,
            'subscription_source' => $source?->value ?? $user->subscription_source,
            'store_product_id' => $productId !== '' ? $productId : $user->store_product_id,
            'store_original_transaction_id' => $originalTransactionId !== ''
                ? $originalTransactionId
                : $user->store_original_transaction_id,
        ])->save();
    }

    private function cancel(User $user, ?SubscriptionSource $source, mixed $expiresAtMs): void
    {
        $user->forceFill([
            'plan_cancelled_at' => now(),
            // Keep Pro alive until expires_at; RC's EXPIRATION event
            // is the one that drops it. Trust the payload's expiry
            // so the "Pro until X" chip is accurate.
            'plan_expires_at' => $this->millisToCarbon($expiresAtMs) ?? $user->plan_expires_at,
            'subscription_source' => $source?->value ?? $user->subscription_source,
        ])->save();
    }

    private function expire(User $user, ?SubscriptionSource $source): void
    {
        // Only clear the state if this expiration came from the same
        // source that currently owns the entitlement. A Paystack-sub
        // user whose old iOS sub expires must not be downgraded.
        if (
            $source !== null
            && $user->subscription_source !== null
            && $user->subscription_source !== $source->value
        ) {
            Log::info('revenuecat.expiration.different-source', [
                'user_id' => $user->id,
                'event_source' => $source->value,
                'current_source' => $user->subscription_source,
            ]);

            return;
        }

        $user->forceFill([
            'plan' => Plan::Free,
            'plan_expires_at' => null,
            'plan_cancelled_at' => null,
            'plan_billing_cycle' => null,
            'subscription_source' => null,
        ])->save();
    }

    /**
     * RevenueCat's BILLING_ISSUE comes during the store's grace
     * period. We don't drop Pro — if the user never pays, EXPIRATION
     * arrives and expire() runs. We log so staff can see who's
     * hitting card-decline issues.
     *
     * @param  array<string, mixed>  $event
     */
    private function billingIssue(User $user, array $event): void
    {
        Log::warning('revenuecat.billing-issue', [
            'user_id' => $user->id,
            'store' => $event['store'] ?? null,
            'product_id' => $event['product_id'] ?? null,
            'expires_at' => $event['expiration_at_ms'] ?? null,
        ]);
    }

    private function sourceFromStore(string $store): ?SubscriptionSource
    {
        return match (strtoupper($store)) {
            'APP_STORE', 'MAC_APP_STORE' => SubscriptionSource::Ios,
            'PLAY_STORE' => SubscriptionSource::Android,
            default => null,
        };
    }

    /**
     * RevenueCat timestamps are UTC millis. Pin the resulting Carbon
     * to the app timezone so Laravel's datetime cast — which assumes
     * saved datetimes are already in the app timezone — round-trips
     * through the DB without a 2-hour JHB shift.
     */
    private function millisToCarbon(mixed $millis): ?Carbon
    {
        if ($millis === null || $millis === '') {
            return null;
        }

        return Carbon::createFromTimestampMs((int) $millis)
            ->setTimezone(config('app.timezone'));
    }
}
