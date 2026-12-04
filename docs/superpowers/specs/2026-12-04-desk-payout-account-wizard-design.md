# Desk Payout Account Wizard (self-service)

**Date:** 2026-12-04
**Author:** agent (approved by product owner)
**Phase slice of:** `docs/superpowers/specs/2026-10-18-platform-billing-and-payment-gateway-design.md` → Phase 3 (Subaccount wizard half only)

## Problem

A club cannot take match entry fees on this site until a staff member has hand-rolled an `OrganisationPayoutAccount` row in `/admin`, validated it with Paystack, submitted it, and marked it Active. Every new club is a human-in-the-loop. Match directors are blocked on an email to us.

The lifecycle + service already exists (`App\Services\Paystack\SubaccountEnroller` with `validate/submit/approve/suspend/resume`, full audit trail via `OrganisationPayoutAccountChange`, Paystack bank validation via `BankDirectory` + `PaystackClient::validateBankAccount`). What is missing is a self-service surface for the club admin.

## Scope

**In scope**
- A new desk resource at `/desk/payout-accounts` scoped to clubs the current user holds `OrganisationUserRole::Admin` on.
- Reuse of `SubaccountEnroller` end-to-end; zero duplication of the lifecycle logic.
- Lightweight terms acceptance: a required checkbox on the Submit action pointing at a new static `/payout-terms` page. Captures `terms_accepted_at` + `terms_version` on the record.
- Form fields lock once the row reaches `PendingApproval` or `Active`.
- Approve / Suspend / Resume stay staff-only, visible only in `/admin`.
- Audit trail (`recordChange`) continues to fire on every transition.

**Out of scope (deferred phases from the parent spec)**
- Platform subscription tiers, recurring charges, 2% transaction fee invoicing (Phases 1, 2, 4).
- Full Collection Agent Agreement click-through (lightweight terms tick only).
- Bank-change-after-approval self-service — staff must suspend first.
- Email notification to staff on new submissions (nav badge on `/admin` already surfaces the pending queue).
- Teams on single events, custom registration fields (separate sessions).

## Architecture

### New

- `App\Policies\OrganisationPayoutAccountPolicy`
  - `viewAny(User)` — staff or any Admin seat.
  - `view(User, $account)` — staff or Admin on `$account->organisation`.
  - `create(User)` — staff or any Admin seat.
  - `update(User, $account)` — staff or Admin on `$account->organisation`, AND record is not locked (not in `PendingApproval` or `Active` for non-staff).
  - `delete` — staff only.
- `App\Filament\Desk\Resources\PayoutAccounts\OrganisationPayoutAccountResource`
  - Navigation group `Your clubs`, label `Payout account`, sort after "My clubs".
  - `getEloquentQuery()` scoped to `payoutAccounts` whose organisation the user has an **approved** `Admin` seat on (staff bypass).
  - `canCreate()` true when the user has at least one approved Admin seat on a club that has no payout account yet.
  - Form reuses the same schema as `/admin`: Club select (restricted to eligible clubs), bank account, KYC document.
  - Pages: `List…`, `Create…`, `Edit…` — all three.
  - `EditOrganisationPayoutAccount` header actions: Validate (unchanged), Submit (requires terms checkbox + validated + staff OR non-locked). Approve/Suspend/Resume hidden for non-staff.
  - Attached `ChangeHistoryRelationManager` read-only table (reuse the shape of `StatusChangesRelationManager`).
- `App\Filament\Desk\Resources\PayoutAccounts\RelationManagers\ChangeHistoryRelationManager`
  - Lists `changes` for the record. Read-only.
- Static page: `GET /payout-terms` → `resources/views/public/static/payout-terms.blade.php`, served by `StaticPageController::payoutTerms`.
- `config/paystack.php` → add `'terms_version' => env('PAYSTACK_TERMS_VERSION', '2026-12-04')` so the version is explicit and ops can bump it.

### Changed

- `App\Enums\OrganisationUserRole` → `public static function canManagePayouts(): array` returning `[self::Admin]`.
- `App\Models\User` → `public function canManageOrganisationPayouts(Organisation $organisation): bool` mirroring the events/members variants.
- `App\Providers\AppServiceProvider` → register the new policy.
- `routes/web.php` → add the `/payout-terms` route.
- `App\Http\Controllers\StaticPageController` → add `payoutTerms()` action.

### Reused

- `App\Services\Paystack\SubaccountEnroller` — unchanged.
- `App\Services\Paystack\PaystackClient` — unchanged.
- `App\Services\Paystack\BankDirectory` — unchanged.
- `App\Models\OrganisationPayoutAccount` — unchanged. `terms_accepted_at` and `terms_version` are already stamped in `SubaccountEnroller::submit()` when null, so the Desk wizard just needs to pass the ticked state through.

## Data flow

1. **Admin lands on `/desk`.** Nav shows "Payout account" under "Your clubs" because `canManagePayouts()` returns true.
2. **Empty list.** CTA "Set up online entry fees for [club]". If the user admins more than one club, the create form's Club select lists those without a payout account.
3. **Create Draft.** Bank + KYC fields. On save: `status = Draft`, `account_last_four` stamped by the model's `saving` hook, `bank_name` filled in from `BankDirectory`.
4. **Edit Draft.** Form unlocked. Terms checkbox visible but inert until the row has been validated.
5. **Validate.** Button calls `SubaccountEnroller::validate($account)`. Result shown as a notification plus status pill.
6. **Submit.** Visible only when `validation_verified === true` AND the terms checkbox is ticked. Action calls `SubaccountEnroller::submit($account, $user)` which stamps `paystack_subaccount_code`, `submitted_at`, `terms_accepted_at`, `terms_version`, moves status to `PendingApproval`, and records a change-log row.
7. **PendingApproval / Active.** Form fields read-only; only staff can proceed on `/admin`.
8. **If the bank changes.** The admin cannot edit directly. They email staff → staff suspend (unlocks) → admin re-edits + re-validates + re-submits.

## Sensitive boundaries

- `account_number` and `document_number` are `encrypted` + `#[Hidden]` on the model; form uses password+revealable inputs. No change.
- Desk resource `canViewAny` + scoped query + policy together prevent one club admin from seeing another club's account.
- Submit guards: `validation_verified === true` AND terms ticked AND status in `[Draft, ValidationFailed]`. Server-side, not just a form state.
- Approve / Suspend / Resume: `->visible(fn () => $user?->is_staff)` on the Desk edit page; service methods type-hint `User $staff` and the guard is at the UI layer.
- Change-log row recorded on every mutation with the actor's `user_id`.
- Terms text served at a public, static URL so the exact bytes a shooter accepted can be reproduced by version string.

## Copy

- Nav item: **Payout account**
- Nav group: **Your clubs**
- Empty state: *"Set up online entry fees so shooters can pay for your matches on the site. One payout account per club — match fees settle straight to your bank through Paystack."*
- Terms tick label: *"I have read and accept the [payout terms](/payout-terms). Match fees settle straight to this account; Paystack takes its own processing fee off each transaction."*
- Submit button helper: *"Once submitted, staff review the account and mark it active. Entry fees can start coming in as soon as it's active."*
- Lock-notice (PendingApproval / Active): *"This account is live and locked. To change banking details, email hello@shootingsports.co.za — a staff member will suspend the account so you can resubmit."*
- `/payout-terms` page: short plain-English summary — what the money is, where it settles, Paystack processing fee, what we do and don't take, how to change or close the account. Explicitly says "0% platform cut today; this will change when the subscription product launches, with notice."

## Tests (Pest)

New file `tests/Feature/DeskPayoutAccountResourceTest.php`:

- Admin seat can open the resource index and sees own clubs only.
- Non-admin seats (MatchDirector / Editor / Secretary) → 403.
- Plain shooter → nav hidden, index 403.
- Staff bypass works.
- Admin cannot create a second payout account for the same club.
- Admin creates a Draft row, status is Draft.
- Admin runs Validate (HTTP-faked Paystack) → `validation_verified` set, status unchanged (Draft).
- Admin cannot Submit without ticking terms (even with validation passing).
- Admin cannot Submit without validation passing (even with terms ticked).
- Admin can Submit with both → status `PendingApproval`, `terms_accepted_at` + `terms_version` stamped, `recordChange` row created.
- Approve / Suspend / Resume actions are hidden for non-staff on the Desk edit page.
- Form edit fields are read-only on the Desk edit page when status is PendingApproval or Active.

New file `tests/Feature/OrganisationUserRoleTest.php`:

- `canManagePayouts()` returns `[Admin]`.

Extended `tests/Feature/StaticPageTest.php` (or new): `/payout-terms` returns 200 and renders the version string.

Existing `tests/Feature/OrganisationPayoutAccountResourceTest.php` and `tests/Feature/EventPlatformTest.php` must still pass.

## Risks

- **Admin ticks terms without reading them.** Mitigation: the terms page is one short screen; we also store `terms_version` so we can prove which version was accepted.
- **Admin creates a payout account against the wrong club.** Mitigation: Create form Club select is restricted to clubs they admin and that have no existing account. The `unique` validation on `organisation_id` is already enforced at the DB level.
- **Service's auto-stamp of `terms_accepted_at` on submit hides a missing tick.** Mitigation: the Desk action refuses to call the service unless the checkbox is ticked. Service behaviour stays the same so the `/admin` path is unchanged.
- **Bank change workflow is manual for now.** Mitigation: the lock-notice copy tells the admin exactly what to do and who to email.
