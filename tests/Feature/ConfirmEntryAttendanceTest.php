<?php

use App\Enums\EntryStatus;
use App\Enums\Plan;
use App\Models\AttendedEvent;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\EventResult;
use App\Models\User;
use App\Services\AttendedEvents\ConfirmEntryAttendance;

function eventWithEntryFixture(): Event
{
    $discipline = Discipline::factory()->create(['is_published' => true]);
    $event = Event::factory()->create();
    $event->syncDisciplines([$discipline->id], $discipline->id);

    return $event->refresh();
}

it('creates a director-confirmed log entry for an entered shooter', function () {
    $event = eventWithEntryFixture();
    $shooter = User::factory()->create();
    $director = User::factory()->create();

    $entry = EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'division' => 'Open',
        'status' => EntryStatus::Entered,
    ]);

    ConfirmEntryAttendance::confirm($event, $entry, $director->id);

    $log = AttendedEvent::query()
        ->where('user_id', $shooter->id)
        ->where('event_id', $event->id)
        ->firstOrFail();

    expect($log->director_confirmed_at)->not->toBeNull()
        ->and($log->director_confirmed_by)->toBe($director->id)
        ->and($log->event_name_snapshot)->toBe($event->title)
        ->and($log->event_date)->not->toBeNull()
        ->and($log->division)->toBe('Open');
});

it('is idempotent — confirming the same entry twice yields one log row', function () {
    $event = eventWithEntryFixture();
    $shooter = User::factory()->create();

    $entry = EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
    ]);

    ConfirmEntryAttendance::confirm($event, $entry, null);
    ConfirmEntryAttendance::confirm($event, $entry, null);

    expect(AttendedEvent::query()->where('user_id', $shooter->id)->count())->toBe(1);
});

it('preserves score data from a prior results CSV when confirming the entry afterwards', function () {
    $event = eventWithEntryFixture();
    $shooter = User::factory()->create();

    // CSV import landed first — EventResultObserver stamped the log row with a score.
    EventResult::query()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'display_name' => $shooter->name,
        'division' => 'Production',
        'placing' => 3,
        'score' => 185.5,
    ]);

    $entry = EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'division' => 'Open', // deliberately different from the CSV
    ]);

    ConfirmEntryAttendance::confirm($event, $entry, null);

    $log = AttendedEvent::query()
        ->where('user_id', $shooter->id)
        ->firstOrFail();

    // The results-CSV division wins — organiser confirming attendance should not clobber the score sheet.
    expect($log->division)->toBe('Production')
        ->and((float) $log->score)->toBe(185.5)
        ->and($log->placing)->toBe(3);
});

it('release() clears the director stamp but keeps the log row', function () {
    $event = eventWithEntryFixture();
    $shooter = User::factory()->create();

    $entry = EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
    ]);

    ConfirmEntryAttendance::confirm($event, $entry, null);
    ConfirmEntryAttendance::release($entry);

    $log = AttendedEvent::query()->where('user_id', $shooter->id)->firstOrFail();

    expect($log->director_confirmed_at)->toBeNull()
        ->and($log->director_confirmed_by)->toBeNull()
        ->and($log->event_name_snapshot)->toBe($event->title); // snapshot survives
});

it('release() is safe when the shooter has no log row yet', function () {
    $event = eventWithEntryFixture();
    $shooter = User::factory()->create();

    $entry = EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
    ]);

    // No confirm first — release should just no-op.
    ConfirmEntryAttendance::release($entry);

    expect(AttendedEvent::query()->count())->toBe(0);
});

it('bypasses the free-plan slot cap for director-confirmed entries', function () {
    $event = eventWithEntryFixture();
    $shooter = User::factory()->create(); // UserFactory default is Free

    $cap = (int) config('plans.'.Plan::Free->value.'.attended_events_slots');
    expect($cap)->toBeGreaterThan(0);

    // Fill the cap with self-logged (non-director) entries first.
    for ($i = 0; $i < $cap; $i++) {
        AttendedEvent::query()->create([
            'user_id' => $shooter->id,
            'event_name_snapshot' => 'Self logged '.$i,
            'event_date' => now()->subDays($i + 1)->toDateString(),
        ]);
    }

    $entry = EventEntry::factory()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
    ]);

    ConfirmEntryAttendance::confirm($event, $entry, null);

    // Director-confirmed row slipped through on top of the capped self-logs.
    expect(AttendedEvent::query()->where('user_id', $shooter->id)->count())->toBe($cap + 1);
});
