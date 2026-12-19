<?php

use App\Enums\ListingStatus;
use App\Enums\MembershipStatus;
use App\Enums\OrganisationUserRole;
use App\Enums\Province;
use App\Filament\Desk\Resources\Organisations\Pages\EditOrganisation;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
    config()->set('coming-soon.enabled', false);
});

it('shows the street address on a club page when one is stored', function () {
    $club = Organisation::factory()->create([
        'status' => ListingStatus::Published,
        'address' => '1 Example Street, Suburb',
        'town' => 'Townsville',
        'province' => Province::Gauteng,
    ]);

    $this->get(route('clubs.show', $club->slug))
        ->assertOk()
        ->assertSee('1 Example Street, Suburb')
        ->assertSee('Townsville')
        ->assertSee('Gauteng')
        ->assertSee('Directions', false)
        ->assertSee('streetAddress', false);
});

it('falls back to town and province on a club page when no street address is stored', function () {
    $club = Organisation::factory()->create([
        'status' => ListingStatus::Published,
        'address' => null,
        'town' => 'Townsville',
        'province' => Province::Gauteng,
    ]);

    $this->get(route('clubs.show', $club->slug))
        ->assertOk()
        ->assertSee('Townsville')
        ->assertSee('Gauteng')
        ->assertDontSee('Directions');
});

it('lets a club admin save the street address from the desk', function () {
    $admin = User::factory()->create();
    $club = Organisation::factory()->clubPlan()->create([
        'address' => null,
        'town' => 'Townsville',
        'province' => Province::Gauteng,
    ]);

    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $admin->id,
        'role' => OrganisationUserRole::Admin->value,
        'status' => MembershipStatus::Approved->value,
        'granted_at' => now(),
        'approved_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(EditOrganisation::class, ['record' => $club->getRouteKey()])
        ->fillForm([
            'address' => '1 Example Street, Suburb',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($club->fresh()->address)->toBe('1 Example Street, Suburb');
});

it('includes the street address on the club detail API', function () {
    $club = Organisation::factory()->create([
        'status' => ListingStatus::Published,
        'address' => '1 Example Street, Suburb',
        'town' => 'Townsville',
        'province' => Province::Gauteng,
    ]);

    $this->getJson('/api/v1/organisations/'.$club->slug)
        ->assertOk()
        ->assertJsonPath('data.address', '1 Example Street, Suburb');
});
