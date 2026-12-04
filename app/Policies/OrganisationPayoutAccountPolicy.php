<?php

namespace App\Policies;

use App\Enums\PayoutStatus;
use App\Models\OrganisationPayoutAccount;
use App\Models\User;

/**
 * Who may touch the club settlement account from the desk.
 *
 * - Staff do anything (mirrors the /admin resource).
 * - Club admins (OrganisationUserRole::Admin) may create and edit the
 *   row for their own club, but only while it's still unlocked
 *   (Draft or ValidationFailed). PendingApproval and Active rows are
 *   read-only for them — a bank change needs a staff suspension
 *   first so the KYC checkpoint stays meaningful.
 * - Approve/Suspend/Resume are never a policy call — they are only
 *   actions on the /admin resource and are invisible on the desk page.
 */
class OrganisationPayoutAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_staff || $user->holdsAnyPayoutManagingRole();
    }

    public function view(User $user, OrganisationPayoutAccount $account): bool
    {
        if ($user->is_staff) {
            return true;
        }

        $organisation = $account->organisation;

        return $organisation !== null
            && $user->canManageOrganisationPayouts($organisation);
    }

    public function create(User $user): bool
    {
        return $user->is_staff || $user->holdsAnyPayoutManagingRole();
    }

    /**
     * Club admins may always open the Edit page for their own club's
     * payout account so they can see the current status and history.
     * Whether the form itself is writable is a separate, finer-grained
     * check: the Desk edit page disables the schema and refuses to
     * handle a save when the record is locked, so this policy method
     * only gates visibility of the Edit screen.
     */
    public function update(User $user, OrganisationPayoutAccount $account): bool
    {
        if ($user->is_staff) {
            return true;
        }

        $organisation = $account->organisation;

        return $organisation !== null
            && $user->canManageOrganisationPayouts($organisation);
    }

    /**
     * Only staff ever delete a payout account. The lifecycle treats
     * bank changes as suspend-then-resubmit, not delete-then-recreate.
     */
    public function delete(User $user, OrganisationPayoutAccount $account): bool
    {
        return $user->is_staff;
    }

    public function restore(User $user, OrganisationPayoutAccount $account): bool
    {
        return $user->is_staff;
    }

    public function forceDelete(User $user, OrganisationPayoutAccount $account): bool
    {
        return $user->is_staff;
    }

    /**
     * Form fields are editable only in these two states. Once the row
     * reaches PendingApproval, Active, or Suspended, a club admin
     * must email staff to have it suspended (or resumed into Draft)
     * before any bank change. Consulted by the Desk edit page, not by
     * Filament's resource gates.
     */
    public static function isEditable(OrganisationPayoutAccount $account): bool
    {
        return in_array(
            $account->status,
            [PayoutStatus::Draft, PayoutStatus::ValidationFailed],
            true,
        );
    }
}
