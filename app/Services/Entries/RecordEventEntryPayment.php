<?php

namespace App\Services\Entries;

use App\Enums\EntryPaymentStatus;
use App\Enums\EntryStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaystackFeeBearer;
use App\Enums\VatTreatment;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\Payment;

/**
 * Marks a platform entry paid after Paystack verifies a split charge.
 * Also writes a Payment row so the organiser's net is auditable.
 * Does not touch Pro subscriptions.
 */
final class RecordEventEntryPayment
{
    /**
     * @param  array<string, mixed>  $verified
     */
    public function markPaid(array $verified): ?EventEntry
    {
        $reference = (string) ($verified['reference'] ?? '');

        if ($reference === '') {
            return null;
        }

        $entry = EventEntry::query()->where('payment_reference', $reference)->first();

        if (! $entry instanceof EventEntry) {
            return null;
        }

        if (($verified['status'] ?? '') !== 'success') {
            return $entry;
        }

        $entry->forceFill([
            'status' => EntryStatus::Entered,
            'payment_status' => EntryPaymentStatus::Paid,
            'paid_at' => $entry->paid_at ?? now(),
        ])->save();

        $this->recordPayment($verified, $entry, $reference);

        return $entry;
    }

    /**
     * Write a `payments` row so the organiser's split is auditable.
     * Idempotent — a webhook replay reuses the existing row.
     *
     * @param  array<string, mixed>  $verified
     */
    private function recordPayment(array $verified, EventEntry $entry, string $reference): void
    {
        $event = $entry->event instanceof Event ? $entry->event : Event::query()->find($entry->event_id);

        if (! $event instanceof Event) {
            return;
        }

        $event->loadMissing(['hostOrganisation.payoutAccount', 'hostOrganisation.parent']);
        $organisation = $event->hostOrganisation;

        if ($organisation === null) {
            return;
        }

        $grossCents = (int) ($verified['amount'] ?? $entry->amount_cents ?? 0);

        if ($grossCents < 1) {
            return;
        }

        $subaccountCode = (string) data_get(
            $verified,
            'subaccount.subaccount_code',
            $organisation->payoutAccount?->paystack_subaccount_code,
        );

        // Paystack reports its own processing fee on the verified
        // payload. In a split-at-source charge the subaccount bears
        // the fee, so the club share is gross minus fee minus the
        // ShootingSports transaction_charge. The metadata carries
        // the fee we sent at initialise time; if it is missing (older
        // transactions, webhook replays) we fall back to the host
        // organisation's current setting.
        $paystackFeeCents = (int) ($verified['fees'] ?? 0);
        $transactionChargeCents = (int) (
            data_get($verified, 'metadata.platform_fee_cents')
            ?? $organisation->effectiveEntryPlatformFeeCents()
        );

        if ($transactionChargeCents < 0 || $transactionChargeCents >= $grossCents) {
            $transactionChargeCents = 0;
        }

        $clubShareCents = max(0, $grossCents - $transactionChargeCents - $paystackFeeCents);

        Payment::query()->updateOrCreate(
            ['reference' => $reference],
            [
                'event_entry_id' => $entry->id,
                'organisation_id' => $organisation->id,
                'paystack_subaccount_code' => $subaccountCode !== '' ? $subaccountCode : null,
                'currency' => (string) ($verified['currency'] ?? 'ZAR'),
                'gross_amount_cents' => $grossCents,
                'platform_fee_cents' => 0,
                'vat_on_fee_cents' => 0,
                'transaction_charge_cents' => $transactionChargeCents,
                'paystack_fee_cents' => $paystackFeeCents,
                'club_share_cents' => $clubShareCents,
                'fee_bearer' => PaystackFeeBearer::Subaccount,
                'vat_treatment' => VatTreatment::Exempt,
                'vat_rate_basis_points' => 0,
                'status' => PaymentStatus::Paid,
                'paystack_transaction_id' => (string) ($verified['id'] ?? '') ?: null,
                'raw_response' => $verified,
                'paid_at' => $entry->paid_at,
            ],
        );
    }
}
