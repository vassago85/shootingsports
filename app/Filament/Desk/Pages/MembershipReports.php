<?php

namespace App\Filament\Desk\Pages;

use App\Enums\ClubMemberStatus;
use App\Enums\MembershipInvoiceStatus;
use App\Filament\Desk\Concerns\LocksUnpaidClubs;
use App\Filament\Desk\Resources\ClubMembers\ClubMemberResource;
use App\Models\ClubMember;
use App\Models\MembershipInvoice;
use App\Models\Organisation;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Secretary-facing summary of membership health and revenue for the
 * clubs the current Desk user manages.
 */
class MembershipReports extends Page
{
    use LocksUnpaidClubs;

    protected string $view = 'filament.desk.pages.membership-reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Club';

    protected static ?string $navigationLabel = 'Reports';

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'membership-reports';

    protected static ?string $title = 'Membership reports';

    public ?string $year = null;

    public function mount(): void
    {
        $this->year ??= (string) CarbonImmutable::today()->year;

        if ($this->shouldLockClubTools()) {
            $this->view = 'filament.desk.pages.club-plan-locked';
        }
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && ($user->is_staff || $user->holdsAnyMemberManagingRole());
    }

    /**
     * Counts align with what the Members table shows: an Active row
     * whose expiry has passed is a Lapsed member here too, matching
     * the badge the secretary sees next to the name. See
     * {@see ClubMember::effectiveStatus()}.
     *
     * @return array<string, int>
     */
    public function statusBreakdown(): array
    {
        $active = (int) $this->baseMemberQuery()->active()->count();
        // `lapsed()` catches implicit (Active + past expiry) rows. The
        // enum docblock calls out that Lapsed is derived, never stored
        // — a direct `->where('status','lapsed')` fallback keeps the
        // tally honest if a stray fixture or old migration ever writes
        // one anyway.
        $lapsed = (int) $this->baseMemberQuery()->lapsed()->count()
            + (int) $this->baseMemberQuery()->where('status', ClubMemberStatus::Lapsed->value)->count();

        $other = $this->baseMemberQuery()
            ->whereIn('status', [
                ClubMemberStatus::Applied->value,
                ClubMemberStatus::Suspended->value,
                ClubMemberStatus::Resigned->value,
                ClubMemberStatus::Rejected->value,
            ])
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status')
            ->all();

        $out = [];
        foreach (ClubMemberStatus::cases() as $status) {
            $out[$status->value] = match ($status) {
                ClubMemberStatus::Active => $active,
                ClubMemberStatus::Lapsed => $lapsed,
                default => (int) ($other[$status->value] ?? 0),
            };
        }

        return $out;
    }

    /**
     * Only truly-current members contribute to the "Active by category"
     * panel — an expired-Active row is excluded, same as the status
     * tile. Suspended members are a disciplinary pause and are not
     * active for this breakdown.
     *
     * @return array<string, int>
     */
    public function categoryBreakdown(): array
    {
        return $this->baseMemberQuery()
            ->active()
            ->selectRaw('category, COUNT(*) as c')
            ->groupBy('category')
            ->pluck('c', 'category')
            ->all();
    }

    public function revenueCentsForYear(): int
    {
        [$start, $end] = $this->currentYearRange();

        return (int) $this->baseInvoiceQuery()
            ->where('status', MembershipInvoiceStatus::Paid->value)
            ->whereBetween('paid_at', [$start->startOfDay(), $end->endOfDay()])
            ->sum('amount_cents');
    }

    public function outstandingCount(): int
    {
        return $this->baseInvoiceQuery()
            ->where('status', MembershipInvoiceStatus::Issued->value)
            ->count();
    }

    public function renewalsDueCount(): int
    {
        [$start, $end] = $this->currentYearRange();

        return $this->baseMemberQuery()
            ->whereIn('status', [ClubMemberStatus::Active->value, ClubMemberStatus::Suspended->value])
            ->whereBetween('expires_at', [$start->toDateString(), $end->toDateString()])
            ->count();
    }

    public function downloadRevenueCsv(): StreamedResponse
    {
        [$start, $end] = $this->currentYearRange();

        $filename = sprintf('membership-revenue-%s.csv', $start->year);
        $rows = $this->baseInvoiceQuery()
            ->where('status', MembershipInvoiceStatus::Paid->value)
            ->whereBetween('paid_at', [$start->startOfDay(), $end->endOfDay()])
            ->with(['clubMember', 'organisation'])
            ->orderBy('paid_at')
            ->get(['id', 'organisation_id', 'club_member_id', 'period_start', 'period_end', 'amount_cents', 'paid_at', 'payment_method', 'paystack_reference']);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Invoice ID',
                'Club',
                'Member',
                'Period start',
                'Period end',
                'Amount (ZAR)',
                'Paid at',
                'Method',
                'Reference',
            ]);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->id,
                    $r->organisation?->name,
                    $r->clubMember?->fullName(),
                    $r->period_start?->toDateString(),
                    $r->period_end?->toDateString(),
                    number_format(($r->amount_cents ?? 0) / 100, 2, '.', ''),
                    $r->paid_at?->toDateTimeString(),
                    $r->payment_method?->value,
                    $r->paystack_reference,
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return list<int>
     */
    protected function managedClubIds(): array
    {
        $user = Auth::user();

        if ($user?->is_staff) {
            return Organisation::query()->paid()->clubs()->pluck('id')->all();
        }

        return Organisation::query()->paid()->whereIn('id', ClubMemberResource::managedClubIds())->pluck('id')->all();
    }

    protected function baseMemberQuery(): Builder
    {
        return ClubMember::query()->whereIn('organisation_id', $this->managedClubIds());
    }

    protected function baseInvoiceQuery(): Builder
    {
        return MembershipInvoice::query()->whereIn('organisation_id', $this->managedClubIds());
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    protected function currentYearRange(): array
    {
        $year = (int) ($this->year ?: CarbonImmutable::today()->year);

        return [
            CarbonImmutable::create($year, 1, 1),
            CarbonImmutable::create($year, 12, 31),
        ];
    }
}
