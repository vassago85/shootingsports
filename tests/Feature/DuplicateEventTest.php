<?php

use App\Actions\ApproveSubmittedMatch;
use App\Actions\DuplicateEvent;
use App\Enums\EntryCollection;
use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Enums\OrganisationUserRole;
use App\Filament\Desk\Resources\Events\Pages\EditEvent as DeskEditEvent;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    config()->set('coming-soon.enabled', false);
});

it('creates a draft copy owned by the acting organiser', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $venue = Venue::factory()->create();
    $discipline = Discipline::factory()->create();

    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'title' => 'Spring Steel',
        'host_organisation_id' => $host->id,
        'venue_id' => $venue->id,
        'starts_at' => now()->addDays(10),
        'publication' => EventPublication::Published,
    ]);
    $event->disciplines()->sync([$discipline->id]);

    $draft = app(DuplicateEvent::class)($event, $organiser);

    expect($draft->id)->not->toBe($event->id)
        ->and($draft->slug)->not->toBe($event->slug)
        ->and($draft->title)->toBe('Spring Steel')
        ->and($draft->host_organisation_id)->toBe($host->id)
        ->and($draft->venue_id)->toBe($venue->id)
        ->and($draft->starts_at)->toBeNull()
        ->and($draft->ends_at)->toBeNull()
        ->and($draft->status)->toBe(EventStatus::Draft)
        ->and($draft->publication)->toBe(EventPublication::Draft)
        ->and($draft->created_by)->toBe($organiser->id)
        ->and($draft->disciplines->pluck('id')->all())->toBe([$discipline->id]);

    // Original is untouched.
    expect($event->fresh())
        ->title->toBe('Spring Steel')
        ->status->toBe(EventStatus::Confirmed)
        ->publication->toBe(EventPublication::Published);
});

it('rejects a user whose organisations do not include the host', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $otherHost = Organisation::factory()->clubPlan()->create();

    $outsider = User::factory()->create();
    $outsider->organisations()->attach($otherHost->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'host_organisation_id' => $host->id,
    ]);

    expect(fn () => app(DuplicateEvent::class)($event, $outsider))
        ->toThrow(AuthorizationException::class);
});

it('allows the original submitter to duplicate even after the match was re-hosted to a different club', function (): void {
    // Simulates the real production case: an organiser submits a match
    // under their own club, staff moderation re-points the host to a
    // sibling club during cleanup, and the organiser later tries to
    // duplicate the match. Without the created_by fallback the duplicate
    // button silently fails with "You can only duplicate events your
    // clubs host."
    $ownClub = Organisation::factory()->clubPlan()->create();
    $otherHost = Organisation::factory()->clubPlan()->create();

    $submitter = User::factory()->create();
    $submitter->organisations()->attach($ownClub->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'host_organisation_id' => $otherHost->id,
        'created_by' => $submitter->id,
    ]);

    $draft = app(DuplicateEvent::class)($event, $submitter);

    expect($draft->id)->not->toBe($event->id)
        ->and($draft->created_by)->toBe($submitter->id)
        ->and($draft->host_organisation_id)->toBe($otherHost->id)
        ->and($draft->status)->toBe(EventStatus::Draft);
});

it('allows a staff member to duplicate any event', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $staff = User::factory()->create(['is_staff' => true]);

    $event = Event::factory()->confirmed()->create([
        'host_organisation_id' => $host->id,
    ]);

    $draft = app(DuplicateEvent::class)($event, $staff);

    expect($draft->id)->not->toBe($event->id)
        ->and($draft->status)->toBe(EventStatus::Draft);
});

it('copies the DeadCenter opt-in and leaves the paid fee behind', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'host_organisation_id' => $host->id,
        'deadcenter_support' => true,
        'deadcenter_support_paid_at' => now(),
        'deadcenter_support_reference' => 'evt-fee-paid',
        'deadcenter_support_amount_cents' => 50000,
        'platform_fee_paid_at' => now(),
    ]);

    $draft = app(DuplicateEvent::class)($event, $organiser);

    expect($draft->deadcenter_support)->toBeTrue()
        ->and($draft->deadcenter_support_paid_at)->toBeNull()
        ->and($draft->deadcenter_support_reference)->toBeNull()
        ->and($draft->deadcenter_support_amount_cents)->toBeNull()
        ->and($draft->platform_fee_paid_at)->toBeNull();
});

it('does not carry the Postgres-generated search_vector column into the draft insert', function (): void {
    // Production regression (Perry's "WP22ELR Event 1", 2026-12-24 12:30:04,
    // user 14): the events.search_vector column is a Postgres
    // `tsvector GENERATED ALWAYS AS (…) STORED` column. Eloquent's
    // replicate() copies raw attributes, including search_vector loaded
    // off the source row, and the resulting INSERT then trips
    // `SQLSTATE[428C9]: cannot insert a non-DEFAULT value into column
    // "search_vector"`. SQLite allows a VIRTUAL generated column via
    // ALTER TABLE and rejects an explicit INSERT value with the same
    // error shape ("cannot INSERT into generated column"), so the
    // regression bites locally too once the column is added.
    DB::statement('ALTER TABLE events ADD COLUMN search_vector TEXT GENERATED ALWAYS AS (title) VIRTUAL');

    $host = Organisation::factory()->clubPlan()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $source = Event::factory()->confirmed()->create([
        'title' => 'WP22ELR Event 1',
        'host_organisation_id' => $host->id,
    ]);

    // Refetch so the generated column lands in $attributes, mirroring
    // how Filament's EditEvent page loads the record before the
    // duplicate action fires in production.
    $event = Event::query()->findOrFail($source->id);

    expect($event->getAttributes())->toHaveKey('search_vector');

    $draft = app(DuplicateEvent::class)($event, $organiser);

    expect($draft->id)->not->toBe($event->id)
        ->and($draft->status)->toBe(EventStatus::Draft);
});

it('resets the on-site entry toggles so a free-plan host can duplicate a once-off-fee-paid match', function (): void {
    // Production regression (enquiry #22): a Free-plan organiser
    // paid the one-off platform fee to enable Paystack entries on
    // the source match. Duplicate stripped the fee flag but kept the
    // toggles, and the EventObserver fee gate then rejected the save
    // with "On-site entries are part of the club subscription …".
    // Stripping the toggles keeps the draft legal; the organiser
    // re-pays the fee and re-ticks on the Edit screen.
    $host = Organisation::factory()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'host_organisation_id' => $host->id,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'accepts_team_entries' => true,
        'team_size' => 4,
        'entry_payment_instructions' => 'Pay the club the day of the match.',
        'platform_fee_paid_at' => now(),
        'platform_fee_reference' => 'evt-fee-paid',
        'platform_fee_amount_cents' => 100000,
    ]);

    $draft = app(DuplicateEvent::class)($event, $organiser);

    expect($draft->status)->toBe(EventStatus::Draft)
        ->and($draft->accepts_platform_entries)->toBeFalse()
        ->and($draft->entry_collection)->toBe(EntryCollection::External)
        ->and($draft->accepts_team_entries)->toBeFalse()
        ->and($draft->platform_fee_paid_at)->toBeNull()
        // Configuration that is cheap to reuse stays on the draft so
        // the organiser does not have to re-type bank details or team
        // size when they re-enable the toggle.
        ->and($draft->team_size)->toBe(4)
        ->and($draft->entry_payment_instructions)->toBe('Pay the club the day of the match.');
});

it('preserves the on-site entry toggles when the host has a Club subscription', function (): void {
    // The toggle strip only applies to hosts that rely on the
    // once-off platform fee to unlock on-site entries. A Club-plan
    // host has those features year-round from their subscription,
    // so duplicates must carry Paystack / platform / team entries
    // forward — the EventObserver's fee gate passes for them.
    $host = Organisation::factory()->clubPlan()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'host_organisation_id' => $host->id,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'accepts_team_entries' => true,
        'team_size' => 4,
    ]);

    $draft = app(DuplicateEvent::class)($event, $organiser);

    expect($draft->status)->toBe(EventStatus::Draft)
        ->and($draft->accepts_platform_entries)->toBeTrue()
        ->and($draft->entry_collection)->toBe(EntryCollection::Paystack)
        ->and($draft->accepts_team_entries)->toBeTrue()
        ->and($draft->team_size)->toBe(4);
});

it('preserves the on-site entry toggles on every date in a Club-plan multi-date duplicate', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'host_organisation_id' => $host->id,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'accepts_team_entries' => true,
        'team_size' => 4,
    ]);

    $drafts = app(DuplicateEvent::class)->forDates($event, $organiser, [
        Carbon::parse('2027-03-14'),
        Carbon::parse('2027-04-11'),
    ]);

    expect($drafts)->toHaveCount(2);

    foreach ($drafts as $draft) {
        expect($draft->status)->toBe(EventStatus::Draft)
            ->and($draft->accepts_platform_entries)->toBeTrue()
            ->and($draft->entry_collection)->toBe(EntryCollection::Paystack)
            ->and($draft->accepts_team_entries)->toBeTrue()
            ->and($draft->team_size)->toBe(4);
    }
});

it('resets the on-site entry toggles on every date in a multi-date duplicate', function (): void {
    $host = Organisation::factory()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'host_organisation_id' => $host->id,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'accepts_team_entries' => true,
        'team_size' => 3,
        'platform_fee_paid_at' => now(),
    ]);

    $drafts = app(DuplicateEvent::class)->forDates($event, $organiser, [
        Carbon::parse('2027-03-14'),
        Carbon::parse('2027-04-11'),
    ]);

    expect($drafts)->toHaveCount(2);

    foreach ($drafts as $draft) {
        expect($draft->status)->toBe(EventStatus::Draft)
            ->and($draft->accepts_platform_entries)->toBeFalse()
            ->and($draft->entry_collection)->toBe(EntryCollection::External)
            ->and($draft->accepts_team_entries)->toBeFalse();
    }
});

it('duplicates through the Desk EditEvent action for a free-plan host that had paid the once-off fee', function (): void {
    // End-to-end regression against the real click path Perry
    // reported: open an event in the Desk EditEvent screen and
    // invoke the "Duplicate event" header action without picking
    // any dates (the classic clone-then-date flow).
    $host = Organisation::factory()->create([
        'type' => OrganisationType::Club,
        'status' => ListingStatus::Published,
    ]);
    $director = User::factory()->matchDirector()->create(['is_staff' => false]);
    $host->users()->attach($director->id, [
        'role' => OrganisationUserRole::MatchDirector,
        'granted_at' => now(),
    ]);
    $event = Event::factory()->confirmed()->create([
        'title' => 'Spring Steel',
        'host_organisation_id' => $host->id,
        'created_by' => $director->id,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'accepts_team_entries' => true,
        'team_size' => 4,
        'platform_fee_paid_at' => now(),
        'platform_fee_reference' => 'evt-fee-paid',
        'platform_fee_amount_cents' => 100000,
    ]);

    Filament::setCurrentPanel(Filament::getPanel('desk'));

    Livewire::actingAs($director)
        ->test(DeskEditEvent::class, ['record' => $event->getRouteKey()])
        ->assertActionVisible('duplicate')
        ->callAction('duplicate')
        ->assertHasNoActionErrors()
        ->assertNotified();

    $draft = Event::query()->where('id', '!=', $event->id)->first();

    expect($draft)->not->toBeNull()
        ->and($draft->status)->toBe(EventStatus::Draft)
        ->and($draft->publication)->toBe(EventPublication::Draft)
        ->and($draft->accepts_platform_entries)->toBeFalse()
        ->and($draft->accepts_team_entries)->toBeFalse()
        ->and($draft->entry_collection)->toBe(EntryCollection::External)
        ->and($draft->platform_fee_paid_at)->toBeNull();
});

it('keeps the duplicate off the public upcoming scope until approval', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'host_organisation_id' => $host->id,
        'starts_at' => now()->addDays(14),
    ]);

    $draft = app(DuplicateEvent::class)($event, $organiser);

    $upcomingIds = Event::query()->upcoming()->pluck('id');

    expect($upcomingIds->contains($draft->id))->toBeFalse();
});

it('publishes both status and publication when an organiser-submitted draft is approved', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $source = Event::factory()->confirmed()->create([
        'host_organisation_id' => $host->id,
    ]);
    $draft = app(DuplicateEvent::class)($source, $organiser);

    // Organiser submits by moving the draft into PendingReview.
    $draft->forceFill([
        'publication' => EventPublication::PendingReview,
        'starts_at' => now()->addDays(30),
    ])->save();

    $approved = app(ApproveSubmittedMatch::class)($draft->fresh());

    expect($approved->status)->toBe(EventStatus::Confirmed)
        ->and($approved->publication)->toBe(EventPublication::Published);
});

it('duplicates a match into one draft per date in a single transaction', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $venue = Venue::factory()->create();
    $discipline = Discipline::factory()->create();

    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'title' => 'Spring Steel',
        'host_organisation_id' => $host->id,
        'venue_id' => $venue->id,
        'entry_fee_cents' => 35000,
        'member_fee_cents' => 25000,
    ]);
    $event->disciplines()->sync([$discipline->id]);

    $dates = [
        Carbon::parse('2027-03-14'),
        Carbon::parse('2027-04-11'),
        Carbon::parse('2027-05-09'),
    ];

    $drafts = app(DuplicateEvent::class)->forDates($event, $organiser, $dates);

    expect($drafts)->toHaveCount(3);

    foreach ($drafts as $draft) {
        expect($draft->title)->toBe('Spring Steel')
            ->and($draft->host_organisation_id)->toBe($host->id)
            ->and($draft->venue_id)->toBe($venue->id)
            ->and($draft->entry_fee_cents)->toBe(35000)
            ->and($draft->member_fee_cents)->toBe(25000)
            ->and($draft->status)->toBe(EventStatus::Draft)
            ->and($draft->publication)->toBe(EventPublication::Draft)
            ->and($draft->created_by)->toBe($organiser->id)
            ->and($draft->disciplines->pluck('id')->all())->toBe([$discipline->id]);
    }

    // Original is untouched.
    expect($event->fresh())
        ->status->toBe(EventStatus::Confirmed);
});

it('sets each sibling draft to its own date and assigns date-suffixed slugs', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create([
        'title' => 'Spring Steel',
        'host_organisation_id' => $host->id,
    ]);

    $drafts = app(DuplicateEvent::class)->forDates(
        $event,
        $organiser,
        [Carbon::parse('2027-03-14'), Carbon::parse('2027-04-11')],
    );

    $slugs = $drafts->pluck('slug')->all();
    $starts = $drafts->map(fn (Event $draft): string => $draft->starts_at->toDateString())->all();

    expect($slugs)->toContain('spring-steel-2027-03-14')
        ->and($slugs)->toContain('spring-steel-2027-04-11')
        ->and($starts)->toContain('2027-03-14')
        ->and($starts)->toContain('2027-04-11');
});

it('rejects more than the hard cap of dates in one batch', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create(['host_organisation_id' => $host->id]);

    $dates = [];

    for ($i = 1; $i <= DuplicateEvent::MAX_DATES + 1; $i++) {
        $dates[] = Carbon::parse('2027-01-01')->addDays($i);
    }

    expect(fn () => app(DuplicateEvent::class)->forDates($event, $organiser, $dates))
        ->toThrow(InvalidArgumentException::class, (string) DuplicateEvent::MAX_DATES);
});

it('rejects duplicate dates in the list so no siblings collide on the same day', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create(['host_organisation_id' => $host->id]);

    expect(fn () => app(DuplicateEvent::class)->forDates($event, $organiser, [
        Carbon::parse('2027-03-14'),
        Carbon::parse('2027-04-11'),
        Carbon::parse('2027-03-14'),
    ]))->toThrow(InvalidArgumentException::class);

    expect(Event::query()->where('host_organisation_id', $host->id)->count())->toBe(1);
});

it('rejects an empty date list so the organiser cannot submit the modal without picking anything', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $organiser = User::factory()->create();
    $organiser->organisations()->attach($host->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create(['host_organisation_id' => $host->id]);

    expect(fn () => app(DuplicateEvent::class)->forDates($event, $organiser, []))
        ->toThrow(InvalidArgumentException::class);
});

it('refuses to duplicate for an unauthorised actor even with a valid date list', function (): void {
    $host = Organisation::factory()->clubPlan()->create();
    $otherHost = Organisation::factory()->clubPlan()->create();

    $outsider = User::factory()->create();
    $outsider->organisations()->attach($otherHost->id, ['role' => OrganisationUserRole::MatchDirector->value]);

    $event = Event::factory()->confirmed()->create(['host_organisation_id' => $host->id]);

    expect(fn () => app(DuplicateEvent::class)->forDates($event, $outsider, [Carbon::parse('2027-03-14')]))
        ->toThrow(AuthorizationException::class);
});
