<?php

use App\Enums\MembershipStatus;
use App\Enums\OrganisationUserRole;
use App\Enums\Plan;
use App\Livewire\Settings\Account;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
    config()->set('coming-soon.enabled', false);
});

it('redirects a guest from /me/settings to sign in', function () {
    $this->get('/me/settings')->assertRedirect(route('login'));
});

it('renders the account form, plan card and Log out on /me/settings', function () {
    $this->actingAs(User::factory()->create())
        ->get('/me/settings')
        ->assertOk()
        ->assertSee('Account')
        ->assertSee('Change password')
        ->assertSee('id="plan"', escape: false)
        ->assertSee('Log out')
        ->assertSee('aria-label="My account"', escape: false);
});

it('saves a name change without touching email verification', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    Livewire::actingAs($user)
        ->test(Account::class)
        ->set('name', 'Renamed Shooter')
        ->call('saveProfile')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('Renamed Shooter')
        ->and($user->email_verified_at)->not->toBeNull();
});

it('clears verification and sends a fresh link when the email changes', function () {
    Notification::fake();
    $user = User::factory()->create(['email_verified_at' => now()]);

    Livewire::actingAs($user)
        ->test(Account::class)
        ->set('email', 'new-address@example.com')
        ->call('saveProfile')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->email)->toBe('new-address@example.com')
        ->and($user->email_verified_at)->toBeNull();

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('rejects an email that belongs to another account', function () {
    $taken = User::factory()->create();
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Account::class)
        ->set('email', $taken->email)
        ->call('saveProfile')
        ->assertHasErrors(['email' => 'unique']);

    expect($user->fresh()->email)->not->toBe($taken->email);
});

it('changes the password only when the current password is correct', function () {
    $user = User::factory()->create(['password' => Hash::make('old-password-123')]);

    Livewire::actingAs($user)
        ->test(Account::class)
        ->set('currentPassword', 'wrong-password')
        ->set('password', 'brand-new-password-456')
        ->set('passwordConfirmation', 'brand-new-password-456')
        ->call('updatePassword')
        ->assertHasErrors(['currentPassword']);

    expect(Hash::check('old-password-123', $user->fresh()->password))->toBeTrue();

    Livewire::actingAs($user)
        ->test(Account::class)
        ->set('currentPassword', 'old-password-123')
        ->set('password', 'brand-new-password-456')
        ->set('passwordConfirmation', 'brand-new-password-456')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertSet('currentPassword', '');

    expect(Hash::check('brand-new-password-456', $user->fresh()->password))->toBeTrue();
});

it('rejects a password confirmation that does not match', function () {
    $user = User::factory()->create(['password' => Hash::make('old-password-123')]);

    Livewire::actingAs($user)
        ->test(Account::class)
        ->set('currentPassword', 'old-password-123')
        ->set('password', 'brand-new-password-456')
        ->set('passwordConfirmation', 'something-else-789')
        ->call('updatePassword')
        ->assertHasErrors(['password' => 'same']);
});

it('shows the trial pill as days left on /me', function () {
    $user = User::factory()->create([
        'plan' => Plan::Pro,
        'plan_expires_at' => now()->addDays(10)->addHour(),
        'pro_trial_started_at' => now()->subDays(20),
    ]);

    $this->actingAs($user)
        ->get('/me')
        ->assertOk()
        ->assertSeeInOrder(['data-test="plan-pill"', 'Trial · 10 days left'], escape: false);
});

it('shows the spec empty state when nothing is saved on /me', function () {
    $this->actingAs(User::factory()->create())
        ->get('/me')
        ->assertOk()
        ->assertSee('Nothing saved yet. Open the calendar and save a match.');
});

it('lists saved matches beside the Manage cards for a capability holder', function () {
    $director = User::factory()->create();
    OrganisationUser::query()->create([
        'user_id' => $director->id,
        'organisation_id' => Organisation::factory()->create()->id,
        'role' => OrganisationUserRole::Admin->value,
        'status' => MembershipStatus::Approved->value,
        'approved_at' => now(),
        'granted_at' => now(),
    ]);
    $event = Event::factory()->create(['starts_at' => now()->addDays(3)]);
    $director->savedEvents()->attach($event->id);

    $response = $this->actingAs($director)->get('/me');

    $response->assertOk()
        ->assertSee('class="me-col-8"', escape: false)
        ->assertSee('class="me-col-4"', escape: false)
        ->assertSee($event->title);
});

it('sends a signed-in plain shooter to /me after sign in', function () {
    expect(User::factory()->create()->defaultRedirectPath())->toBe('/me');
});
