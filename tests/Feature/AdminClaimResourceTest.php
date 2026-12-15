<?php

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Enums\OrganisationUserRole;
use App\Filament\Resources\Claims\Pages\EditClaim;
use App\Filament\Resources\Claims\Pages\ListClaims;
use App\Models\Claim;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
 * Regression suite for the admin Claim resource. Earlier the Edit form
 * exposed `status`, `reviewed_by`, and `reviewed_at` as real inputs,
 * so staff could flip a pending claim to "approved" by editing the
 * form instead of clicking the Approve action. That skipped
 * {@see App\Models\Claim::approve()}, leaving the claimant without
 * the `organisation_user` pivot row, without `claimed_by` on the
 * organisation, and without `is_match_director`, so the claimed club
 * never appeared under "My clubs" on the desk. All of those fields
 * are now read-only on the form.
 */

function pendingOrganisationClaim(): Claim
{
    $organisation = Organisation::factory()->create([
        'claimed_by' => null,
        'status' => ListingStatus::Published,
    ]);

    return Claim::query()->create([
        'claimable_type' => 'organisation',
        'claimable_id' => $organisation->id,
        'user_id' => User::factory()->create(['is_match_director' => false])->id,
        'evidence' => 'I am the club secretary.',
        'status' => ClaimStatus::Pending,
    ]);
}

it('does not expose status, reviewed_by or reviewed_at as editable form fields', function () {
    $this->actingAs(User::factory()->staff()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $claim = pendingOrganisationClaim();

    Livewire::test(EditClaim::class, ['record' => $claim->getRouteKey()])
        ->assertFormFieldDoesNotExist('status')
        ->assertFormFieldDoesNotExist('reviewed_by')
        ->assertFormFieldDoesNotExist('reviewed_at')
        ->assertFormFieldDoesNotExist('user_id')
        ->assertFormFieldDoesNotExist('evidence');
});

it('saving the edit form never flips status or grants desk access', function () {
    $this->actingAs(User::factory()->staff()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $claim = pendingOrganisationClaim();

    Livewire::test(EditClaim::class, ['record' => $claim->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($claim->fresh()->status)->toBe(ClaimStatus::Pending);

    $pivot = OrganisationUser::query()
        ->where('organisation_id', $claim->claimable_id)
        ->where('user_id', $claim->user_id)
        ->first();

    expect($pivot)->toBeNull()
        ->and(Organisation::find($claim->claimable_id)->claimed_by)->toBeNull()
        ->and(User::find($claim->user_id)->is_match_director)->toBeFalse();
});

it('clicking the Approve row action creates the pivot and opens desk access', function () {
    $staff = User::factory()->staff()->create();
    $this->actingAs($staff);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $claim = pendingOrganisationClaim();

    Livewire::test(ListClaims::class)
        ->callTableAction(
            'approve',
            $claim->getKey(),
            data: ['role' => OrganisationUserRole::Admin->value],
        )
        ->assertHasNoTableActionErrors();

    $pivot = OrganisationUser::query()
        ->where('organisation_id', $claim->claimable_id)
        ->where('user_id', $claim->user_id)
        ->first();

    expect($claim->fresh()->status)->toBe(ClaimStatus::Approved)
        ->and($pivot)->not->toBeNull()
        ->and($pivot->role)->toBe(OrganisationUserRole::Admin)
        ->and(Organisation::find($claim->claimable_id)->claimed_by)->toBe($claim->user_id)
        ->and(User::find($claim->user_id)->is_match_director)->toBeTrue();
});
