<?php

use App\Models\AttendedEvent;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\User;
use App\Services\EventResults\ImportEventResults;

function resultsCsvFixture(array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'er-').'.csv';
    $handle = fopen($path, 'w');
    fputcsv($handle, ImportEventResults::COLUMNS);
    foreach ($rows as $row) {
        fputcsv($handle, $row);
    }
    fclose($handle);

    return $path;
}

function eventWithDiscipline(): Event
{
    $discipline = Discipline::factory()->create(['is_published' => true]);
    $event = Event::factory()->create();
    $event->syncDisciplines([$discipline->id], $discipline->id);

    return $event->refresh();
}

it('creates results from a CSV and links rows whose email matches an account', function () {
    $event = eventWithDiscipline();
    $shooter = User::factory()->create(['email' => 'anna@example.test']);

    $path = resultsCsvFixture([
        ['Anna Shooter', 'anna@example.test', 'Open', 1, 24, '482.3'],
        ['Walk-in Guest', '', 'Standard', 2, 24, '477.1'],
    ]);

    $result = app(ImportEventResults::class)->handle($event, $path);

    expect($result->created)->toBe(2)
        ->and($result->updated)->toBe(0)
        ->and($result->skipped)->toBe(0)
        ->and($result->logged)->toBe(1)
        ->and(EventResult::query()->where('event_id', $event->id)->count())->toBe(2);

    $linked = EventResult::query()->where('event_id', $event->id)->where('user_id', $shooter->id)->sole();
    expect($linked->display_name)->toBe('Anna Shooter')
        ->and($linked->placing)->toBe(1)
        ->and($linked->score)->toBe('482.3');

    $unlinked = EventResult::query()->where('event_id', $event->id)->whereNull('user_id')->sole();
    expect($unlinked->display_name)->toBe('Walk-in Guest');

    unlink($path);
});

it('re-importing the same CSV updates matching rows instead of duplicating them', function () {
    $event = eventWithDiscipline();
    User::factory()->create(['email' => 'anna@example.test']);

    $importer = app(ImportEventResults::class);

    $firstPath = resultsCsvFixture([
        ['Anna Shooter', 'anna@example.test', 'Open', 2, 24, '470.1'],
    ]);
    $importer->handle($event, $firstPath);
    unlink($firstPath);

    $secondPath = resultsCsvFixture([
        ['Anna Shooter', 'anna@example.test', 'Open', 1, 24, '482.3'],
    ]);
    $result = $importer->handle($event, $secondPath);

    expect($result->created)->toBe(0)
        ->and($result->updated)->toBe(1)
        ->and(EventResult::query()->where('event_id', $event->id)->count())->toBe(1)
        ->and(EventResult::query()->where('event_id', $event->id)->sole()->placing)->toBe(1);

    unlink($secondPath);
});

it('skips rows with a missing name instead of hard-failing the file', function () {
    $event = eventWithDiscipline();

    $path = resultsCsvFixture([
        ['', 'ghost@example.test', 'Open', 1, 10, '100'],
        ['Real Shooter', '', 'Open', 2, 10, '95'],
    ]);

    $result = app(ImportEventResults::class)->handle($event, $path);

    expect($result->created)->toBe(1)
        ->and($result->skipped)->toBe(1)
        ->and($result->errors[0]['row'])->toBe(2)
        ->and(EventResult::query()->where('event_id', $event->id)->count())->toBe(1);

    unlink($path);
});

it('mirrors a linked result into the shooter log with the event snapshot and a director tick', function () {
    $event = eventWithDiscipline();
    $shooter = User::factory()->create(['email' => 'anna@example.test']);

    $path = resultsCsvFixture([
        ['Anna Shooter', 'anna@example.test', 'Open', 1, 30, '490.2'],
    ]);

    app(ImportEventResults::class)->handle($event, $path);

    $log = AttendedEvent::query()->where('user_id', $shooter->id)->sole();

    expect($log->event_id)->toBe($event->id)
        ->and($log->event_name_snapshot)->toBe($event->title)
        ->and($log->division)->toBe('Open')
        ->and($log->placing)->toBe(1)
        ->and($log->field_size)->toBe(30)
        ->and($log->score)->toBe('490.2')
        ->and($log->director_confirmed_at)->not->toBeNull();

    unlink($path);
});
