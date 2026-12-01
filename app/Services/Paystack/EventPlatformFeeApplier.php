<?php

namespace App\Services\Paystack;

use App\Models\Event;
use Illuminate\Support\Facades\Log;

/**
 * Marks a single event as having paid its once-off platform fee.
 * Called from the Paystack `charge.success` webhook when the metadata
 * payload carries `purpose = event_platform_fee`.
 *
 * Separate from {@see ClubSubscriptionApplier} — this does not touch
 * the host organisation's recurring Club plan, and does not change any
 * user's shooter plan.
 */
class EventPlatformFeeApplier
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function applyFromCharge(array $data): ?Event
    {
        $event = $this->resolve($data);

        if (! $event instanceof Event) {
            Log::warning('Paystack event platform fee: event not found', [
                'reference' => data_get($data, 'reference'),
                'event_id' => data_get($data, 'metadata.event_id'),
            ]);

            return null;
        }

        // Charge amount from Paystack is in cents.
        $amountCents = (int) data_get($data, 'amount', 0);
        $reference = (string) data_get($data, 'reference', '') ?: $event->platform_fee_reference;

        $event->forceFill([
            'platform_fee_paid_at' => $event->platform_fee_paid_at ?? now(),
            'platform_fee_reference' => $reference ?: null,
            'platform_fee_amount_cents' => $amountCents > 0 ? $amountCents : $event->platform_fee_amount_cents,
        ])->save();

        return $event->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolve(array $data): ?Event
    {
        $eventId = (int) data_get($data, 'metadata.event_id', 0);

        if ($eventId > 0) {
            $event = Event::query()->find($eventId);

            if ($event instanceof Event) {
                return $event;
            }
        }

        $reference = (string) data_get($data, 'reference', '');

        if ($reference === '') {
            return null;
        }

        return Event::query()->where('platform_fee_reference', $reference)->first();
    }
}
