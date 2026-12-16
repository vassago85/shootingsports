<?php

namespace App\Jobs;

use App\Console\Commands\ExpirePartnerCheckouts;
use App\Models\PartnerCheckout;
use App\Services\Partners\PartnerSignature;
use App\Services\Partners\RecordPartnerCheckoutPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * POSTs a signed `partner_checkout.{paid|failed|expired}` notification
 * to the partner's configured `webhook_url`. The partner (PPRC today)
 * verifies the signature with its webhook_secret and then runs its own
 * settler.
 *
 * Retry schedule matches the spec: 1, 5, 15, 60, 240 minutes, then
 * hourly, capped at 24 hours. Set via a tries cap of (5 + 20) and a
 * progressively longer release() call so the worker keeps the job
 * off the queue while it is "sleeping".
 *
 * Dispatched by:
 *   - {@see RecordPartnerCheckoutPayment} on a successful settlement
 *     ({@see self::EventPaid}) and on an amount/currency mismatch
 *     ({@see self::EventFailed}).
 *   - {@see ExpirePartnerCheckouts} when the
 *     safety net flips a stale row to `expired`
 *     ({@see self::EventExpired}).
 *
 * Safe to redispatch — the partner webhook is expected to be
 * idempotent on the (reference, paystack_reference) pair.
 */
class NotifyPartnerOfCheckout implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const string EventPaid = 'partner_checkout.paid';

    public const string EventFailed = 'partner_checkout.failed';

    public const string EventExpired = 'partner_checkout.expired';

    /**
     * Backoff in seconds for attempts 1..5. Attempt 6+ falls back to
     * one hour so the total wall-clock cap is ~24 hours (5 early
     * attempts plus up to 19 hourly attempts ≈ 24h).
     *
     * @var list<int>
     */
    private const array BackoffSeconds = [60, 300, 900, 3600, 14400];

    private const int HourlySeconds = 3600;

    public int $tries = 25;

    public function __construct(
        public readonly int $partnerCheckoutId,
        public readonly string $event = self::EventPaid,
        public readonly ?string $reason = null,
    ) {}

    public function handle(): void
    {
        /** @var PartnerCheckout|null $checkout */
        $checkout = PartnerCheckout::query()
            ->with('partnerSite')
            ->find($this->partnerCheckoutId);

        if ($checkout === null || $checkout->partnerSite === null) {
            return;
        }

        if ($checkout->notified_at !== null) {
            // Already delivered — a retry raced with the success
            // persistence; treat it as a no-op.
            return;
        }

        $body = json_encode($this->buildBody($checkout), JSON_THROW_ON_ERROR);

        $timestamp = time();
        $signature = PartnerSignature::compute($timestamp, $body, (string) $checkout->partnerSite->webhook_secret);

        try {
            // Headers mirror the inbound convention enforced by
            // {@see \App\Http\Middleware\VerifyPartnerSignature}: the
            // same `X-Partner-*` trio both directions, so partners
            // only need to implement one signature scheme and one set
            // of header names. The `X-Partner-Key` is informational
            // on the inbound side the partner can verify we are who
            // we say we are before even running HMAC.
            $response = Http::timeout(15)
                ->connectTimeout(5)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Partner-Key' => (string) $checkout->partnerSite->key_id,
                    'X-Partner-Timestamp' => (string) $timestamp,
                    'X-Partner-Signature' => $signature,
                ])
                ->withBody($body, 'application/json')
                ->post($checkout->partnerSite->webhook_url);
        } catch (\Throwable $e) {
            $this->recordFailure($checkout, $e->getMessage());
            $this->releaseWithBackoff();

            return;
        }

        if ($response->successful()) {
            $checkout->forceFill([
                'notified_at' => now(),
                'notify_attempts' => $checkout->notify_attempts + 1,
                'last_notify_error' => null,
            ])->save();

            return;
        }

        $this->recordFailure($checkout, sprintf('HTTP %d: %s', $response->status(), Str::limit($response->body(), 200)));
        $this->releaseWithBackoff();
    }

    /**
     * Laravel's queue worker calls this when the job throws without
     * calling release() ourselves. Keeps the schedule consistent with
     * the deliberate release() path below.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return self::BackoffSeconds;
    }

    /**
     * Build the webhook body for the specific event. Shared fields are
     * always present; `paystack_reference` and `paid_at` are only set
     * for `.paid` because they are meaningless on `.failed` /
     * `.expired`. `reason` is added only when the caller supplied one.
     *
     * @return array<string, mixed>
     */
    private function buildBody(PartnerCheckout $checkout): array
    {
        $body = [
            'event' => $this->event,
            'reference' => $checkout->partner_reference,
            'purpose' => $checkout->purpose?->value,
            'amount_cents' => $checkout->amount_cents,
            'currency' => $checkout->currency,
        ];

        if ($this->event === self::EventPaid) {
            $body['paystack_reference'] = $checkout->paystack_reference;
            $body['paid_at'] = $checkout->paid_at?->toIso8601String();
        }

        if ($this->reason !== null && $this->reason !== '') {
            $body['reason'] = $this->reason;
        }

        return $body;
    }

    private function recordFailure(PartnerCheckout $checkout, string $error): void
    {
        $checkout->forceFill([
            'notify_attempts' => $checkout->notify_attempts + 1,
            'last_notify_error' => Str::limit($error, 500),
        ])->save();

        Log::warning('partner_checkout: notify failed', [
            'checkout_id' => $checkout->id,
            'attempt' => $checkout->notify_attempts,
            'error' => $error,
        ]);
    }

    private function releaseWithBackoff(): void
    {
        $attempt = max(1, $this->attempts());
        $seconds = self::BackoffSeconds[$attempt - 1] ?? self::HourlySeconds;

        $this->release($seconds);
    }
}
