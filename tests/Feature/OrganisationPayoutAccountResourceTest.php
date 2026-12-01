<?php

use App\Enums\PayoutStatus;
use App\Filament\Resources\PayoutAccounts\OrganisationPayoutAccountResource;
use App\Models\Organisation;
use App\Models\OrganisationPayoutAccount;
use App\Models\User;
use App\Services\Paystack\SubaccountEnroller;
use Illuminate\Support\Facades\Http;

it('redirects non-staff away from the admin payout accounts list', function () {
    $user = User::factory()->create(['is_staff' => false]);

    // Admin panel's canAccessPanel() is false for non-staff, so Filament
    // redirects back to login rather than returning a raw 403.
    $this->actingAs($user)
        ->get(OrganisationPayoutAccountResource::getUrl('index'))
        ->assertRedirect();
});

it('lets staff open the admin payout accounts list', function () {
    $staff = User::factory()->create(['is_staff' => true]);

    $this->actingAs($staff)
        ->get(OrganisationPayoutAccountResource::getUrl('index'))
        ->assertOk();
});

it('walks an account from draft through validation, submission and approval', function () {
    Http::fake([
        'https://api.paystack.co/bank/validate' => Http::response([
            'status' => true,
            'message' => 'Account verified.',
            'data' => [
                'verified' => true,
                'verificationMessage' => 'Account verified.',
                'accountAcceptsDebits' => true,
                'accountAcceptsCredits' => true,
                'accountHolderMatch' => true,
            ],
        ]),
        'https://api.paystack.co/subaccount' => Http::response([
            'status' => true,
            'data' => [
                'subaccount_code' => 'ACCT_abc123',
                'is_verified' => true,
                'active' => true,
            ],
        ]),
    ]);

    $organisation = Organisation::factory()->create();
    $staff = User::factory()->create(['is_staff' => true]);

    $account = OrganisationPayoutAccount::factory()->create([
        'organisation_id' => $organisation->id,
        'status' => PayoutStatus::Draft,
    ]);

    $enroller = app(SubaccountEnroller::class);

    // 1. Validate — Paystack confirms the account.
    $validated = $enroller->validate($account);

    expect($validated->validation_verified)->toBeTrue()
        ->and($validated->status)->toBe(PayoutStatus::Draft);

    // 2. Submit — Paystack returns a subaccount code; row goes to PendingApproval.
    $submitted = $enroller->submit($validated, $staff);

    expect($submitted->paystack_subaccount_code)->toBe('ACCT_abc123')
        ->and($submitted->status)->toBe(PayoutStatus::PendingApproval)
        ->and($submitted->submitted_at)->not->toBeNull();

    expect($organisation->fresh()->acceptsOnlineMatchPayments())->toBeFalse();

    // 3. Approve — staff user marks it Active; online match payments go live.
    $approved = $enroller->approve($submitted, $staff);

    expect($approved->status)->toBe(PayoutStatus::Active)
        ->and($approved->approved_by)->toBe($staff->id)
        ->and($approved->approved_at)->not->toBeNull()
        ->and($approved->acceptsOnlinePayments())->toBeTrue();

    expect($organisation->fresh()->acceptsOnlineMatchPayments())->toBeTrue();
});

it('moves a draft record to ValidationFailed when the bank rejects it', function () {
    Http::fake([
        'https://api.paystack.co/bank/validate' => Http::response([
            'status' => true,
            'message' => 'Could not verify account.',
            'data' => [
                'verified' => false,
                'verificationMessage' => 'Account holder name does not match.',
                'accountHolderMatch' => false,
            ],
        ]),
    ]);

    $account = OrganisationPayoutAccount::factory()->create([
        'status' => PayoutStatus::Draft,
    ]);

    $result = app(SubaccountEnroller::class)->validate($account);

    expect($result->validation_verified)->toBeFalse()
        ->and($result->status)->toBe(PayoutStatus::ValidationFailed)
        ->and($result->validation_message)->toBe('Account holder name does not match.');
});

it('can suspend and resume an active account', function () {
    $staff = User::factory()->create(['is_staff' => true]);
    $account = OrganisationPayoutAccount::factory()->active()->create();

    $suspended = app(SubaccountEnroller::class)->suspend($account, $staff, reason: 'Fraud review');
    expect($suspended->status)->toBe(PayoutStatus::Suspended)
        ->and($suspended->acceptsOnlinePayments())->toBeFalse();

    $resumed = app(SubaccountEnroller::class)->resume($suspended, $staff);
    expect($resumed->status)->toBe(PayoutStatus::Active)
        ->and($resumed->acceptsOnlinePayments())->toBeTrue();
});
