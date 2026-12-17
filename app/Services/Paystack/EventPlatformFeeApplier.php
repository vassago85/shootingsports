<?php

namespace App\Services\Paystack;

use App\Models\Event;
use Illuminate\Support\Facades\Log;

/**
 * Marks a single event as having paid the organiser lines on a
 * one-off Paystack charge. Called from the Paystack `charge.success`
 * webhook when the metadata payload carries `purpose = event_platform_fee`.
 *
 * A charge may include the once-off unlock, DeadCenter admin and
 * support, or both. Each line is recorded on its own columns. A
 * charge with no `lines` metadata is the older unlock-only payload
 * and still marks only the once-off.
 *
 * Separate from {@see ClubSubscriptionApplier} — this does not touch
 * the host organisation's recurring Club plan, and does not change any
 * user's shooter plan.
 *
 * A stranger who posts a forged body cannot reach this class: the
 * webhook rejects a signature that does not match the Paystack secret
 * before applyFromCharge runs. A signed payload whose amount does not
 * equal the quoted lines is ignored, so a mismatched charge cannot
 * mark a line paid.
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

        $amountCents = (int) data_get($data, 'amount', 0);
        $reference = (string) data_get($data, 'reference', '') ?: $event->platform_fee_reference;
        $lines = $this->quotedLines($data);

        if ($lines === null) {
            $event->forceFill([
                'platform_fee_paid_at' => $event->platform_fee_paid_at ?? now(),
                'platform_fee_reference' => $reference ?: null,
                'platform_fee_amount_cents' => $amountCents > 0 ? $amountCents : $event->platform_fee_amount_cents,
            ])->save();

            return $event->fresh();
        }

        $expected = array_sum(array_column($lines, 'amount_cents'));

        if ($lines === [] || $expected < 100 || $amountCents !== $expected) {
            Log::warning('Paystack event platform fee: charge amount does not match quoted lines', [
                'reference' => $reference,
                'event_id' => $event->id,
                'amount' => $amountCents,
                'expected' => $expected,
            ]);

            return null;
        }

        $fill = [];

        foreach ($lines as $line) {
            if ($line['code'] === 'once_off_event' && $event->platform_fee_paid_at === null) {
                $fill['platform_fee_paid_at'] = now();
                $fill['platform_fee_reference'] = $reference ?: null;
                $fill['platform_fee_amount_cents'] = $line['amount_cents'];
            }

            if ($line['code'] === 'deadcenter_support' && $event->deadcenter_support_paid_at === null) {
                $fill['deadcenter_support'] = true;
                $fill['deadcenter_support_paid_at'] = now();
                $fill['deadcenter_support_reference'] = $reference ?: null;
                $fill['deadcenter_support_amount_cents'] = $line['amount_cents'];
            }
        }

        if ($fill !== []) {
            $event->forceFill($fill)->save();
        }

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

        return Event::query()
            ->where('platform_fee_reference', $reference)
            ->orWhere('deadcenter_support_reference', $reference)
            ->first();
    }

    /**
     * Null when the payload is a legacy unlock-only charge with no
     * line breakdown. An empty list means the payload claimed lines
     * and none of them were usable.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{code: string, amount_cents: int}>|null
     */
    private function quotedLines(array $data): ?array
    {
        $metadata = data_get($data, 'metadata');

        if (is_string($metadata)) {
            $decoded = json_decode($metadata, true);
            $metadata = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($metadata) || ! array_key_exists('lines', $metadata)) {
            return null;
        }

        if (! is_array($metadata['lines'])) {
            return [];
        }

        $lines = [];

        foreach ($metadata['lines'] as $line) {
            if (! is_array($line)) {
                continue;
            }

            $code = $line['code'] ?? null;

            if (! in_array($code, ['once_off_event', 'deadcenter_support'], true)) {
                continue;
            }

            $lines[] = [
                'code' => $code,
                'amount_cents' => (int) ($line['amount_cents'] ?? 0),
            ];
        }

        return $lines;
    }
}
