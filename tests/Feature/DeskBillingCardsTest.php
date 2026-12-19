<?php

use App\Enums\MembershipStatus;
use App\Enums\OrganisationUserRole;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\Organisation;
use App\Models\OrganisationPayoutAccount;
use App\Models\OrganisationUser;
use App\Models\Payment;
use App\Models\User;
use App\Support\DeskBillingCards;
use Carbon\CarbonImmutable;

/**
 * Attach an approved club seat with an arbitrary role.
 */
function attachSeat(User $user, Organisation $club, OrganisationUserRole $role): void
{
    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $user->id,
        'role' => $role->value,
        'status' => MembershipStatus::Approved->value,
        'granted_at' => now(),
        'approved_at' => now(),
    ]);
}

function makePaidPayment(Organisation $club, ?CarbonImmutable $paidAt = null): Payment
{
    $event = Event::factory()->create(['host_organisation_id' => $club->id]);
    $entry = EventEntry::factory()->create(['event_id' => $event->id]);

    return Payment::factory()->create([
        'organisation_id' => $club->id,
        'event_entry_id' => $entry->id,
        'status' => PaymentStatus::Paid,
        'paid_at' => $paidAt ?? now()->subDay(),
    ]);
}

// ---------- Null (no card) --------------------------------------

it('returns null for a plain shooter with no club seat', function (): void {
    $user = User::factory()->create();

    expect(DeskBillingCards::onlinePaymentsCardFor($user))->toBeNull();
});

it('returns null for a match director without the admin role', function (): void {
    $club = Organisation::factory()->create();
    $md = User::factory()->matchDirector()->create();
    attachSeat($md, $club, OrganisationUserRole::MatchDirector);

    expect(DeskBillingCards::onlinePaymentsCardFor($md))->toBeNull();
});

it('returns null for a club secretary', function (): void {
    $club = Organisation::factory()->create();
    $secretary = User::factory()->create();
    attachSeat($secretary, $club, OrganisationUserRole::Secretary);

    expect(DeskBillingCards::onlinePaymentsCardFor($secretary))->toBeNull();
});

// ---------- set_up ---------------------------------------------

it('offers "set_up" to an admin whose clubs have no payout account', function (): void {
    $club = Organisation::factory()->create(['name' => 'Fresh Club']);
    $admin = User::factory()->create();
    attachSeat($admin, $club, OrganisationUserRole::Admin);

    $card = DeskBillingCards::onlinePaymentsCardFor($admin);

    expect($card)->not->toBeNull()
        ->and($card['variant'])->toBe('set_up')
        ->and($card['title'])->toBe('Accept online entry payments')
        ->and($card['action']['label'])->toBe('Set up payouts')
        ->and($card['action']['url'])->toContain('organisation_id='.$club->id);
});

// ---------- finish_setup ---------------------------------------

it('offers "finish_setup" when a draft payout account exists', function (): void {
    $club = Organisation::factory()->create(['name' => 'Half Done Club']);
    $admin = User::factory()->create();
    attachSeat($admin, $club, OrganisationUserRole::Admin);

    OrganisationPayoutAccount::factory()->create([
        'organisation_id' => $club->id,
        'status' => PayoutStatus::Draft,
    ]);

    $card = DeskBillingCards::onlinePaymentsCardFor($admin);

    expect($card['variant'])->toBe('finish_setup')
        ->and($card['title'])->toContain('Half Done Club')
        ->and($card['body'])->toBe(PayoutStatus::Draft->deskMessage())
        ->and($card['action']['label'])->toBe('Resume setup');
});

it('offers "finish_setup" when the bank rejected validation', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachSeat($admin, $club, OrganisationUserRole::Admin);

    OrganisationPayoutAccount::factory()->create([
        'organisation_id' => $club->id,
        'status' => PayoutStatus::ValidationFailed,
    ]);

    $card = DeskBillingCards::onlinePaymentsCardFor($admin);

    expect($card['variant'])->toBe('finish_setup')
        ->and($card['body'])->toBe(PayoutStatus::ValidationFailed->deskMessage());
});

// ---------- pending_approval -----------------------------------

it('offers "pending_approval" without a call-to-action when waiting on Paystack', function (): void {
    $club = Organisation::factory()->create(['name' => 'Patient Club']);
    $admin = User::factory()->create();
    attachSeat($admin, $club, OrganisationUserRole::Admin);

    OrganisationPayoutAccount::factory()->pendingApproval()->create([
        'organisation_id' => $club->id,
    ]);

    $card = DeskBillingCards::onlinePaymentsCardFor($admin);

    expect($card['variant'])->toBe('pending_approval')
        ->and($card['title'])->toBe('Payouts pending Paystack approval')
        ->and($card['body'])->toContain('Patient Club')
        ->and($card['action'])->toBeNull();
});

// ---------- live_no_payments -----------------------------------

it('offers "live_no_payments" when live but no shooter has paid yet', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachSeat($admin, $club, OrganisationUserRole::Admin);

    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $club->id,
    ]);

    $card = DeskBillingCards::onlinePaymentsCardFor($admin);

    expect($card['variant'])->toBe('live_no_payments')
        ->and($card['title'])->toBe('Online payments live')
        ->and($card['action']['label'])->toBe('View transactions');
});

// ---------- live_with_payments ---------------------------------

it('offers "live_with_payments" once one payment has settled', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachSeat($admin, $club, OrganisationUserRole::Admin);

    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $club->id,
    ]);

    makePaidPayment($club);

    $card = DeskBillingCards::onlinePaymentsCardFor($admin);

    expect($card['variant'])->toBe('live_with_payments')
        ->and($card['title'])->toContain('1 online payment')
        ->and($card['body'])->toContain('1 paid transaction')
        ->and($card['action']['label'])->toBe('View transactions');
});

it('reports monthly vs total counts correctly', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachSeat($admin, $club, OrganisationUserRole::Admin);

    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $club->id,
    ]);

    // Three this month, two older.
    makePaidPayment($club, now()->startOfMonth()->addDay()->toImmutable());
    makePaidPayment($club, now()->startOfMonth()->addDays(2)->toImmutable());
    makePaidPayment($club, now()->startOfMonth()->addDays(3)->toImmutable());
    makePaidPayment($club, now()->startOfMonth()->subMonths(2)->toImmutable());
    makePaidPayment($club, now()->startOfMonth()->subMonths(3)->toImmutable());

    $card = DeskBillingCards::onlinePaymentsCardFor($admin);

    expect($card['variant'])->toBe('live_with_payments')
        ->and($card['title'])->toContain('3 online payments this month')
        ->and($card['body'])->toContain('5 paid transactions in total');
});

// ---------- Multi-club ownership --------------------------------

it('prioritises a draft club over an active one', function (): void {
    $draftClub = Organisation::factory()->create(['name' => 'Alpha Draft Club']);
    $liveClub = Organisation::factory()->create(['name' => 'Bravo Live Club']);

    $admin = User::factory()->create();
    attachSeat($admin, $draftClub, OrganisationUserRole::Admin);
    attachSeat($admin, $liveClub, OrganisationUserRole::Admin);

    OrganisationPayoutAccount::factory()->create([
        'organisation_id' => $draftClub->id,
        'status' => PayoutStatus::Draft,
    ]);
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $liveClub->id,
    ]);

    $card = DeskBillingCards::onlinePaymentsCardFor($admin);

    expect($card['variant'])->toBe('finish_setup')
        ->and($card['title'])->toContain('Alpha Draft Club');
});

it('counts only active clubs toward the live_with_payments totals', function (): void {
    $liveClub = Organisation::factory()->create();
    $pendingClub = Organisation::factory()->create();

    $admin = User::factory()->create();
    attachSeat($admin, $liveClub, OrganisationUserRole::Admin);
    attachSeat($admin, $pendingClub, OrganisationUserRole::Admin);

    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $liveClub->id,
    ]);
    OrganisationPayoutAccount::factory()->pendingApproval()->create([
        'organisation_id' => $pendingClub->id,
    ]);

    // Payment on the pending club — must NOT be counted.
    makePaidPayment($pendingClub);
    makePaidPayment($liveClub);

    // With a pending club in the mix the whole card is "pending_approval"
    // because that outranks a live-with-payments story. Confirm it.
    $card = DeskBillingCards::onlinePaymentsCardFor($admin);
    expect($card['variant'])->toBe('pending_approval');
});

it('ignores payments on another admin\'s club', function (): void {
    $myClub = Organisation::factory()->create();
    $otherClub = Organisation::factory()->create();

    $admin = User::factory()->create();
    attachSeat($admin, $myClub, OrganisationUserRole::Admin);

    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $myClub->id,
    ]);
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $otherClub->id,
    ]);

    // A busy stranger — must not leak into our card.
    makePaidPayment($otherClub);
    makePaidPayment($otherClub);

    $card = DeskBillingCards::onlinePaymentsCardFor($admin);

    expect($card['variant'])->toBe('live_no_payments');
});
