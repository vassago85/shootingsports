<?php

use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Enums\Province;
use App\Jobs\SendPushNotification;
use App\Mail\NewMatchPosted;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Follow;
use App\Models\SavedSearch;
use App\Models\User;
use App\Models\Venue;
use App\Services\Alerts\AnnounceNewMatch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    Bus::fake([SendPushNotification::class]);
    Mail::fake();
});

it('emails and pushes a follower when a draft match is published', function () {
    $event = Event::factory()->draft()->create([
        'title' => 'Published Club Match',
    ]);
    $clubId = $event->host_organisation_id;
    $follower = User::factory()->pro()->create();
    User::factory()->pro()->create();

    Follow::query()->create([
        'user_id' => $follower->id,
        'followable_type' => 'organisation',
        'followable_id' => $clubId,
    ]);

    $event->forceFill([
        'status' => EventStatus::Confirmed,
        'confirmed_at' => now(),
    ])->save();

    Bus::assertDispatchedTimes(SendPushNotification::class, 1);
    Bus::assertDispatched(SendPushNotification::class, fn (SendPushNotification $job): bool => $job->userId === $follower->id
        && $job->data['type'] === 'event.posted'
        && $job->data['event_id'] === $event->id);
    Mail::assertQueued(NewMatchPosted::class, 1);
    Mail::assertQueued(NewMatchPosted::class, fn (NewMatchPosted $mail): bool => $mail->hasTo($follower->email));
    expect($event->fresh()->match_alerts_sent_at)->not->toBeNull();
});

it('emails a shooter whose saved search matches the new match fee and province', function () {
    $venue = Venue::factory()->create(['province' => Province::Gauteng]);
    $event = Event::factory()->create([
        'title' => 'Gauteng Fee Match',
        'venue_id' => $venue->id,
        'entry_fee_cents' => 15000,
    ]);
    $match = User::factory()->pro()->create();
    $tooCheap = User::factory()->pro()->create();

    SavedSearch::query()->create([
        'user_id' => $match->id,
        'name' => 'Gauteng under R200',
        'params' => ['province' => 'gauteng', 'fee_max' => '200'],
    ]);
    SavedSearch::query()->create([
        'user_id' => $tooCheap->id,
        'name' => 'Gauteng under R100',
        'params' => ['province' => 'gauteng', 'fee_max' => '100'],
    ]);

    app(AnnounceNewMatch::class)->announce($event);

    Mail::assertQueued(NewMatchPosted::class, fn (NewMatchPosted $mail): bool => $mail->hasTo($match->email));
    Mail::assertNotQueued(NewMatchPosted::class, fn (NewMatchPosted $mail): bool => $mail->hasTo($tooCheap->email));
});

it('notifies a sport follower once even when a saved search also matches', function () {
    $discipline = Discipline::factory()->create();
    $event = Event::factory()->create(['title' => 'Followed Sport Match']);
    $event->syncDisciplines([$discipline->id], $discipline->id);
    $shooter = User::factory()->pro()->create();

    Follow::query()->create([
        'user_id' => $shooter->id,
        'followable_type' => 'discipline',
        'followable_id' => $discipline->id,
    ]);
    SavedSearch::query()->create([
        'user_id' => $shooter->id,
        'name' => 'That sport',
        'params' => ['discipline' => $discipline->slug],
    ]);

    app(AnnounceNewMatch::class)->announce($event);
    app(AnnounceNewMatch::class)->announce($event->fresh());

    Bus::assertDispatchedTimes(SendPushNotification::class, 1);
    Mail::assertQueued(NewMatchPosted::class, 1);
});

it('pushes but does not email when match alerts are off', function () {
    $event = Event::factory()->create();
    $pushOnly = User::factory()->pro()->create(['emails_match_alerts_enabled' => false]);

    Follow::query()->create([
        'user_id' => $pushOnly->id,
        'followable_type' => 'organisation',
        'followable_id' => $event->host_organisation_id,
    ]);

    app(AnnounceNewMatch::class)->announce($event);

    Bus::assertDispatched(SendPushNotification::class, fn (SendPushNotification $job): bool => $job->userId === $pushOnly->id);
    Mail::assertNotQueued(NewMatchPosted::class);
});

it('does not tell the person who posted the match', function () {
    $author = User::factory()->create();
    $event = Event::factory()->create(['created_by' => $author->id]);

    Follow::query()->create([
        'user_id' => $author->id,
        'followable_type' => 'organisation',
        'followable_id' => $event->host_organisation_id,
    ]);

    app(AnnounceNewMatch::class)->announce($event);

    Bus::assertNotDispatched(SendPushNotification::class);
    Mail::assertNothingQueued();
});

it('holds the alert while the match is still in review', function () {
    $event = Event::factory()->create([
        'title' => 'Waiting On Review',
        'status' => EventStatus::Planned,
        'publication' => EventPublication::PendingReview,
        'confirmed_at' => null,
    ]);
    $follower = User::factory()->pro()->create();

    Follow::query()->create([
        'user_id' => $follower->id,
        'followable_type' => 'organisation',
        'followable_id' => $event->host_organisation_id,
    ]);

    app(AnnounceNewMatch::class)->announce($event);

    Mail::assertNothingQueued();
    expect($event->fresh()->match_alerts_sent_at)->toBeNull();

    $event->forceFill(['publication' => EventPublication::Published])->save();

    Mail::assertQueued(NewMatchPosted::class, fn (NewMatchPosted $mail): bool => $mail->hasTo($follower->email));
});
