<?php

use App\Enums\OrganisationUserRole;
use App\Enums\PayoutStatus;
use App\Filament\Desk\Resources\PayoutAccounts\OrganisationPayoutAccountResource;
use App\Filament\Desk\Resources\PayoutAccounts\Pages\CreateOrganisationPayoutAccount;
use App\Filament\Desk\Resources\PayoutAccounts\Pages\EditOrganisationPayoutAccount;
use App\Filament\Desk\Resources\PayoutAccounts\Pages\ListOrganisationPayoutAccounts;
use App\Models\Organisation;
use App\Models\OrganisationPayoutAccount;
use App\Models\OrganisationUser;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function attachPayoutRole(User $user, Organisation $organisation, OrganisationUserRole $role): void
{
    OrganisationUser::create([
        'organisation_id' => $organisation->id,
        'user_id' => $user->id,
        'role' => $role->value,
        'granted_at' => now(),
    ]);
}

beforeEach(function () {
    Filament::setCurrentPanel('desk');
});

it('shows the resource nav to an admin of a club', function () {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachPayoutRole($admin, $club, OrganisationUserRole::Admin);

    $this->actingAs($admin);

    expect(OrganisationPayoutAccountResource::canViewAny())->toBeTrue();
});

it('hides the resource nav from a match director without the admin role', function () {
    $club = Organisation::factory()->create();
    $md = User::factory()->matchDirector()->create();
    attachPayoutRole($md, $club, OrganisationUserRole::MatchDirector);

    $this->actingAs($md);

    expect(OrganisationPayoutAccountResource::canViewAny())->toBeFalse();
});

it('hides the resource nav from a club secretary', function () {
    $club = Organisation::factory()->create();
    $secretary = User::factory()->create();
    attachPayoutRole($secretary, $club, OrganisationUserRole::Secretary);

    $this->actingAs($secretary);

    expect(OrganisationPayoutAccountResource::canViewAny())->toBeFalse();
});

it('hides the resource nav from a plain shooter', function () {
    $shooter = User::factory()->create();

    $this->actingAs($shooter);

    expect(OrganisationPayoutAccountResource::canViewAny())->toBeFalse();
});

it('lets staff open the resource even without a club seat', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff);

    expect(OrganisationPayoutAccountResource::canViewAny())->toBeTrue();
});

it('scopes the list to payout accounts for clubs the admin runs', function () {
    $mine = Organisation::factory()->create();
    $theirs = Organisation::factory()->create();

    $admin = User::factory()->create();
    attachPayoutRole($admin, $mine, OrganisationUserRole::Admin);

    $visible = OrganisationPayoutAccount::factory()->create(['organisation_id' => $mine->id]);
    $hidden = OrganisationPayoutAccount::factory()->create(['organisation_id' => $theirs->id]);

    $this->actingAs($admin);

    Livewire::test(ListOrganisationPayoutAccounts::class)
        ->assertCanSeeTableRecords([$visible])
        ->assertCanNotSeeTableRecords([$hidden]);
});

it('refuses to let an admin create a second payout account for the same club', function () {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachPayoutRole($admin, $club, OrganisationUserRole::Admin);
    OrganisationPayoutAccount::factory()->create(['organisation_id' => $club->id]);

    $this->actingAs($admin);

    // No eligible clubs left → canCreate is false.
    expect(OrganisationPayoutAccountResource::canCreate())->toBeFalse();
});

it('starts a new payout account as Draft', function () {
    // BankDirectory hits Paystack in production; prime the 24-hour
    // cache so the form's bank select has valid options in tests.
    Cache::put('paystack:banks:zar:v1', [
        ['name' => 'ABSA Bank', 'code' => '632005', 'enabled_for_verification' => true, 'supported_types' => ['business']],
    ], now()->addHour());

    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachPayoutRole($admin, $club, OrganisationUserRole::Admin);

    $this->actingAs($admin);

    // Don't re-set account_type / document_type via fillForm — they
    // already have defaults in the schema, and the resource's
    // afterStateUpdated callback chokes when fillForm re-sends the
    // enum-cast value back through as an object.
    Livewire::test(CreateOrganisationPayoutAccount::class)
        ->fillForm([
            'organisation_id' => $club->id,
            'account_holder_name' => 'Club Treasurer',
            'bank_code' => '632005',
            'account_number' => '1234567890',
            'document_number' => '2012/123456/07',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $account = OrganisationPayoutAccount::query()->where('organisation_id', $club->id)->first();

    expect($account)->not->toBeNull()
        ->and($account->status)->toBe(PayoutStatus::Draft)
        ->and($account->account_last_four)->toBe('7890');
});

it('refuses to submit without the terms checkbox ticked', function () {
    Http::fake();

    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachPayoutRole($admin, $club, OrganisationUserRole::Admin);

    $account = OrganisationPayoutAccount::factory()->create([
        'organisation_id' => $club->id,
        'status' => PayoutStatus::Draft,
        'validation_verified' => true,
        'validation_message' => 'Verified.',
        'validation_checked_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(EditOrganisationPayoutAccount::class, ['record' => $account->getRouteKey()])
        ->callAction('submit', data: ['accept_payout_terms' => false])
        ->assertHasActionErrors(['accept_payout_terms']);

    expect($account->fresh()->status)->toBe(PayoutStatus::Draft)
        ->and($account->fresh()->paystack_subaccount_code)->toBeNull();
});

it('refuses to submit without validation passing even with terms ticked', function () {
    Http::fake();

    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachPayoutRole($admin, $club, OrganisationUserRole::Admin);

    $account = OrganisationPayoutAccount::factory()->create([
        'organisation_id' => $club->id,
        'status' => PayoutStatus::Draft,
        'validation_verified' => false,
    ]);

    $this->actingAs($admin);

    Livewire::test(EditOrganisationPayoutAccount::class, ['record' => $account->getRouteKey()])
        ->callAction('submit', data: ['accept_payout_terms' => true]);

    // The action short-circuits with a warning notification; the record
    // stays Draft and never reaches Paystack.
    expect($account->fresh()->status)->toBe(PayoutStatus::Draft)
        ->and($account->fresh()->paystack_subaccount_code)->toBeNull();
});

it('submits a validated account with terms ticked and moves it to pending approval', function () {
    Http::fake([
        'https://api.paystack.co/subaccount' => Http::response([
            'status' => true,
            'data' => [
                'subaccount_code' => 'ACCT_desk123',
                'is_verified' => true,
                'active' => true,
            ],
        ]),
    ]);

    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachPayoutRole($admin, $club, OrganisationUserRole::Admin);

    $account = OrganisationPayoutAccount::factory()->create([
        'organisation_id' => $club->id,
        'status' => PayoutStatus::Draft,
        'validation_verified' => true,
        'validation_message' => 'Verified.',
        'validation_checked_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(EditOrganisationPayoutAccount::class, ['record' => $account->getRouteKey()])
        ->callAction('submit', data: ['accept_payout_terms' => true])
        ->assertHasNoActionErrors();

    $fresh = $account->fresh();

    expect($fresh->status)->toBe(PayoutStatus::PendingApproval)
        ->and($fresh->paystack_subaccount_code)->toBe('ACCT_desk123')
        ->and($fresh->submitted_at)->not->toBeNull()
        ->and($fresh->terms_accepted_at)->not->toBeNull()
        ->and($fresh->terms_version)->toBe(config('paystack.terms_version'));

    expect($fresh->changes()->count())->toBe(1);
});

it('refuses a save on a locked record for a non-staff admin', function () {
    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachPayoutRole($admin, $club, OrganisationUserRole::Admin);

    $account = OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $club->id,
        'account_holder_name' => 'Original Name',
    ]);

    $this->actingAs($admin);

    Livewire::test(EditOrganisationPayoutAccount::class, ['record' => $account->getRouteKey()])
        ->fillForm(['account_holder_name' => 'Tampered Name'])
        ->call('save');

    expect($account->fresh()->account_holder_name)->toBe('Original Name');
});

it('serves the payout terms page with the current version string', function () {
    $response = $this->get(route('payout-terms'));

    $response->assertOk()
        ->assertSeeText((string) config('paystack.terms_version'));
});

it('lets staff force-submit an unvalidated account when the Paystack pre-check cannot run', function () {
    // Mirrors the "insufficient balance to perform account validation"
    // case, where Paystack returns a verification error but the
    // underlying bank account is fine. Staff tick the force-submit
    // checkbox and the submission still reaches /subaccount, which
    // does its own validation at creation time.
    Http::fake([
        'https://api.paystack.co/subaccount' => Http::response([
            'status' => true,
            'data' => [
                'subaccount_code' => 'ACCT_force123',
                'is_verified' => true,
                'active' => true,
            ],
        ]),
    ]);

    $staff = User::factory()->staff()->create();
    $club = Organisation::factory()->create();
    attachPayoutRole($staff, $club, OrganisationUserRole::Admin);

    $account = OrganisationPayoutAccount::factory()->create([
        'organisation_id' => $club->id,
        'status' => PayoutStatus::ValidationFailed,
        'validation_verified' => false,
        'validation_message' => 'You have insufficient balance to perform account validation.',
    ]);

    $this->actingAs($staff);

    Livewire::test(EditOrganisationPayoutAccount::class, ['record' => $account->getRouteKey()])
        ->callAction('submit', data: [
            'accept_payout_terms' => true,
            'force_submit' => true,
        ])
        ->assertHasNoActionErrors();

    $fresh = $account->fresh();

    expect($fresh->status)->toBe(PayoutStatus::PendingApproval)
        ->and($fresh->paystack_subaccount_code)->toBe('ACCT_force123');
});

it('still blocks a non-staff club admin from force-submitting without validation', function () {
    Http::fake();

    $admin = User::factory()->create(['is_staff' => false]);
    $club = Organisation::factory()->create();
    attachPayoutRole($admin, $club, OrganisationUserRole::Admin);

    $account = OrganisationPayoutAccount::factory()->create([
        'organisation_id' => $club->id,
        'status' => PayoutStatus::ValidationFailed,
        'validation_verified' => false,
    ]);

    $this->actingAs($admin);

    // A non-staff user never sees the force_submit field, and even
    // if they posted it directly the action ignores the flag unless
    // the actor is_staff.
    Livewire::test(EditOrganisationPayoutAccount::class, ['record' => $account->getRouteKey()])
        ->callAction('submit', data: [
            'accept_payout_terms' => true,
            'force_submit' => true,
        ]);

    expect($account->fresh()->status)->toBe(PayoutStatus::ValidationFailed)
        ->and($account->fresh()->paystack_subaccount_code)->toBeNull();
});

it('leaves the stored account number alone when the edit form submits with a blank account number', function () {
    // The encrypted account number is on the model's $hidden list, so
    // the form never re-shows it on edit. The field must therefore be
    // optional on edit and only overwrite the stored value when the
    // user actually types a new one — otherwise the draft record ends
    // up with a cleared account number the first time a club admin
    // tweaks the bank name or holder name.
    Cache::put('paystack:banks:zar:v1', [
        ['name' => 'ABSA Bank', 'code' => '632005', 'enabled_for_verification' => true, 'supported_types' => ['business']],
    ], now()->addHour());

    $club = Organisation::factory()->create();
    $admin = User::factory()->create();
    attachPayoutRole($admin, $club, OrganisationUserRole::Admin);

    $account = OrganisationPayoutAccount::factory()->create([
        'organisation_id' => $club->id,
        'status' => PayoutStatus::Draft,
        'account_holder_name' => 'Original Holder',
        'bank_code' => '632005',
        'bank_name' => 'ABSA Bank',
        'account_number' => '6212340817',
    ]);

    $this->actingAs($admin);

    Livewire::test(EditOrganisationPayoutAccount::class, ['record' => $account->getRouteKey()])
        ->fillForm([
            'account_holder_name' => 'Renamed Holder',
            'account_number' => '',
            'document_number' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $fresh = $account->fresh();

    expect($fresh->account_holder_name)->toBe('Renamed Holder')
        ->and($fresh->account_number)->toBe('6212340817')
        ->and($fresh->account_last_four)->toBe('0817');
});
