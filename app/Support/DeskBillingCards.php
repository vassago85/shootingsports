<?php

namespace App\Support;

use App\Enums\OrganisationUserRole;
use App\Enums\PayoutStatus;
use App\Filament\Desk\Resources\PayoutAccounts\OrganisationPayoutAccountResource;
use App\Filament\Desk\Resources\Transactions\TransactionResource;
use App\Models\Organisation;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Payload for the "Online payments" card on the director desk home.
 *
 * Built so the Blade view only chooses one of a handful of named
 * variants ({@see VARIANTS}) — no conditional logic bleeds into the
 * template, and the whole card is unit-testable without booting
 * Filament.
 *
 * Variants, in order of urgency:
 *
 *   - `set_up`             — no payout account on any admin'd club
 *   - `finish_setup`       — at least one draft / validation_failed
 *   - `pending_approval`   — submitted to Paystack, waiting
 *   - `live_no_payments`   — approved, no money has come through yet
 *   - `live_with_payments` — approved, at least one paid payment
 *
 * The card is only produced for users who hold Admin on at least one
 * club. Pure match directors / secretaries / shooters get null and
 * the Blade skips the section entirely.
 */
final class DeskBillingCards
{
    public const VARIANTS = [
        'set_up',
        'finish_setup',
        'pending_approval',
        'live_no_payments',
        'live_with_payments',
    ];

    /**
     * @return array{
     *     variant: string,
     *     title: string,
     *     body: string,
     *     action: ?array{label: string, url: string},
     * }|null
     */
    public static function onlinePaymentsCardFor(User $user): ?array
    {
        $clubs = self::adminClubs($user);

        if ($clubs->isEmpty()) {
            return null;
        }

        $clubs->loadMissing('payoutAccount');

        $accounts = $clubs
            ->map(fn (Organisation $club): ?array => $club->payoutAccount === null
                ? null
                : ['club' => $club, 'account' => $club->payoutAccount])
            ->filter()
            ->values();

        if ($accounts->isEmpty()) {
            $firstClub = $clubs->first();

            return [
                'variant' => 'set_up',
                'title' => 'Accept online entry payments',
                'body' => 'Match fees land in your bank via Paystack.',
                'action' => [
                    'label' => 'Set up payouts',
                    'url' => OrganisationPayoutAccountResource::getUrl(
                        name: 'create',
                        parameters: ['organisation_id' => $firstClub->getKey()],
                        panel: 'desk',
                    ),
                ],
            ];
        }

        $needsAttention = $accounts->first(
            fn (array $row): bool => in_array(
                $row['account']->status,
                [PayoutStatus::Draft, PayoutStatus::ValidationFailed],
                true,
            ),
        );

        if ($needsAttention !== null) {
            /** @var Organisation $club */
            $club = $needsAttention['club'];

            return [
                'variant' => 'finish_setup',
                'title' => 'Finish payout setup for '.$club->name,
                'body' => $needsAttention['account']->status->deskMessage(),
                'action' => [
                    'label' => 'Resume setup',
                    'url' => OrganisationPayoutAccountResource::getUrl(
                        name: 'edit',
                        parameters: ['record' => $needsAttention['account']],
                        panel: 'desk',
                    ),
                ],
            ];
        }

        $pending = $accounts->first(
            fn (array $row): bool => $row['account']->status === PayoutStatus::PendingApproval,
        );

        if ($pending !== null) {
            /** @var Organisation $club */
            $club = $pending['club'];

            return [
                'variant' => 'pending_approval',
                'title' => 'Payouts pending Paystack approval',
                'body' => $club->name.' is submitted. Approval usually takes one working day.',
                'action' => null,
            ];
        }

        $activeClubIds = $accounts
            ->filter(fn (array $row): bool => $row['account']->status === PayoutStatus::Active)
            ->map(fn (array $row): int => $row['club']->getKey())
            ->all();

        $paidCount = $activeClubIds === []
            ? 0
            : Payment::query()
                ->whereIn('organisation_id', $activeClubIds)
                ->paid()
                ->count();

        if ($paidCount === 0) {
            return [
                'variant' => 'live_no_payments',
                'title' => 'Online payments live',
                'body' => 'Share a match link and fees will settle to your bank.',
                'action' => [
                    'label' => 'View transactions',
                    'url' => TransactionResource::getUrl(panel: 'desk'),
                ],
            ];
        }

        return [
            'variant' => 'live_with_payments',
            'title' => trans_choice(
                '{1} :count online payment this month|[2,*] :count online payments this month',
                self::paidThisMonthFor($activeClubIds),
                ['count' => number_format(self::paidThisMonthFor($activeClubIds))],
            ),
            'body' => trans_choice(
                '{1} :count paid transaction in total|[2,*] :count paid transactions in total',
                $paidCount,
                ['count' => number_format($paidCount)],
            ),
            'action' => [
                'label' => 'View transactions',
                'url' => TransactionResource::getUrl(panel: 'desk'),
            ],
        ];
    }

    /**
     * Approved Admin seats on this user's clubs. Mirrors the shape of
     * {@see OrganisationPayoutAccountResource::adminOrganisationIds()}.
     *
     * @return Collection<int, Organisation>
     */
    private static function adminClubs(User $user): Collection
    {
        $ids = $user->organisationMemberships()
            ->whereIn('role', array_map(
                fn (OrganisationUserRole $role): string => $role->value,
                OrganisationUserRole::canManagePayouts(),
            ))
            ->pluck('organisation_id')
            ->all();

        if ($ids === []) {
            return collect();
        }

        return Organisation::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  list<int>  $activeClubIds
     */
    private static function paidThisMonthFor(array $activeClubIds): int
    {
        if ($activeClubIds === []) {
            return 0;
        }

        return Payment::query()
            ->whereIn('organisation_id', $activeClubIds)
            ->paid()
            ->where('paid_at', '>=', now()->startOfMonth())
            ->count();
    }
}
