<?php

use App\Mail\WeeklyDigest;
use App\Models\Event;
use App\Models\Follow;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    Mail::fake();
    Carbon::setTestNow(Carbon::parse('2026-11-23 08:00:00', 'Africa/Johannesburg'));
});

afterEach(function (): void {
    Carbon::setTestNow();
});

it('queues one Monday digest for opted-in followers and skips a second run the same week', function () {
    $soon = Event::factory()->create([
        'title' => 'Wednesday Club Shoot',
        'starts_at' => Carbon::parse('2026-11-25 09:00:00', 'Africa/Johannesburg'),
    ]);
    Event::factory()->create([
        'title' => 'January Far Match',
        'host_organisation_id' => $soon->host_organisation_id,
        'starts_at' => Carbon::parse('2027-01-20 09:00:00', 'Africa/Johannesburg'),
    ]);
    $shooter = User::factory()->create([
        'emails_weekly_digest_enabled' => true,
        'emails_marketing_enabled' => true,
    ]);
    User::factory()->create([
        'emails_weekly_digest_enabled' => false,
        'emails_marketing_enabled' => true,
    ]);

    Follow::query()->create([
        'user_id' => $shooter->id,
        'followable_type' => 'organisation',
        'followable_id' => $soon->host_organisation_id,
    ]);

    $this->artisan('alerts:weekly-digest')->assertSuccessful();
    $this->artisan('alerts:weekly-digest')->assertSuccessful();

    Mail::assertQueued(WeeklyDigest::class, 1);
    Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail) use ($shooter, $soon): bool {
        return $mail->hasTo($shooter->email)
            && $mail->eventIds === [$soon->id];
    });

    (new WeeklyDigest($shooter, [$soon->id]))->assertSeeInHtml('Wednesday Club Shoot');
});

it('does not mail a follower who has switched marketing off', function () {
    $event = Event::factory()->create([
        'starts_at' => Carbon::parse('2026-11-25 09:00:00', 'Africa/Johannesburg'),
    ]);
    $shooter = User::factory()->create([
        'emails_weekly_digest_enabled' => true,
        'emails_marketing_enabled' => false,
    ]);

    Follow::query()->create([
        'user_id' => $shooter->id,
        'followable_type' => 'organisation',
        'followable_id' => $event->host_organisation_id,
    ]);

    $this->artisan('alerts:weekly-digest')->assertSuccessful();

    Mail::assertNothingQueued();
});
