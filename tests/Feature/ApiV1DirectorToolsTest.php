<?php

use App\Enums\EntryStatus;
use App\Enums\MembershipStatus;
use App\Enums\OrganisationUserRole;
use App\Mail\DirectorSignupAlert;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\TeamEntry;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

function directorBearer(User $user): string
{
    return 'Bearer '.$user->createToken('test')->plainTextToken;
}

function seatDirector(User $user, Organisation $club, OrganisationUserRole $role = OrganisationUserRole::MatchDirector): void
{
    OrganisationUser::query()->create([
        'user_id' => $user->id,
        'organisation_id' => $club->id,
        'role' => $role->value,
        'status' => MembershipStatus::Approved->value,
        'approved_at' => now(),
        'granted_at' => now(),
    ]);
}

beforeEach(function (): void {
    Mail::fake();
});

it('lets a paid-club director turn signup alerts on', function (): void {
    $director = User::factory()->create();
    $club = Organisation::factory()->clubPlan()->create();
    seatDirector($director, $club);

    $this->withHeader('Authorization', directorBearer($director))
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.director_entry_alerts_available', true)
        ->assertJsonPath('data.director_entry_alerts_enabled', false)
        ->assertJsonPath('data.club_entries_available', true);

    $this->withHeader('Authorization', directorBearer($director))
        ->patchJson('/api/v1/me', ['director_entry_alerts_enabled' => true])
        ->assertOk()
        ->assertJsonPath('data.director_entry_alerts_enabled', true);

    expect($director->fresh()->director_entry_alerts_enabled)->toBeTrue();
});

it('refuses signup alerts when the club is not paid', function (): void {
    $director = User::factory()->create();
    $club = Organisation::factory()->create();
    seatDirector($director, $club);

    $this->withHeader('Authorization', directorBearer($director))
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.director_entry_alerts_available', false)
        ->assertJsonPath('data.club_entries_available', false);

    $this->withHeader('Authorization', directorBearer($director))
        ->patchJson('/api/v1/me', ['director_entry_alerts_enabled' => true])
        ->assertStatus(422);

    expect($director->fresh()->director_entry_alerts_enabled)->toBeFalse();
});

it('emails a subscribed director when a shooter enters a paid-club match', function (): void {
    $director = User::factory()->create(['director_entry_alerts_enabled' => true, 'email' => 'md@example.test']);
    $club = Organisation::factory()->clubPlan()->create();
    seatDirector($director, $club);
    $event = Event::factory()->create(['host_organisation_id' => $club->id, 'title' => 'Saturday PRC']);
    $shooter = User::factory()->create(['name' => 'Ada Shooter']);

    EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'status' => EntryStatus::Entered,
    ]);

    Mail::assertQueued(DirectorSignupAlert::class, function (DirectorSignupAlert $mail) use ($director): bool {
        return $mail->hasTo($director->email) && $mail->kind === 'entered' && $mail->who === 'Ada Shooter';
    });
});

it('does not email a director who has not subscribed', function (): void {
    $director = User::factory()->create(['director_entry_alerts_enabled' => false]);
    $club = Organisation::factory()->clubPlan()->create();
    seatDirector($director, $club);
    $event = Event::factory()->create(['host_organisation_id' => $club->id]);

    EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => User::factory()->create()->id,
        'status' => EntryStatus::Entered,
    ]);

    Mail::assertNotQueued(DirectorSignupAlert::class);
});

it('does not send signup alerts for an unpaid club', function (): void {
    $director = User::factory()->create(['director_entry_alerts_enabled' => true]);
    $club = Organisation::factory()->create();
    seatDirector($director, $club);
    $event = Event::factory()->create(['host_organisation_id' => $club->id]);

    EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => User::factory()->create()->id,
        'status' => EntryStatus::Entered,
    ]);

    Mail::assertNotQueued(DirectorSignupAlert::class);
});

it('emails a subscribed director when a shooter withdraws', function (): void {
    $director = User::factory()->create(['director_entry_alerts_enabled' => true]);
    $club = Organisation::factory()->clubPlan()->create();
    seatDirector($director, $club);
    $event = Event::factory()->create(['host_organisation_id' => $club->id]);
    $entry = EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => User::factory()->create(['name' => 'Ben Shooter'])->id,
        'status' => EntryStatus::Entered,
    ]);

    Mail::fake();

    $entry->update(['status' => EntryStatus::Withdrawn]);

    Mail::assertQueued(DirectorSignupAlert::class, fn (DirectorSignupAlert $mail): bool => $mail->kind === 'withdrawn' && $mail->who === 'Ben Shooter');
});

it('emails a subscribed director when a team entry arrives', function (): void {
    $director = User::factory()->create(['director_entry_alerts_enabled' => true]);
    $club = Organisation::factory()->clubPlan()->create();
    seatDirector($director, $club);
    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'contact_email' => 'organiser@example.test',
    ]);

    TeamEntry::factory()->create([
        'event_id' => $event->id,
        'team_name' => 'Bosveld Boere',
    ]);

    Mail::assertQueued(DirectorSignupAlert::class, fn (DirectorSignupAlert $mail): bool => $mail->kind === 'team' && $mail->who === 'Bosveld Boere');
});

it('lists entries for a paid club the director runs and hides team id numbers', function (): void {
    $director = User::factory()->create();
    $club = Organisation::factory()->clubPlan()->create();
    seatDirector($director, $club);
    $event = Event::factory()->create(['host_organisation_id' => $club->id, 'title' => 'Club match']);
    $shooter = User::factory()->create(['name' => 'Cara Shooter', 'email' => 'cara@example.test']);
    EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'division' => 'Open',
        'status' => EntryStatus::Entered,
    ]);
    TeamEntry::factory()->create([
        'event_id' => $event->id,
        'team_name' => 'Ridge Team',
        'members' => [
            ['name' => 'Secret Member', 'id_number' => '8001015009087', 'phone' => '0820000000'],
        ],
    ]);

    $response = $this->withHeader('Authorization', directorBearer($director))
        ->getJson("/api/v1/me/events/{$event->id}/entries")
        ->assertOk()
        ->assertJsonPath('data.title', 'Club match')
        ->assertJsonPath('data.entries.0.shooter_name', 'Cara Shooter')
        ->assertJsonPath('data.entries.0.division', 'Open')
        ->assertJsonPath('data.team_entries.0.team_name', 'Ridge Team')
        ->assertJsonPath('data.team_entries.0.member_count', 1);

    expect($response->getContent())->not->toContain('8001015009087')
        ->and($response->getContent())->not->toContain('Secret Member');
});

it('refuses the entries list when the club is not paid', function (): void {
    $director = User::factory()->create();
    $club = Organisation::factory()->create();
    seatDirector($director, $club);
    $event = Event::factory()->create(['host_organisation_id' => $club->id]);

    $this->withHeader('Authorization', directorBearer($director))
        ->getJson("/api/v1/me/events/{$event->id}/entries")
        ->assertForbidden()
        ->assertJsonPath('message', 'Match entries are part of the club subscription.');
});

it('refuses the entries list for a match at another club', function (): void {
    $director = User::factory()->create();
    $club = Organisation::factory()->clubPlan()->create();
    seatDirector($director, $club);
    $other = Event::factory()->create();

    $this->withHeader('Authorization', directorBearer($director))
        ->getJson("/api/v1/me/events/{$other->id}/entries")
        ->assertForbidden();
});

it('lets a director confirm that an entered shooter attended', function (): void {
    $director = User::factory()->create();
    $club = Organisation::factory()->clubPlan()->create();
    seatDirector($director, $club);
    $event = Event::factory()->create(['host_organisation_id' => $club->id]);
    $entry = EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => User::factory()->create()->id,
        'status' => EntryStatus::Entered,
    ]);

    $this->withHeader('Authorization', directorBearer($director))
        ->postJson("/api/v1/me/events/{$event->id}/entries/{$entry->id}/attendance")
        ->assertOk()
        ->assertJsonPath('attendance_confirmed', true);

    $this->withHeader('Authorization', directorBearer($director))
        ->getJson("/api/v1/me/events/{$event->id}/entries")
        ->assertOk()
        ->assertJsonPath('data.entries.0.attendance_confirmed', true);
});
