<?php

use App\Actions\ApproveSubmittedMatch;
use App\Actions\DuplicateEvent;
use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Enums\OrganisationUserRole;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Auth\Access\AuthorizationException;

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
