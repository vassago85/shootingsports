<?php

use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Jobs\SendPushNotification;
use App\Jobs\SendSavedEventChangeAlerts;
use App\Mail\SavedEventChanged;
use App\Models\Event;
use App\Models\EventChangeNotice;
use App\Models\EventChangeNoticeRecipient;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    config()->set('coming-soon.enabled', false);
    Bus::fake([SendPushNotification::class]);
    Mail::fake();
});

it('dispatches one SendSavedEventChangeAlerts job per material change on a published event', function (): void {
    Bus::fake();

    $event = Event::factory()->confirmed()->create([
        'starts_at' => now()->addDays(14),
        'publication' => EventPublication::Published,
    ]);

    $event->refresh()->forceFill([
        'starts_at' => now()->addDays(21),
    ])->save();

    Bus::assertDispatchedTimes(SendSavedEventChangeAlerts::class, 1);
    Bus::assertDispatched(SendSavedEventChangeAlerts::class, function (SendSavedEventChangeAlerts $job) use ($event): bool {
        return $job->eventId === $event->id
            && $job->cancelled === false
            && collect($job->changes)->contains(fn (array $c): bool => $c['label'] === 'Starts');
    });
});

it('does not dispatch a change alert for a draft edit', function (): void {
    Bus::fake();

    $event = Event::factory()->draft()->create([
        'starts_at' => now()->addDays(10),
        'publication' => EventPublication::Draft,
    ]);

    $event->refresh()->forceFill([
        'starts_at' => now()->addDays(12),
    ])->save();

    Bus::assertNotDispatched(SendSavedEventChangeAlerts::class);
});

it('does not dispatch a change alert when only a non-material field changes', function (): void {
    Bus::fake();

    $event = Event::factory()->confirmed()->create([
        'starts_at' => now()->addDays(14),
        'publication' => EventPublication::Published,
    ]);

    $event->refresh()->forceFill([
        'description' => 'Updated description text for the match.',
    ])->save();

    Bus::assertNotDispatched(SendSavedEventChangeAlerts::class);
});

it('mails eligible savers once and skips opted-out and unsubscribed users', function (): void {
    $event = Event::factory()->confirmed()->create([
        'starts_at' => now()->addDays(14),
        'publication' => EventPublication::Published,
    ]);

    $wants = User::factory()->create([
        'emails_marketing_enabled' => true,
        'emails_saved_change_alerts_enabled' => true,
    ]);
    $optedOut = User::factory()->create([
        'emails_marketing_enabled' => true,
        'emails_saved_change_alerts_enabled' => false,
    ]);
    $unsubscribed = User::factory()->create([
        'emails_marketing_enabled' => false,
        'emails_saved_change_alerts_enabled' => true,
    ]);

    foreach ([$wants, $optedOut, $unsubscribed] as $user) {
        $user->savedEvents()->attach($event);
    }

    $newVenue = Venue::factory()->create();

    (new SendSavedEventChangeAlerts(
        eventId: $event->id,
        changeHash: 'hash-abc',
        changes: [['label' => 'Venue', 'from' => 'Old', 'to' => $newVenue->name]],
        cancelled: false,
    ))->handle();

    Mail::assertQueued(SavedEventChanged::class, 1);
    Mail::assertQueued(SavedEventChanged::class, fn (SavedEventChanged $mail): bool => $mail->hasTo($wants->email));
    Mail::assertNotQueued(SavedEventChanged::class, fn (SavedEventChanged $mail): bool => $mail->hasTo($optedOut->email) || $mail->hasTo($unsubscribed->email));

    expect(EventChangeNoticeRecipient::query()->count())->toBe(1);
});

it('is idempotent across retries of the same change', function (): void {
    $event = Event::factory()->confirmed()->create([
        'starts_at' => now()->addDays(14),
        'publication' => EventPublication::Published,
    ]);

    $user = User::factory()->create([
        'emails_marketing_enabled' => true,
        'emails_saved_change_alerts_enabled' => true,
    ]);
    $user->savedEvents()->attach($event);

    $changes = [['label' => 'Starts', 'from' => 'Monday', 'to' => 'Tuesday']];

    $job = fn (): SendSavedEventChangeAlerts => new SendSavedEventChangeAlerts(
        eventId: $event->id,
        changeHash: 'hash-xyz',
        changes: $changes,
        cancelled: false,
    );

    $job()->handle();
    $job()->handle();
    $job()->handle();

    Mail::assertQueued(SavedEventChanged::class, 1);
    expect(EventChangeNotice::query()->count())->toBe(1)
        ->and(EventChangeNoticeRecipient::query()->count())->toBe(1);
});

it('marks the alert as a cancellation when status flips to Cancelled', function (): void {
    Bus::fake();

    $event = Event::factory()->confirmed()->create([
        'starts_at' => now()->addDays(14),
        'publication' => EventPublication::Published,
    ]);

    $event->refresh()->forceFill([
        'status' => EventStatus::Cancelled,
    ])->save();

    Bus::assertDispatched(SendSavedEventChangeAlerts::class, function (SendSavedEventChangeAlerts $job) use ($event): bool {
        return $job->eventId === $event->id && $job->cancelled === true;
    });
});
