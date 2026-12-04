<?php

use App\Enums\Plan;
use App\Models\AttendedEvent;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\User;

function eventForLogSync(): Event
{
    $discipline = Discipline::factory()->create(['is_published' => true]);
    $event = Event::factory()->create();
    $event->syncDisciplines([$discipline->id], $discipline->id);

    return $event->refresh();
}

it('creates a shooter log entry when a linked EventResult is created', function () {
    $event = eventForLogSync();
    $shooter = User::factory()->create();

    EventResult::query()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'display_name' => $shooter->name,
        'division' => 'Open',
        'placing' => 1,
    ]);

    expect(AttendedEvent::query()->where('user_id', $shooter->id)->count())->toBe(1);
});

it('does not create a shooter log entry for an unlinked (display-name only) result', function () {
    $event = eventForLogSync();

    EventResult::query()->create([
        'event_id' => $event->id,
        'user_id' => null,
        'display_name' => 'Walk-in Guest',
        'placing' => 7,
    ]);

    expect(AttendedEvent::query()->count())->toBe(0);
});

it('updates the shooter log entry when the result is edited rather than duplicating', function () {
    $event = eventForLogSync();
    $shooter = User::factory()->create();

    $result = EventResult::query()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'display_name' => $shooter->name,
        'placing' => 5,
    ]);

    $result->update(['placing' => 1]);

    $log = AttendedEvent::query()->where('user_id', $shooter->id)->sole();
    expect($log->placing)->toBe(1);
});

it('keeps the shooter log entry when the secretary deletes the result row', function () {
    // A match still happened, even if the secretary corrects their
    // own result list later. The shooter's log is the source of
    // truth for "I was there"; we do not retroactively wipe it.
    $event = eventForLogSync();
    $shooter = User::factory()->create();

    $result = EventResult::query()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'display_name' => $shooter->name,
    ]);

    $result->delete();

    expect(AttendedEvent::query()->where('user_id', $shooter->id)->count())->toBe(1);
});

it('bypasses the free-plan slot cap for director-confirmed log entries', function () {
    // Fill up the shooter's log to the free-plan cap manually so the
    // AttendedEvent::creating() observer would normally reject the
    // next row. A director-confirmed CSV upload must still land.
    $event = eventForLogSync();
    $shooter = User::factory()->create();

    $cap = (int) config('plans.'.Plan::Free->value.'.attended_events_slots');

    for ($i = 0; $i < $cap; $i++) {
        AttendedEvent::query()->create([
            'user_id' => $shooter->id,
            'event_name_snapshot' => 'Self logged #'.$i,
            'event_date' => '2026-01-0'.(($i % 9) + 1),
        ]);
    }

    EventResult::query()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'display_name' => $shooter->name,
        'placing' => 1,
    ]);

    expect(AttendedEvent::query()->where('user_id', $shooter->id)->count())->toBe($cap + 1);
});
