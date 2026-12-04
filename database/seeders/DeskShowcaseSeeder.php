<?php

namespace Database\Seeders;

use App\Enums\ClubMemberCategory;
use App\Enums\ClubMemberStatus;
use App\Enums\ClubPlan;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\MembershipInvoicePaymentMethod;
use App\Enums\MembershipInvoiceStatus;
use App\Enums\MembershipStatus;
use App\Enums\OrganisationType;
use App\Enums\OrganisationUserRole;
use App\Enums\Province;
use App\Models\ClubGuestVisit;
use App\Models\ClubMember;
use App\Models\MembershipInvoice;
use App\Models\Organisation;
use App\Models\OrganisationMembershipFee;
use App\Models\OrganisationUser;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Local-only Desk fixtures used for UI tours, screenshots in the
 * clubs deck, and the Playwright browser suite. One paid club with
 * a Senior / Junior fee pair, a Secretary account, and five members
 * covering Active, Expiring-soon, Lapsed, Paid-this-year and a
 * walk-up Guest row so every Desk screen has representative data.
 *
 * Names are deliberately alliterative-descriptive (Alice Active,
 * Edward Expiring, Lisa Lapsed, Patricia Paid, Grace Guest) so a
 * reader instantly knows what each row demonstrates — this is a UI
 * tour, not production data.
 *
 * Idempotent: safe to re-run; all writes are updateOrCreate /
 * firstOrCreate keyed on natural identifiers.
 */
class DeskShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $secretary = User::query()->updateOrCreate(
            ['email' => 'secretary@shootingsports.test'],
            [
                'name' => 'Demo Secretary',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $shooter = User::query()->updateOrCreate(
            ['email' => 'shooter@shootingsports.test'],
            [
                'name' => 'Demo Shooter',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $club = Organisation::query()->firstOrCreate(
            ['slug' => 'demo-rifle-club'],
            [
                'name' => 'Demo Rifle Club',
                'type' => OrganisationType::Club,
                'province' => Province::Gauteng,
                'town' => 'Pretoria',
                'status' => ListingStatus::Published,
                'source' => ListingSource::Staff,
            ],
        );

        $club->forceFill([
            'plan' => ClubPlan::Club,
            'plan_expires_at' => now()->addYear(),
            'plan_cancelled_at' => null,
            'membership_enabled' => true,
            'accepts_applications' => true,
            'membership_year_end_month' => 12,
            'membership_year_end_day' => 31,
            'membership_online_payments' => true,
            'membership_eft_instructions' => "Bank: Example Bank\nAcc: 12345678\nRef: your member number",
            'membership_custom_fields' => [
                ['key' => 'sa_id', 'label' => 'SA ID', 'type' => 'text', 'required' => false],
            ],
        ])->save();

        OrganisationMembershipFee::query()->updateOrCreate(
            ['organisation_id' => $club->id, 'category' => ClubMemberCategory::Senior->value],
            ['amount_cents' => 60000, 'active' => true],
        );
        OrganisationMembershipFee::query()->updateOrCreate(
            ['organisation_id' => $club->id, 'category' => ClubMemberCategory::Junior->value],
            ['amount_cents' => 20000, 'active' => true],
        );

        OrganisationUser::query()->updateOrCreate(
            ['organisation_id' => $club->id, 'user_id' => $secretary->id],
            [
                'role' => OrganisationUserRole::Admin->value,
                'status' => MembershipStatus::Approved->value,
                'granted_at' => now(),
                'approved_at' => now(),
            ],
        );

        $year = (int) CarbonImmutable::today()->year;
        $yearStart = CarbonImmutable::create($year, 1, 1);
        $yearEnd = CarbonImmutable::create($year, 12, 31);

        $alice = $this->ensureMember($club, [
            'first_name' => 'Alice',
            'last_name' => 'Active',
            'email' => 'shooter@shootingsports.test',
            'category' => ClubMemberCategory::Senior,
            'status' => ClubMemberStatus::Active,
            'joined_at' => now()->subYears(2)->toDateString(),
            'expires_at' => now()->addMonths(10)->toDateString(),
            'member_number' => 'M0001',
            'user_id' => $shooter->id,
        ]);
        $this->ensureInvoice($alice, $yearStart, $yearEnd, MembershipInvoiceStatus::Issued, 60000);

        $edward = $this->ensureMember($club, [
            'first_name' => 'Edward',
            'last_name' => 'Expiring',
            'email' => 'edward@example.test',
            'category' => ClubMemberCategory::Senior,
            'status' => ClubMemberStatus::Active,
            'joined_at' => now()->subYear()->toDateString(),
            'expires_at' => now()->addDays(10)->toDateString(),
            'member_number' => 'M0002',
        ]);
        $this->ensureInvoice($edward, $yearStart, $yearEnd, MembershipInvoiceStatus::Issued, 60000);

        $this->ensureMember($club, [
            'first_name' => 'Lisa',
            'last_name' => 'Lapsed',
            'email' => 'lisa@example.test',
            'category' => ClubMemberCategory::Senior,
            'status' => ClubMemberStatus::Active,
            'joined_at' => now()->subYears(3)->toDateString(),
            'expires_at' => now()->subMonths(2)->toDateString(),
            'member_number' => 'M0003',
        ]);

        $patricia = $this->ensureMember($club, [
            'first_name' => 'Patricia',
            'last_name' => 'Paid',
            'email' => 'pat@example.test',
            'category' => ClubMemberCategory::Senior,
            'status' => ClubMemberStatus::Active,
            'joined_at' => now()->subYear()->toDateString(),
            'expires_at' => $yearEnd->toDateString(),
            'member_number' => 'M0004',
        ]);
        $this->ensureInvoice(
            $patricia,
            $yearStart,
            $yearEnd,
            MembershipInvoiceStatus::Paid,
            60000,
            CarbonImmutable::create($year, 2, 15),
            MembershipInvoicePaymentMethod::Eft,
        );

        $this->ensureMember($club, [
            'first_name' => 'Jamie',
            'last_name' => 'Junior',
            'email' => 'jamie@example.test',
            'category' => ClubMemberCategory::Junior,
            'status' => ClubMemberStatus::Active,
            'joined_at' => now()->subMonths(6)->toDateString(),
            'expires_at' => $yearEnd->toDateString(),
            'date_of_birth' => now()->subYears(14)->toDateString(),
            'member_number' => 'M0005',
        ]);

        $this->ensureMember($club, [
            'first_name' => 'Aspen',
            'last_name' => 'Applicant',
            'email' => 'aspen@example.test',
            'category' => ClubMemberCategory::Senior,
            'status' => ClubMemberStatus::Applied,
            'joined_at' => null,
            'expires_at' => null,
            'member_number' => 'M0006',
        ]);

        ClubGuestVisit::query()->firstOrCreate(
            [
                'organisation_id' => $club->id,
                'name' => 'Grace Guest',
                'visit_date' => now()->subDays(2)->toDateString(),
            ],
            [
                'email' => 'grace.guest@example.test',
                'phone' => '+27 11 000 0000',
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ensureMember(Organisation $club, array $attributes): ClubMember
    {
        $key = [
            'organisation_id' => $club->id,
            'first_name' => $attributes['first_name'],
            'last_name' => $attributes['last_name'],
        ];

        $defaults = array_merge([
            'popia_consented_at' => now(),
            'phone' => '+27 00 000 0000',
            'emergency_contact_name' => null,
            'emergency_contact_phone' => null,
        ], $attributes);

        return ClubMember::query()->updateOrCreate($key, $defaults);
    }

    private function ensureInvoice(
        ClubMember $member,
        CarbonImmutable $start,
        CarbonImmutable $end,
        MembershipInvoiceStatus $status,
        int $amountCents,
        ?CarbonImmutable $paidAt = null,
        ?MembershipInvoicePaymentMethod $method = null,
    ): MembershipInvoice {
        $attributes = [
            'amount_cents' => $amountCents,
            'status' => $status,
            'issued_at' => $paidAt?->subDays(14) ?? now(),
            'due_at' => now()->addDays(30),
            'paid_at' => $paidAt,
            'payment_method' => $method,
        ];

        return MembershipInvoice::query()->updateOrCreate(
            [
                'organisation_id' => $member->organisation_id,
                'club_member_id' => $member->id,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
            ],
            $attributes,
        );
    }
}
