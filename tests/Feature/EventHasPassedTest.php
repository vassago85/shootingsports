<?php

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Support\Carbon;

it('reports future events as not passed', function () {
    $event = Event::factory()->create([
        'starts_at' => now()->addDays(3),
        'ends_at' => now()->addDays(3)->addHours(6),
        'status' => EventStatus::Confirmed,
    ]);

    expect($event->hasPassed())->toBeFalse();
});

it('reports single-day events as passed after the day', function () {
    $event = Event::factory()->create([
        'starts_at' => now()->subDay(),
        'ends_at' => null,
        'status' => EventStatus::Confirmed,
    ]);

    expect($event->hasPassed())->toBeTrue();
});

it('keeps an all-day event running until the end of its Johannesburg date', function () {
    $event = Event::factory()->create([
        'starts_at' => '2026-11-30 00:00:00',
        'ends_at' => null,
        'all_day' => true,
        'status' => EventStatus::Confirmed,
    ]);

    // 23:59:59 local — the shoot is still on, nothing to log yet.
    Carbon::setTestNow(Carbon::create(2026, 11, 30, 23, 59, 59, 'Africa/Johannesburg'));
    expect($event->hasPassed())->toBeFalse();

    // One second later — the day has rolled over and the log opens.
    Carbon::setTestNow(Carbon::create(2026, 12, 1, 0, 0, 1, 'Africa/Johannesburg'));
    expect($event->hasPassed())->toBeTrue();

    Carbon::setTestNow();
});

it('uses the exact end timestamp for a timed event, no end-of-day rounding', function () {
    $event = Event::factory()->create([
        'starts_at' => '2026-11-30 09:00:00',
        'ends_at' => '2026-11-30 13:30:00',
        'all_day' => false,
        'status' => EventStatus::Confirmed,
    ]);

    Carbon::setTestNow(Carbon::create(2026, 11, 30, 13, 29, 59, 'Africa/Johannesburg'));
    expect($event->hasPassed())->toBeFalse();

    Carbon::setTestNow(Carbon::create(2026, 11, 30, 13, 30, 1, 'Africa/Johannesburg'));
    expect($event->hasPassed())->toBeTrue();

    Carbon::setTestNow();
});

it('treats a Completed status as passed even while the clock is still before the date', function () {
    $event = Event::factory()->create([
        'starts_at' => '2027-01-15 00:00:00',
        'ends_at' => null,
        'all_day' => true,
        'status' => EventStatus::Completed,
    ]);

    Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 0, 0, 'Africa/Johannesburg'));
    expect($event->hasPassed())->toBeTrue();

    Carbon::setTestNow();
});

it('keeps multi-day events "not passed" while ends_at is still in the future', function () {
    $event = Event::factory()->create([
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDay(),
        'status' => EventStatus::Confirmed,
    ]);

    expect($event->hasPassed())->toBeFalse();
});

it('treats Cancelled or Completed events as passed regardless of date', function () {
    $future = now()->addWeek();

    $cancelled = Event::factory()->create([
        'starts_at' => $future,
        'ends_at' => $future,
        'status' => EventStatus::Cancelled,
    ]);
    $completed = Event::factory()->create([
        'starts_at' => $future,
        'ends_at' => $future,
        'status' => EventStatus::Completed,
    ]);

    expect($cancelled->hasPassed())->toBeTrue()
        ->and($completed->hasPassed())->toBeTrue();
});
