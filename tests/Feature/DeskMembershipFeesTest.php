<?php

use App\Enums\ClubMemberCategory;
use App\Enums\MembershipStatus;
use App\Enums\OrganisationUserRole;
use App\Filament\Desk\Resources\Organisations\Pages\EditOrganisation;
use App\Models\Organisation;
use App\Models\OrganisationMembershipFee;
use App\Models\OrganisationUser;
use App\Models\User;
use Livewire\Livewire;

/**
 * The fees repeater stores cents in the DB but talks to a secretary
 * in rand. These tests pin the two-way conversion so a future form
 * edit cannot regress the field back to raw-cents input, which would
 * silently bill members 1/100th of what the secretary meant to charge.
 */
beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->club = Organisation::factory()->clubPlan()->create();

    OrganisationUser::create([
        'organisation_id' => $this->club->id,
        'user_id' => $this->admin->id,
        'role' => OrganisationUserRole::Admin->value,
        'status' => MembershipStatus::Approved->value,
        'granted_at' => now(),
        'approved_at' => now(),
    ]);

    $this->actingAs($this->admin);
});

it('loads stored cents into the form as rand with two decimals', function () {
    OrganisationMembershipFee::create([
        'organisation_id' => $this->club->id,
        'category' => ClubMemberCategory::Senior,
        'amount_cents' => 60000,
        'active' => true,
    ]);

    Livewire::test(EditOrganisation::class, ['record' => $this->club->getRouteKey()])
        ->assertFormSet(fn (array $state): bool => ($state['membershipFees'][0]['amount_cents'] ?? null) === '600.00');
});

it('converts a whole-rand input back to cents on save', function () {
    OrganisationMembershipFee::create([
        'organisation_id' => $this->club->id,
        'category' => ClubMemberCategory::Senior,
        'amount_cents' => 10000,
        'active' => true,
    ]);

    Livewire::test(EditOrganisation::class, ['record' => $this->club->getRouteKey()])
        ->fillForm([
            'membershipFees' => [
                [
                    'category' => ClubMemberCategory::Senior->value,
                    'amount_cents' => '250',
                    'active' => true,
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    // Query by category rather than via a stale model: the Repeater
    // syncs the relationship on save, which may purge+reinsert the
    // original row and nulls out any model captured before `save`.
    expect(storedCents($this->club, ClubMemberCategory::Senior))->toBe(25000);
});

it('converts decimal rand input back to cents on save', function () {
    OrganisationMembershipFee::create([
        'organisation_id' => $this->club->id,
        'category' => ClubMemberCategory::Junior,
        'amount_cents' => 10000,
        'active' => true,
    ]);

    Livewire::test(EditOrganisation::class, ['record' => $this->club->getRouteKey()])
        ->fillForm([
            'membershipFees' => [
                [
                    'category' => ClubMemberCategory::Junior->value,
                    'amount_cents' => '250.50',
                    'active' => true,
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(storedCents($this->club, ClubMemberCategory::Junior))->toBe(25050);
});

it('round-trips without drifting a single cent', function () {
    OrganisationMembershipFee::create([
        'organisation_id' => $this->club->id,
        'category' => ClubMemberCategory::Senior,
        'amount_cents' => 60050,
        'active' => true,
    ]);

    Livewire::test(EditOrganisation::class, ['record' => $this->club->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(storedCents($this->club, ClubMemberCategory::Senior))->toBe(60050);
});

function storedCents(Organisation $club, ClubMemberCategory $category): ?int
{
    $value = OrganisationMembershipFee::query()
        ->where('organisation_id', $club->id)
        ->where('category', $category->value)
        ->value('amount_cents');

    return $value === null ? null : (int) $value;
}
