<?php

use App\Enums\ClubMemberCategory;
use App\Enums\ClubMemberStatus;
use App\Enums\MembershipInvoicePaymentMethod;
use App\Enums\MembershipInvoiceStatus;
use App\Enums\MembershipStatus;
use App\Enums\OrganisationUserRole;
use App\Filament\Desk\Pages\MembershipReports;
use App\Models\ClubMember;
use App\Models\MembershipInvoice;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\StreamedResponse;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->club = Organisation::factory()->clubPlan()->create();
    OrganisationUser::create([
        'organisation_id' => $this->club->id,
        'user_id' => $this->user->id,
        'role' => OrganisationUserRole::Admin->value,
        'status' => MembershipStatus::Approved->value,
        'granted_at' => now(),
        'approved_at' => now(),
    ]);

    $this->actingAs($this->user);
});

it('counts members by status for clubs the current admin manages only', function () {
    $otherClub = Organisation::factory()->clubPlan()->create();

    ClubMember::factory()->count(3)->create([
        'organisation_id' => $this->club->id,
        'status' => ClubMemberStatus::Active,
    ]);
    ClubMember::factory()->create([
        'organisation_id' => $this->club->id,
        'status' => ClubMemberStatus::Lapsed,
    ]);
    // Noise in another club the user does not manage.
    ClubMember::factory()->count(5)->create([
        'organisation_id' => $otherClub->id,
        'status' => ClubMemberStatus::Active,
    ]);

    Livewire::test(MembershipReports::class)
        ->assertSet('year', (string) CarbonImmutable::today()->year)
        ->call('statusBreakdown')
        ->assertReturned(function (array $breakdown): bool {
            return $breakdown[ClubMemberStatus::Active->value] === 3
                && $breakdown[ClubMemberStatus::Lapsed->value] === 1;
        });
});

it('counts expired-Active members as Lapsed, matching the row badge', function () {
    // Three truly-current members (status Active, expiry in the future).
    ClubMember::factory()->count(3)->active()->create([
        'organisation_id' => $this->club->id,
    ]);

    // Two members whose expiry is in the past but whose stored status
    // is still Active. The Members table badge calls them Lapsed via
    // ClubMember::effectiveStatus(); the report tiles used to miss
    // this and double-count them as Active.
    ClubMember::factory()->count(2)->create([
        'organisation_id' => $this->club->id,
        'status' => ClubMemberStatus::Active,
        'expires_at' => now()->subMonth()->toDateString(),
    ]);

    ClubMember::factory()->applied()->create([
        'organisation_id' => $this->club->id,
    ]);

    Livewire::test(MembershipReports::class)
        ->call('statusBreakdown')
        ->assertReturned(fn (array $b): bool => $b[ClubMemberStatus::Active->value] === 3
            && $b[ClubMemberStatus::Lapsed->value] === 2
            && $b[ClubMemberStatus::Applied->value] === 1);
});

it('leaves expired-Active members out of the Active-by-category breakdown', function () {
    ClubMember::factory()->count(2)->active()->create([
        'organisation_id' => $this->club->id,
        'category' => ClubMemberCategory::Senior,
    ]);
    ClubMember::factory()->active()->create([
        'organisation_id' => $this->club->id,
        'category' => ClubMemberCategory::Junior,
    ]);

    // An expired-Active Senior must not pad the Senior count.
    ClubMember::factory()->create([
        'organisation_id' => $this->club->id,
        'status' => ClubMemberStatus::Active,
        'category' => ClubMemberCategory::Senior,
        'expires_at' => now()->subMonth()->toDateString(),
    ]);

    // Applied and Suspended members are not "active" either.
    ClubMember::factory()->applied()->create([
        'organisation_id' => $this->club->id,
        'category' => ClubMemberCategory::Senior,
    ]);
    ClubMember::factory()->create([
        'organisation_id' => $this->club->id,
        'status' => ClubMemberStatus::Suspended,
        'category' => ClubMemberCategory::Junior,
    ]);

    Livewire::test(MembershipReports::class)
        ->call('categoryBreakdown')
        ->assertReturned(fn (array $b): bool => ($b[ClubMemberCategory::Senior->value] ?? 0) === 2
            && ($b[ClubMemberCategory::Junior->value] ?? 0) === 1);
});

it('sums only paid-this-year invoices in the revenue tile', function () {
    $year = (int) CarbonImmutable::today()->year;
    $member = ClubMember::factory()->active()->create(['organisation_id' => $this->club->id]);

    MembershipInvoice::create([
        'organisation_id' => $this->club->id,
        'club_member_id' => $member->id,
        'period_start' => CarbonImmutable::create($year, 1, 1)->toDateString(),
        'period_end' => CarbonImmutable::create($year, 12, 31)->toDateString(),
        'amount_cents' => 60000,
        'status' => MembershipInvoiceStatus::Paid,
        'issued_at' => CarbonImmutable::create($year, 2, 1),
        'paid_at' => CarbonImmutable::create($year, 2, 15),
        'payment_method' => MembershipInvoicePaymentMethod::Eft,
    ]);

    // Prior-year paid invoice must not be counted.
    MembershipInvoice::create([
        'organisation_id' => $this->club->id,
        'club_member_id' => $member->id,
        'period_start' => CarbonImmutable::create($year - 1, 1, 1)->toDateString(),
        'period_end' => CarbonImmutable::create($year - 1, 12, 31)->toDateString(),
        'amount_cents' => 55000,
        'status' => MembershipInvoiceStatus::Paid,
        'issued_at' => CarbonImmutable::create($year - 1, 2, 1),
        'paid_at' => CarbonImmutable::create($year - 1, 2, 15),
        'payment_method' => MembershipInvoicePaymentMethod::Eft,
    ]);

    // Issued (unpaid) does not count toward revenue, but does count toward outstanding.
    $otherMember = ClubMember::factory()->active()->create(['organisation_id' => $this->club->id]);
    MembershipInvoice::create([
        'organisation_id' => $this->club->id,
        'club_member_id' => $otherMember->id,
        'period_start' => CarbonImmutable::create($year, 1, 1)->toDateString(),
        'period_end' => CarbonImmutable::create($year, 12, 31)->toDateString(),
        'amount_cents' => 20000,
        'status' => MembershipInvoiceStatus::Issued,
        'issued_at' => now(),
    ]);

    Livewire::test(MembershipReports::class)
        ->call('revenueCentsForYear')->assertReturned(60000)
        ->call('outstandingCount')->assertReturned(1);
});

it('streams a CSV with one row per paid invoice this year', function () {
    $year = (int) CarbonImmutable::today()->year;
    $member = ClubMember::factory()->active()->create([
        'organisation_id' => $this->club->id,
        'first_name' => 'Rebecca',
        'last_name' => 'Reporter',
        'category' => ClubMemberCategory::Senior,
    ]);

    MembershipInvoice::create([
        'organisation_id' => $this->club->id,
        'club_member_id' => $member->id,
        'period_start' => CarbonImmutable::create($year, 1, 1)->toDateString(),
        'period_end' => CarbonImmutable::create($year, 12, 31)->toDateString(),
        'amount_cents' => 60000,
        'status' => MembershipInvoiceStatus::Paid,
        'issued_at' => CarbonImmutable::create($year, 2, 1),
        'paid_at' => CarbonImmutable::create($year, 2, 15),
        'payment_method' => MembershipInvoicePaymentMethod::Eft,
    ]);

    $component = Livewire::test(MembershipReports::class);
    /** @var StreamedResponse $response */
    $response = $component->instance()->downloadRevenueCsv();

    ob_start();
    $response->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toContain('Rebecca Reporter')
        ->and($csv)->toContain('600.00')
        ->and(substr_count($csv, "\n"))->toBe(2); // header + 1 row
});
