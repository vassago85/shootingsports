<?php

namespace App\Services\Partners;

use App\Enums\PartnerCheckoutStatus;
use App\Http\Controllers\PaystackController;
use App\Jobs\NotifyPartnerOfCheckout;
use App\Models\PartnerCheckout;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Marks a partner checkout paid from a verified Paystack payload.
 *
 * One code path for the three places that can trigger it:
 *   - the `partner_checkout` branch of {@see PaystackController::onChargeSuccess()}
 *   - the same branch on {@see PaystackController::callback()}
 *   - the `partners:expire-checkouts` safety net command
 *
 * Idempotent by design: the checkout is locked for update inside a
 * DB transaction, so a browser callback that lands at the same moment
 * as the webhook does not double-fire the NotifyPartnerOfCheckout job.
 */
final class RecordPartnerCheckoutPayment
{
    /**
     * @param  array<string, mixed>  $verified  the `data` object from a Paystack verify response
     */
    public function apply(array $verified): ?PartnerCheckout
    {
        $checkout = $this->locate($verified);

        if (! $checkout instanceof PartnerCheckout) {
            Log::warning('partner_checkout: no row for verified transaction', [
                'metadata_id' => data_get($verified, 'metadata.partner_checkout_id'),
                'reference' => data_get($verified, 'reference'),
            ]);

            return null;
        }

        return DB::transaction(function () use ($checkout, $verified): PartnerCheckout {
            /** @var PartnerCheckout $locked */
            $locked = PartnerCheckout::query()
                ->whereKey($checkout->id)
                ->lockForUpdate()
                ->first();

            if ($locked->status === PartnerCheckoutStatus::Paid) {
                return $locked;
            }

            // Guard against an amount or currency drift between what
            // we told Paystack to charge and what Paystack reports.
            // Anything other than an exact match is a flag, not a
            // silent "credit it anyway".
            $chargedCents = (int) ($verified['amount'] ?? 0);
            $chargedCurrency = (string) ($verified['currency'] ?? '');

            if ($chargedCents !== $locked->amount_cents || ($chargedCurrency !== '' && $chargedCurrency !== $locked->currency)) {
                Log::warning('partner_checkout: amount or currency mismatch', [
                    'checkout_id' => $locked->id,
                    'expected_cents' => $locked->amount_cents,
                    'paid_cents' => $chargedCents,
                    'expected_currency' => $locked->currency,
                    'paid_currency' => $chargedCurrency,
                ]);

                $locked->forceFill([
                    'status' => PartnerCheckoutStatus::Failed,
                    'paystack_payload' => $verified,
                    'last_notify_error' => 'amount_or_currency_mismatch',
                ])->save();

                NotifyPartnerOfCheckout::dispatch(
                    $locked->id,
                    NotifyPartnerOfCheckout::EventFailed,
                    'amount_or_currency_mismatch',
                );

                return $locked;
            }

            $paidAt = $this->parsePaidAt(data_get($verified, 'paid_at'));

            $locked->forceFill([
                'status' => PartnerCheckoutStatus::Paid,
                'paid_at' => $paidAt,
                'paystack_payload' => $verified,
                'paystack_reference' => (string) data_get($verified, 'reference', $locked->paystack_reference) ?: $locked->paystack_reference,
            ])->save();

            NotifyPartnerOfCheckout::dispatch($locked->id);

            return $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $verified
     */
    private function locate(array $verified): ?PartnerCheckout
    {
        $metadataId = (int) data_get($verified, 'metadata.partner_checkout_id', 0);

        if ($metadataId > 0) {
            $byId = PartnerCheckout::query()->find($metadataId);
            if ($byId instanceof PartnerCheckout) {
                return $byId;
            }
        }

        $reference = (string) data_get($verified, 'reference', '');

        if ($reference === '') {
            return null;
        }

        return PartnerCheckout::query()
            ->where('paystack_reference', $reference)
            ->first();
    }

    private function parsePaidAt(mixed $raw): Carbon
    {
        if (is_string($raw) && $raw !== '') {
            try {
                return CarbonImmutable::parse($raw)->toMutable();
            } catch (\Throwable) {
                // fall through
            }
        }

        return now();
    }
}
