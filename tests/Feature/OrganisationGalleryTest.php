<?php

use App\Enums\ListingStatus;
use App\Enums\MembershipStatus;
use App\Enums\OrganisationUserRole;
use App\Filament\Desk\Resources\Organisations\Pages\EditOrganisation;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
    config()->set('coming-soon.enabled', false);
});

it('exposes imageUrls() for each stored path on the media disk', function (): void {
    Storage::fake('media');

    $club = Organisation::factory()->create([
        'image_paths' => [
            'organisation-photos/one.jpg',
            'organisation-photos/two.jpg',
        ],
    ]);

    $urls = $club->imageUrls();

    expect($urls)->toHaveCount(2)
        ->and($urls[0])->toBe(Storage::disk('media')->url('organisation-photos/one.jpg'))
        ->and($urls[1])->toBe(Storage::disk('media')->url('organisation-photos/two.jpg'));
});

it('skips blanks and non-string entries in image_paths', function (): void {
    Storage::fake('media');

    $club = Organisation::factory()->create([
        'image_paths' => ['organisation-photos/kept.jpg', '', null],
    ]);

    expect($club->imageUrls())->toHaveCount(1);
});

it('uses the club first photo as the public club page hero and renders the rest as a gallery', function (): void {
    Storage::fake('media');

    $club = Organisation::factory()->create([
        'status' => ListingStatus::Published,
        'image_paths' => [
            'organisation-photos/hero.jpg',
            'organisation-photos/two.jpg',
            'organisation-photos/three.jpg',
        ],
    ]);

    $heroUrl = Storage::disk('media')->url('organisation-photos/hero.jpg');
    $twoUrl = Storage::disk('media')->url('organisation-photos/two.jpg');
    $threeUrl = Storage::disk('media')->url('organisation-photos/three.jpg');

    $response = $this->get(route('clubs.show', $club->slug))->assertOk();

    // The first photo wins as the hero poster.
    $response->assertSee('class="page-hero-poster" src="'.e($heroUrl).'"', false);
    // Photos 2+ appear in the gallery with their alt-text numbering.
    $response->assertSee('At the club');
    $response->assertSee($twoUrl);
    $response->assertSee('Photo 2 of '.$club->name, false);
    $response->assertSee($threeUrl);
    $response->assertSee('Photo 3 of '.$club->name, false);
});

it('hides the gallery section entirely when there is at most one photo', function (): void {
    Storage::fake('media');

    $club = Organisation::factory()->create([
        'status' => ListingStatus::Published,
        'image_paths' => ['organisation-photos/only.jpg'],
    ]);

    $this->get(route('clubs.show', $club->slug))
        ->assertOk()
        ->assertDontSee('At the club')
        ->assertSee(Storage::disk('media')->url('organisation-photos/only.jpg'));
});

it('lets a club admin upload up to five photos from the desk', function (): void {
    Storage::fake('media');

    $admin = User::factory()->create();
    $club = Organisation::factory()->clubPlan()->create();

    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $admin->id,
        'role' => OrganisationUserRole::Admin->value,
        'status' => MembershipStatus::Approved->value,
        'granted_at' => now(),
        'approved_at' => now(),
    ]);

    $this->actingAs($admin);

    $files = collect(range(1, 5))
        ->map(fn (int $i): UploadedFile => UploadedFile::fake()->image("photo-{$i}.jpg", 800, 600))
        ->all();

    Livewire::test(EditOrganisation::class, ['record' => $club->getRouteKey()])
        ->fillForm(['image_paths' => $files])
        ->call('save')
        ->assertHasNoFormErrors();

    $saved = $club->fresh()->image_paths;

    expect($saved)->toBeArray()->toHaveCount(5);

    foreach ($saved as $path) {
        Storage::disk('media')->assertExists($path);
    }
});

it('refuses a sixth photo from the desk', function (): void {
    Storage::fake('media');

    $admin = User::factory()->create();
    $club = Organisation::factory()->clubPlan()->create();

    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $admin->id,
        'role' => OrganisationUserRole::Admin->value,
        'status' => MembershipStatus::Approved->value,
        'granted_at' => now(),
        'approved_at' => now(),
    ]);

    $this->actingAs($admin);

    $files = collect(range(1, 6))
        ->map(fn (int $i): UploadedFile => UploadedFile::fake()->image("photo-{$i}.jpg", 800, 600))
        ->all();

    Livewire::test(EditOrganisation::class, ['record' => $club->getRouteKey()])
        ->fillForm(['image_paths' => $files])
        ->call('save')
        ->assertHasFormErrors(['image_paths']);
});
