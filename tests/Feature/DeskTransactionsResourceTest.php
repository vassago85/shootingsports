<?php

use App\Enums\MembershipStatus;
use App\Enums\OrganisationUserRole;
use App\Enums\PaymentStatus;
use App\Filament\Desk\Resources\Transactions\Pages\ListTransactions;
use App\Filament\Desk\Resources\Transactions\TransactionResource;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\Payment;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

function attachAdmin(User $user, Organisation $club): void
{
    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $user->id,
        'role' => OrganisationUserRole::Admin->value,
        'status' => MembershipStatus::Approved->value,
        'granted_at' => now(),
        'approved_at' => now(),
    ]);
}

function makePayment(Organisation $club, array $overrides = []): Payment
{
    $event = Event::factory()->create(['host_organisation_id' => $club->id]);
    $entry = EventEntry::factory()->create(['event_id' => $event->id]);

    return Payment::factory()->create(array_merge([
        'organisation_id' => $club->id,
        'event_entry_id' => $entry->id,
        'status' => PaymentStatus::Paid,
        'paid_at' => now()->subDay(),
        'gross_amount_cents' => 15000,
        'platform_fee_cents' => 300,
        'vat_on_fee_cents' => 45,
        'paystack_fee_cents' => 500,
        'club_share_cents' => 14155,
    ], $overrides));
}

beforeEach(function (): void {
    $this->withoutVite();
    Filament::setCurrentPanel('desk');
});

// ---------- Access gates ----------------------------------------

it('exposes the Transactions nav to a club admin', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachAdmin($admin, $club);

    $this->actingAs($admin);

    expect(TransactionResource::canViewAny())->toBeTrue()
        ->and(TransactionResource::shouldRegisterNavigation())->toBeTrue();
});

it('hides the Transactions nav from a club match director (without admin role)', function (): void {
    $club = Organisation::factory()->create();
    $md = User::factory()->matchDirector()->create();

    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $md->id,
        'role' => OrganisationUserRole::MatchDirector->value,
        'status' => MembershipStatus::Approved->value,
        'granted_at' => now(),
        'approved_at' => now(),
    ]);

    $this->actingAs($md);

    expect(TransactionResource::canViewAny())->toBeFalse();
});

it('hides the Transactions nav from a club secretary', function (): void {
    $club = Organisation::factory()->create();
    $secretary = User::factory()->create();

    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $secretary->id,
        'role' => OrganisationUserRole::Secretary->value,
        'status' => MembershipStatus::Approved->value,
        'granted_at' => now(),
        'approved_at' => now(),
    ]);

    $this->actingAs($secretary);

    expect(TransactionResource::canViewAny())->toBeFalse();
});

it('hides the Transactions nav from a plain shooter', function (): void {
    $shooter = User::factory()->create();

    $this->actingAs($shooter);

    expect(TransactionResource::canViewAny())->toBeFalse();
});

it('exposes the Transactions nav to staff even without a club seat', function (): void {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff);

    expect(TransactionResource::canViewAny())->toBeTrue();
});

// ---------- Scoping ---------------------------------------------

it('scopes the list to payments on clubs the admin runs', function (): void {
    $mine = Organisation::factory()->create();
    $theirs = Organisation::factory()->create();

    $admin = User::factory()->create();
    attachAdmin($admin, $mine);

    $visible = makePayment($mine);
    $hidden = makePayment($theirs);

    $this->actingAs($admin);

    Livewire::test(ListTransactions::class)
        ->assertCanSeeTableRecords([$visible])
        ->assertCanNotSeeTableRecords([$hidden]);
});

it('lets staff see every payment regardless of club seat', function (): void {
    $staff = User::factory()->staff()->create();
    $clubA = Organisation::factory()->create();
    $clubB = Organisation::factory()->create();

    $one = makePayment($clubA);
    $two = makePayment($clubB);

    $this->actingAs($staff);

    Livewire::test(ListTransactions::class)
        ->assertCanSeeTableRecords([$one, $two]);
});

it('returns zero rows for anyone else who deep-links to the resource', function (): void {
    $shooter = User::factory()->create();

    $this->actingAs($shooter);

    // Nothing visible, but the query itself is safe (never leaks).
    expect(TransactionResource::getEloquentQuery()->count())->toBe(0);
});

// ---------- Rendering ------------------------------------------

it('renders the payment breakdown in rand with the cents helper', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachAdmin($admin, $club);

    makePayment($club, [
        'gross_amount_cents' => 60000,  // R600.00
        'platform_fee_cents' => 1200,   // R12.00
        'vat_on_fee_cents' => 180,      // R1.80
        'paystack_fee_cents' => 2000,   // R20.00
        'club_share_cents' => 56620,    // R566.20
    ]);

    $this->actingAs($admin);

    // Default columns (paid date, event + shooter, gross, net, status)
    // are visible without any toggle. The platform fee column is
    // toggleable and hidden by default on narrow screens, so we only
    // assert the always-on amounts here.
    Livewire::test(ListTransactions::class)
        ->assertSee('R600.00')
        ->assertSee('R566.20');
});

// ---------- Filtering ------------------------------------------

it('filters by status', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachAdmin($admin, $club);

    $paid = makePayment($club, ['status' => PaymentStatus::Paid]);
    $failed = makePayment($club, ['status' => PaymentStatus::Failed, 'paid_at' => null]);

    $this->actingAs($admin);

    Livewire::test(ListTransactions::class)
        ->filterTable('status', [PaymentStatus::Paid->value])
        ->assertCanSeeTableRecords([$paid])
        ->assertCanNotSeeTableRecords([$failed]);
});

it('filters by paid_between date range', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachAdmin($admin, $club);

    $recent = makePayment($club, ['paid_at' => now()->subDays(2)]);
    $older = makePayment($club, ['paid_at' => now()->subDays(40)]);

    $this->actingAs($admin);

    Livewire::test(ListTransactions::class)
        ->filterTable('paid_between', [
            'from' => now()->subDays(10)->toDateString(),
            'to' => now()->toDateString(),
        ])
        ->assertCanSeeTableRecords([$recent])
        ->assertCanNotSeeTableRecords([$older]);
});

// ---------- View action ----------------------------------------

it('renders the event title and shooter in the list row', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachAdmin($admin, $club);

    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'title' => 'Breakdown Shoot',
    ]);
    $shooter = User::factory()->create(['name' => 'Sam Shooter']);
    $entry = EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
    ]);
    Payment::factory()->create([
        'organisation_id' => $club->id,
        'event_entry_id' => $entry->id,
        'status' => PaymentStatus::Paid,
        'paid_at' => now()->subDay(),
    ]);

    $this->actingAs($admin);

    Livewire::test(ListTransactions::class)
        ->assertSee('Breakdown Shoot')
        ->assertSee('Sam Shooter');
});

it('mounts the view action without blowing up', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachAdmin($admin, $club);

    $payment = makePayment($club);

    $this->actingAs($admin);

    // Smoke test — the infolist modal lives in a lazy slot so assertSee
    // can't catch its content, but a mount failure is a very loud
    // regression and the component does assert OK.
    Livewire::test(ListTransactions::class)
        ->mountAction(['view'], arguments: ['recordKey' => $payment->getKey()])
        ->assertHasNoErrors()
        ->assertOk();
});

// ---------- Can't create / edit / delete ----------------------

it('refuses creates and edits and deletes everywhere', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachAdmin($admin, $club);
    $payment = makePayment($club);

    $this->actingAs($admin);

    expect(TransactionResource::canCreate())->toBeFalse()
        ->and(TransactionResource::canEdit($payment))->toBeFalse()
        ->and(TransactionResource::canDelete($payment))->toBeFalse();
});

// ---------- Eager-loading --------------------------------------

it('eager-loads event entry, event, shooter and organisation to avoid N+1', function (): void {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachAdmin($admin, $club);

    // Ten rows — enough that N+1 would blow out.
    for ($i = 0; $i < 10; $i++) {
        makePayment($club);
    }

    $this->actingAs($admin);

    DB::enableQueryLog();
    DB::flushQueryLog();

    Livewire::test(ListTransactions::class)->assertOk();

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Ten rows renders with a small fixed number of queries thanks to
    // the with() on the index query. We allow a generous ceiling to
    // stay resilient across Filament version bumps — the point is
    // "constant", not "exactly N".
    expect($queryCount)->toBeLessThan(25);
});
