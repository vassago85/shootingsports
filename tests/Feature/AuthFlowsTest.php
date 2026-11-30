<?php

use App\Enums\EnquiryType;
use App\Enums\OrganisationUserRole;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\Enquiry;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    // Reset the per-(email, ip) register throttle so tests that share
    // an email across rapid retries don't leak into each other. The
    // key shape matches Register::throttleKey().
    RateLimiter::clear('register:sam@example.test|127.0.0.1');
    RateLimiter::clear('register:spam@example.test|127.0.0.1');
    config()->set('services.turnstile.site_key', null);
    config()->set('services.turnstile.secret_key', null);
});

// ---- Page render ---------------------------------------------------

it('renders the public login page for guests', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Log in')
        ->assertSee('Create an account')
        ->assertSee('wire:model.blur="email"', false)
        ->assertSee('wire:model.blur="password"', false)
        ->assertSee('autocomplete="username"', false);
});

it('renders the unified signup page for guests', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('Create your account')
        ->assertSee('Match director, club or series admin')
        ->assertSee('Supplier / industry business')
        ->assertSee('Terms of Use')
        ->assertSee(route('terms'), false);
});

it('301s the legacy /directors/register bookmark to /register', function () {
    $this->get('/directors/register')
        ->assertStatus(301)
        ->assertRedirect('/register');
});

it('301s the legacy /suppliers/register bookmark to /register', function () {
    $this->get('/suppliers/register')
        ->assertStatus(301)
        ->assertRedirect('/register');
});

it('redirects authenticated users away from guest-only auth pages', function () {
    $this->actingAs(User::factory()->create())
        ->get('/login')
        ->assertRedirect();
});

// ---- Shooter-only signup (no roles ticked) ------------------------

it('creates a shooter-only account and lands them on /my-calendar', function () {
    Event::fake([Registered::class]);

    Livewire::test(Register::class)
        ->set('name', 'Sam Shooter')
        ->set('email', 'sam@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'longenoughpassword')
        ->call('register')
        ->assertRedirect(route('my-calendar'));

    $user = User::query()->where('email', 'sam@example.test')->firstOrFail();

    expect($user->is_match_director)->toBeFalse()
        ->and($user->is_staff)->toBeFalse()
        ->and($user->md_requested_at)->toBeNull()
        ->and($user->name)->toBe('Sam Shooter');

    Event::assertDispatched(Registered::class);
    $this->assertAuthenticatedAs($user);
});

it('rejects duplicate emails on signup', function () {
    User::factory()->create(['email' => 'taken@example.test']);

    Livewire::test(Register::class)
        ->set('name', 'Nope')
        ->set('email', 'taken@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'longenoughpassword')
        ->call('register')
        ->assertHasErrors(['email' => 'unique']);
});

it('rejects a mismatched password confirmation on signup', function () {
    Livewire::test(Register::class)
        ->set('name', 'Sam')
        ->set('email', 'sam@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'different_password_xyz')
        ->call('register')
        ->assertHasErrors(['password' => 'confirmed']);
});

it('rejects passwords shorter than 8 characters', function () {
    Livewire::test(Register::class)
        ->set('name', 'Sam')
        ->set('email', 'sam@example.test')
        ->set('password', 'short')
        ->set('password_confirmation', 'short')
        ->call('register')
        ->assertHasErrors(['password' => 'min']);
});

// ---- Match-director role (review-gated) ---------------------------

it('ticking the match director role creates a PENDING MD and sends them to confirm their email', function () {
    Event::fake([Registered::class]);

    Livewire::test(Register::class)
        ->set('name', 'Dana Director')
        ->set('email', 'dana@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'longenoughpassword')
        ->set('wants_md', true)
        ->set('host_hint', 'Pretoria Rifle & Pistol Club — I run the Wednesday IPSC shoots.')
        ->call('register')
        ->assertRedirect(route('verification.notice'));

    $user = User::query()->where('email', 'dana@example.test')->firstOrFail();

    expect($user->is_match_director)->toBeFalse()
        ->and($user->md_requested_at)->not->toBeNull()
        ->and($user->md_approved_at)->toBeNull()
        ->and($user->md_rejected_at)->toBeNull()
        ->and($user->isMdPending())->toBeTrue();

    expect(session('status'))->toContain('submit your match')
        ->and(session('md.pending_host'))->toBe('Pretoria Rifle & Pistol Club — I run the Wednesday IPSC shoots.');
    Event::assertDispatched(Registered::class);
    $this->assertAuthenticatedAs($user);
});

it('ticking match director ALWAYS records an md_signup enquiry with the host hint', function () {
    Livewire::test(Register::class)
        ->set('name', 'Dana Director')
        ->set('email', 'dana@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'longenoughpassword')
        ->set('wants_md', true)
        ->set('host_hint', 'Pretoria Rifle & Pistol Club')
        ->call('register');

    $enquiry = Enquiry::query()
        ->where('type', EnquiryType::MdSignup->value)
        ->firstOrFail();

    expect($enquiry->email)->toBe('dana@example.test')
        ->and($enquiry->subject)->toStartWith('MD request:')
        ->and($enquiry->body)->toBe('Pretoria Rifle & Pistol Club')
        ->and($enquiry->context['host_hint'] ?? null)->toBe('Pretoria Rifle & Pistol Club');
});

it('ticking match director requires host_hint', function () {
    Livewire::test(Register::class)
        ->set('name', 'Dana Director')
        ->set('email', 'dana@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'longenoughpassword')
        ->set('wants_md', true)
        ->set('host_hint', '')
        ->call('register')
        ->assertHasErrors('host_hint');

    expect(User::query()->where('email', 'dana@example.test')->exists())->toBeFalse();
});

it('does not require host_hint when the match director box is not ticked', function () {
    Livewire::test(Register::class)
        ->set('name', 'Sam Shooter')
        ->set('email', 'sam@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'longenoughpassword')
        ->set('wants_md', false)
        ->set('host_hint', '')
        ->call('register')
        ->assertHasNoErrors();
});

it('a PENDING match director sees the desk no-access landing', function () {
    $pending = User::factory()->create([
        'is_match_director' => false,
        'md_requested_at' => now(),
    ]);

    // Phase C — pending applicants can open /desk but get the
    // no-access landing until staff approve a membership.
    $this->actingAs($pending)
        ->get('/desk')
        ->assertOk()
        ->assertSee('Your desk opens once you manage a listing');
});

// ---- Multi-role: MD + supplier on the same signup ------------------

it('ticking both MD and supplier stores both intents and routes the user through email verification first', function () {
    Livewire::test(Register::class)
        ->set('name', 'Multi Roles')
        ->set('email', 'multi@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'longenoughpassword')
        ->set('wants_md', true)
        ->set('host_hint', 'Some Club — I run the monthly shoots.')
        ->set('wants_supplier', true)
        ->set('business_name', 'Multi Roles Trading')
        ->call('register')
        ->assertRedirect(route('verification.notice'));

    $user = User::query()->where('email', 'multi@example.test')->firstOrFail();

    // MD request lodged.
    expect($user->md_requested_at)->not->toBeNull()
        ->and($user->isMdPending())->toBeTrue();

    // Supplier business name stashed for /suppliers/onboard.
    expect(session('supplier.pending_business_name'))->toBe('Multi Roles Trading')
        ->and(session('md.pending_host'))->toBe('Some Club — I run the monthly shoots.');

    // MD signup enquiry is written even when supplier is also picked.
    expect(Enquiry::query()->where('type', EnquiryType::MdSignup->value)->where('user_id', $user->id)->exists())
        ->toBeTrue();
});

// ---- Login redirects follow role ----------------------------------

it('logs in a shooter and redirects them to /my-calendar', function () {
    User::factory()->create([
        'email' => 'sam@example.test',
        'password' => Hash::make('longenoughpassword'),
    ]);

    Livewire::test(Login::class)
        ->set('email', 'sam@example.test')
        ->set('password', 'longenoughpassword')
        ->call('authenticate')
        ->assertRedirect(route('my-calendar'));
});

it('logs in a match director and redirects them to /desk', function () {
    User::factory()->matchDirector()->create([
        'email' => 'dana@example.test',
        'password' => Hash::make('longenoughpassword'),
    ]);

    Livewire::test(Login::class)
        ->set('email', 'dana@example.test')
        ->set('password', 'longenoughpassword')
        ->call('authenticate')
        ->assertRedirect('/desk');
});

it('logs in staff and redirects them to /admin', function () {
    User::factory()->staff()->create([
        'email' => 'sara@example.test',
        'password' => Hash::make('longenoughpassword'),
    ]);

    Livewire::test(Login::class)
        ->set('email', 'sara@example.test')
        ->set('password', 'longenoughpassword')
        ->call('authenticate')
        ->assertRedirect('/admin');
});

it('rejects wrong credentials and does not log the user in', function () {
    User::factory()->create([
        'email' => 'sam@example.test',
        'password' => Hash::make('longenoughpassword'),
    ]);

    Livewire::test(Login::class)
        ->set('email', 'sam@example.test')
        ->set('password', 'the_wrong_password_here')
        ->call('authenticate')
        ->assertHasErrors('email')
        ->assertSee('The email or password is incorrect.');

    $this->assertGuest();
});

// ---- Panel access gating ------------------------------------------

it('a plain shooter sees the desk no-access landing', function () {
    $this->actingAs(User::factory()->create())
        ->get('/desk')
        ->assertOk()
        ->assertSee('Your desk opens once you manage a listing');
});

it('a match director can access /desk', function () {
    $this->actingAs(User::factory()->matchDirector()->create())
        ->get('/desk')
        ->assertOk();
});

it('staff can access both /desk and /admin', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->get('/desk')->assertOk();
    $this->actingAs($staff)->get('/admin')->assertOk();
});

it('soft-redirects a match director from /admin to /desk with a flash message', function () {
    $md = User::factory()->matchDirector()->create();

    $this->actingAs($md)
        ->get('/admin')
        ->assertRedirect('/desk')
        ->assertSessionHas('status', 'The admin area is staff only. You have been sent to your desk.');
});

it('soft-redirects a plain shooter from /admin to their default home', function () {
    $shooter = User::factory()->create();

    $this->actingAs($shooter)
        ->get('/admin')
        ->assertRedirect(route('my-calendar'))
        ->assertSessionHas('status', 'The admin area is staff only.');
});

it('soft-redirects wrong-panel users from deep admin URLs too', function () {
    $md = User::factory()->matchDirector()->create();

    $this->actingAs($md)
        ->get('/admin/events')
        ->assertRedirect('/desk');
});

it('shows the Open desk hop in the admin user menu for staff', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Open desk');
});

// ---- Legacy /desk/register redirect --------------------------------

it('301s the legacy /desk/register bookmark to /register', function () {
    $this->get('/desk/register')
        ->assertStatus(301)
        ->assertRedirect('/register');
});

// ---- Logout redirect (Filament panels) -----------------------------

it('signs a staff user out of the admin panel and drops them on the home page', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post('/admin/logout')
        ->assertRedirect('/');

    expect(auth()->check())->toBeFalse();
});

it('signs a match director out of the desk panel and drops them on the home page', function () {
    $director = User::factory()->matchDirector()->create();

    $this->actingAs($director)
        ->post('/desk/logout')
        ->assertRedirect('/');

    expect(auth()->check())->toBeFalse();
});

// ---- Migration back-fill (regression) ------------------------------

it('User::canAccessPanel(desk) returns true for any signed-in user', function () {
    $staff = User::factory()->staff()->create(['is_match_director' => false]);
    $shooter = User::factory()->create();

    $panel = filament()->getPanel('desk');

    expect($staff->canAccessPanel($panel))->toBeTrue()
        ->and($shooter->canAccessPanel($panel))->toBeTrue();
});

it('back-fill migration would have promoted anyone with an event-managing membership', function () {
    // This test simulates the back-fill logic against a fresh member so a
    // future maintainer can see what the migration guaranteed. It does
    // not re-run the migration — that already ran in the test bootstrap.
    $user = User::factory()->create(['is_match_director' => false]);
    $org = Organisation::factory()->create();
    OrganisationUser::create([
        'user_id' => $user->id,
        'organisation_id' => $org->id,
        'role' => OrganisationUserRole::MatchDirector->value,
        'granted_at' => now(),
    ]);

    // Sanity: memberships that carry event-management roles exist. The
    // migration back-fill would have flipped is_match_director for this
    // shape of user on legacy data.
    expect(
        DB::table('organisation_user')
            ->whereIn('role', array_map(
                fn (OrganisationUserRole $r): string => $r->value,
                OrganisationUserRole::canManageEvents(),
            ))
            ->where('user_id', $user->id)
            ->exists()
    )->toBeTrue();
});

// ---- Spam protection on /register ----------------------------------

it('rejects a signup that fills the honeypot and creates no user', function () {
    Event::fake([Registered::class]);

    Livewire::test(Register::class)
        ->set('name', 'Spam Bot')
        ->set('email', 'spam@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'longenoughpassword')
        ->set('companyWebsite', 'https://spam.test')
        ->call('register')
        ->assertHasErrors('email');

    expect(User::query()->where('email', 'spam@example.test')->exists())->toBeFalse();
    Event::assertNotDispatched(Registered::class);
});

it('rejects a signup when turnstile verification fails', function () {
    config()->set('services.turnstile.site_key', 'site-test');
    config()->set('services.turnstile.secret_key', 'secret-test');
    Http::fake([
        'challenges.cloudflare.com/*' => Http::response(['success' => false], 200),
    ]);
    Event::fake([Registered::class]);

    Livewire::test(Register::class)
        ->set('name', 'Sam Shooter')
        ->set('email', 'sam@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'longenoughpassword')
        ->set('turnstileResponse', 'bad-token')
        ->call('register')
        ->assertHasErrors('turnstileResponse');

    expect(User::query()->where('email', 'sam@example.test')->exists())->toBeFalse();
    Event::assertNotDispatched(Registered::class);
});

it('throttles after five failed signup attempts for the same email + ip', function () {
    // Pre-fill the bucket so the sixth attempt is the one that trips.
    for ($i = 0; $i < 5; $i++) {
        RateLimiter::hit('register:spam@example.test|127.0.0.1');
    }

    Livewire::test(Register::class)
        ->set('name', 'Spam Again')
        ->set('email', 'spam@example.test')
        ->set('password', 'longenoughpassword')
        ->set('password_confirmation', 'longenoughpassword')
        ->call('register')
        ->assertHasErrors('email');

    expect(User::query()->where('email', 'spam@example.test')->exists())->toBeFalse();
});
