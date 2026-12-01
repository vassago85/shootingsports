<?php

namespace App\Services\Paystack;

use App\Enums\PayoutStatus;
use App\Models\OrganisationPayoutAccount;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Walks an {@see OrganisationPayoutAccount} through the submission
 * lifecycle. One method per state transition so the Filament
 * actions, tinker, and tests all go through the same code path.
 *
 * Lifecycle:
 *
 *   Draft
 *     └─ validate()  → sets validation_verified + validation_message,
 *                      may move to ValidationFailed on a definite "no"
 *     └─ submit()    → calls Paystack create/updateSubaccount, stamps
 *                      paystack_subaccount_code, moves to PendingApproval
 *   ValidationFailed → re-run validate() after correcting details
 *   PendingApproval
 *     └─ approve($staff) → Active + approved_at + approved_by + change log
 *   Active
 *     └─ suspend($staff) → Suspended + change log
 *     └─ submit()        → refresh subaccount details on Paystack (bank change)
 *   Suspended
 *     └─ resume($staff)  → Active
 *
 * Every mutation records a row in `organisation_payout_account_changes`
 * via {@see OrganisationPayoutAccount::recordChange()} so staff can
 * trace who changed what and when.
 */
class SubaccountEnroller
{
    public function __construct(
        private readonly PaystackClient $client,
    ) {}

    /**
     * Ask Paystack to confirm the bank account belongs to the holder
     * on file. A failed check is a result, not an exception — the form
     * shows the message and lets staff correct the details.
     */
    public function validate(OrganisationPayoutAccount $account): OrganisationPayoutAccount
    {
        $result = $this->client->validateBankAccount(
            bankCode: (string) $account->bank_code,
            accountNumber: (string) $account->account_number,
            accountName: (string) $account->account_holder_name,
            accountType: $account->account_type?->value ?? '',
            documentType: $account->document_type?->value ?? '',
            documentNumber: (string) $account->document_number,
        );

        $account->forceFill([
            'validation_verified' => $result['verified'],
            'validation_message' => $result['message'],
            'validation_checks' => $result['checks'],
            'validation_checked_at' => now(),
            'status' => $this->statusAfterValidation($account, $result['verified']),
        ])->save();

        return $account->fresh();
    }

    /**
     * Push the account to Paystack. On first call Paystack returns a
     * fresh ACCT_ code; subsequent calls update the existing one so
     * we never end up with two settlement rows for the same club.
     *
     * The caller MUST pass through an authenticated staff user so the
     * change log records who triggered the submission.
     */
    public function submit(OrganisationPayoutAccount $account, User $staff): OrganisationPayoutAccount
    {
        $account->loadMissing('organisation');
        $organisation = $account->organisation;

        if ($organisation === null) {
            throw new RuntimeException('Cannot submit a payout account without an organisation.');
        }

        $oldStatus = $account->status;
        $oldSubaccountCode = $account->paystack_subaccount_code;

        $result = $this->client->syncSubaccount(
            existingCode: $account->paystack_subaccount_code,
            businessName: (string) $organisation->name,
            bankCode: (string) $account->bank_code,
            accountNumber: (string) $account->account_number,
            contactEmail: $organisation->email ?? null,
            contactName: $account->account_holder_name,
        );

        $newStatus = $account->status === PayoutStatus::Active
            ? PayoutStatus::Active
            : PayoutStatus::PendingApproval;

        $account->forceFill([
            'paystack_subaccount_code' => $result['subaccount_code'],
            'status' => $newStatus,
            'submitted_at' => $account->submitted_at ?? now(),
            'terms_accepted_at' => $account->terms_accepted_at ?? now(),
            'terms_version' => $account->terms_version ?? (string) config('paystack.terms_version', '2026-10-18'),
        ])->save();

        if ($oldStatus !== $newStatus || $oldSubaccountCode !== $result['subaccount_code']) {
            $account->recordChange(
                user: $staff,
                oldLastFour: $account->account_last_four,
                newLastFour: $account->account_last_four,
                oldBankName: $account->bank_name,
                newBankName: $account->bank_name,
                oldAccountHolder: $account->account_holder_name,
                newAccountHolder: $account->account_holder_name,
                oldStatus: $oldStatus,
                newStatus: $newStatus,
            );
        }

        Log::info('paystack.subaccount.submitted', [
            'organisation_id' => $organisation->id,
            'subaccount_code' => $result['subaccount_code'],
            'status' => $newStatus->value,
            'staff_id' => $staff->id,
        ]);

        return $account->fresh();
    }

    /**
     * Mark a PendingApproval account Active. Only staff can approve;
     * the caller enforces the role check before invoking.
     */
    public function approve(OrganisationPayoutAccount $account, User $staff): OrganisationPayoutAccount
    {
        if ($account->status === PayoutStatus::Active) {
            return $account;
        }

        $oldStatus = $account->status;

        $account->forceFill([
            'status' => PayoutStatus::Active,
            'approved_at' => now(),
            'approved_by' => $staff->id,
        ])->save();

        $account->recordChange(
            user: $staff,
            oldLastFour: $account->account_last_four,
            newLastFour: $account->account_last_four,
            oldBankName: $account->bank_name,
            newBankName: $account->bank_name,
            oldAccountHolder: $account->account_holder_name,
            newAccountHolder: $account->account_holder_name,
            oldStatus: $oldStatus,
            newStatus: PayoutStatus::Active,
        );

        return $account->fresh();
    }

    public function suspend(OrganisationPayoutAccount $account, User $staff, ?string $reason = null): OrganisationPayoutAccount
    {
        if ($account->status === PayoutStatus::Suspended) {
            return $account;
        }

        $oldStatus = $account->status;

        $account->forceFill(['status' => PayoutStatus::Suspended])->save();

        $account->recordChange(
            user: $staff,
            oldLastFour: $account->account_last_four,
            newLastFour: $account->account_last_four,
            oldBankName: $account->bank_name,
            newBankName: $account->bank_name,
            oldAccountHolder: $account->account_holder_name,
            newAccountHolder: $account->account_holder_name,
            oldStatus: $oldStatus,
            newStatus: PayoutStatus::Suspended,
        );

        if ($reason !== null && $reason !== '') {
            Log::info('paystack.subaccount.suspended', [
                'organisation_id' => $account->organisation_id,
                'subaccount_code' => $account->paystack_subaccount_code,
                'reason' => $reason,
                'staff_id' => $staff->id,
            ]);
        }

        return $account->fresh();
    }

    public function resume(OrganisationPayoutAccount $account, User $staff): OrganisationPayoutAccount
    {
        if ($account->status !== PayoutStatus::Suspended) {
            return $account;
        }

        $account->forceFill(['status' => PayoutStatus::Active])->save();

        $account->recordChange(
            user: $staff,
            oldLastFour: $account->account_last_four,
            newLastFour: $account->account_last_four,
            oldBankName: $account->bank_name,
            newBankName: $account->bank_name,
            oldAccountHolder: $account->account_holder_name,
            newAccountHolder: $account->account_holder_name,
            oldStatus: PayoutStatus::Suspended,
            newStatus: PayoutStatus::Active,
        );

        return $account->fresh();
    }

    /**
     * Validation leaves a Draft row Draft (so the operator can look
     * at the checks and resubmit) but downgrades a ValidationFailed
     * row that passed to Draft so the submit action becomes visible.
     * A failed check moves Draft → ValidationFailed.
     */
    private function statusAfterValidation(OrganisationPayoutAccount $account, bool $verified): PayoutStatus
    {
        return match (true) {
            $verified && $account->status === PayoutStatus::ValidationFailed => PayoutStatus::Draft,
            $verified => $account->status,
            default => PayoutStatus::ValidationFailed,
        };
    }
}
