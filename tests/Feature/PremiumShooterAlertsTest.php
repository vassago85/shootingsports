<?php

use App\Enums\EventStatus;
use App\Enums\Plan;
use App\Jobs\SendPushNotification;
use App\Mail\MatchEntriesOpen;
use App\Mail\NewMatchPosted;
use App\Models\Event;
use App\Models\Follow;
use App\Models\User;
use App\Services\Alerts\AnnounceNewMatch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;

/*
 * The plan ties new-event and entries-open alerts to Pro. Free shooters
 * keep their follows and the public calendar, but neither the push nor
 * the email goes out until they upgrade. These tests cover both
 * services — AnnounceNewMatch (match posted) and the EventObserver
 * fan-out (entries open) — using the same Follow/Save fixtures.
 */

beforeEach(function (): void {
    Bus::fake([SendPushNotification::class]);
    Mail::fake();
});

it('does not send a new-match alert to a Free follower', function () {
    $event = Event::factory()->create(['title' => 'Free Follower Match']);
    $free = User::factory()->create(); // default plan = free

    Follow::query()->create([
        'user_id' => $free->id,
        'followable_type' => 'organisation',
        'followable_id' => $event->host_organisation_id,
    ]);

    app(AnnounceNewMatch::class)->announce($event);

    Bus::assertNotDispatched(SendPushNotification::class);
    Mail::assertNotQueued(NewMatchPosted::class);
});

it('sends a new-match alert to a Pro follower in the same fan-out', function () {
    $event = Event::factory()->create(['title' => 'Mixed Audience Match']);
    $free = User::factory()->create();
    $pro = User::factory()->pro()->create();

    foreach ([$free, $pro] as $user) {
        Follow::query()->create([
            'user_id' => $user->id,
            'followable_type' => 'organisation',
            'followable_id' => $event->host_organisation_id,
        ]);
    }

    app(AnnounceNewMatch::class)->announce($event);

    Bus::assertDispatchedTimes(SendPushNotification::class, 1);
    Bus::assertDispatched(SendPushNotification::class, fn (SendPushNotification $job): bool => $job->userId === $pro->id);
    Mail::assertQueued(NewMatchPosted::class, 1);
    Mail::assertQueued(NewMatchPosted::class, fn (NewMatchPosted $mail): bool => $mail->hasTo($pro->email));
    Mail::assertNotQueued(NewMatchPosted::class, fn (NewMatchPosted $mail): bool => $mail->hasTo($free->email));
});

it('does not send an entries-open alert to a Free saver', function () {
    $event = Event::factory()->create(['status' => EventStatus::Confirmed]);
    $free = User::factory()->create([
        'emails_marketing_enabled' => true,
        'emails_match_alerts_enabled' => true,
    ]);
    $free->savedEvents()->attach($event);

    $event->forceFill(['status' => EventStatus::EntriesOpen])->save();

    Bus::assertNotDispatched(SendPushNotification::class);
    Mail::assertNotQueued(MatchEntriesOpen::class);
});

it('sends the entries-open alert to the Pro saver only when the audience is mixed', function () {
    $event = Event::factory()->create(['status' => EventStatus::Confirmed]);
    $free = User::factory()->create([
        'emails_marketing_enabled' => true,
        'emails_match_alerts_enabled' => true,
    ]);
    $pro = User::factory()->pro()->create([
        'emails_marketing_enabled' => true,
        'emails_match_alerts_enabled' => true,
    ]);

    $free->savedEvents()->attach($event);
    $pro->savedEvents()->attach($event);

    $event->forceFill(['status' => EventStatus::EntriesOpen])->save();

    Bus::assertDispatchedTimes(SendPushNotification::class, 1);
    Bus::assertDispatched(SendPushNotification::class, fn (SendPushNotification $job): bool => $job->userId === $pro->id);
    Mail::assertQueued(MatchEntriesOpen::class, 1);
    Mail::assertQueued(MatchEntriesOpen::class, fn (MatchEntriesOpen $mail): bool => $mail->hasTo($pro->email));
});

it('alerts a Free saver on the next entries-open flip if they upgrade in between', function () {
    $event = Event::factory()->create(['status' => EventStatus::Confirmed]);
    $shooter = User::factory()->create([
        'emails_marketing_enabled' => true,
        'emails_match_alerts_enabled' => true,
    ]);
    $shooter->savedEvents()->attach($event);

    // First open: Free — no alert, pivot stays null so the next flip
    // still has a chance.
    $event->forceFill(['status' => EventStatus::EntriesOpen])->save();
    Bus::assertNotDispatched(SendPushNotification::class);

    $event->refresh()->forceFill(['status' => EventStatus::Planned])->save();

    // Shooter upgrades before entries re-open.
    $shooter->forceFill(['plan' => Plan::Pro->value])->save();

    $event->refresh()->forceFill(['status' => EventStatus::EntriesOpen])->save();

    Bus::assertDispatchedTimes(SendPushNotification::class, 1);
    Bus::assertDispatched(SendPushNotification::class, fn (SendPushNotification $job): bool => $job->userId === $shooter->id);
    Mail::assertQueued(MatchEntriesOpen::class, 1);
});
