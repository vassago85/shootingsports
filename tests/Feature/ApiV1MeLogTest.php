<?php

use App\Models\AttendedEvent;
use App\Models\Event;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->token = $this->user->createToken('test')->plainTextToken;
});

it('rejects the attendance log without a bearer token', function (): void {
    $this->getJson('/api/v1/me/log')->assertStatus(401);
});

it('returns only the signed-in shooter rows, newest first', function (): void {
    $other = User::factory()->create();

    $older = AttendedEvent::factory()->for($this->user)->create([
        'event_date' => '2024-02-10',
        'event_name_snapshot' => 'Autumn Steel',
    ]);
    $newer = AttendedEvent::factory()->for($this->user)->create([
        'event_date' => '2026-06-15',
        'event_name_snapshot' => 'Winter Precision',
    ]);
    AttendedEvent::factory()->for($other)->create([
        'event_date' => '2026-06-20',
        'event_name_snapshot' => 'Not Mine',
    ]);

    $json = $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->getJson('/api/v1/me/log')
        ->assertOk()
        ->json();

    $ids = collect($json['data'])->pluck('id')->all();
    $names = collect($json['data'])->pluck('event_name')->all();

    expect($ids)->toBe([$newer->id, $older->id])
        ->and($names)->toBe(['Winter Precision', 'Autumn Steel']);
});

it('narrows the log by year when ?year= is given', function (): void {
    AttendedEvent::factory()->for($this->user)->create(['event_date' => '2024-02-10']);
    $current = AttendedEvent::factory()->for($this->user)->create(['event_date' => '2026-06-15']);

    $json = $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->getJson('/api/v1/me/log?year=2026')
        ->assertOk()
        ->json();

    $ids = collect($json['data'])->pluck('id')->all();

    expect($ids)->toBe([$current->id]);
});

it('includes the current year and every year with a logged match in meta.years', function (): void {
    AttendedEvent::factory()->for($this->user)->create(['event_date' => '2024-02-10']);
    AttendedEvent::factory()->for($this->user)->create(['event_date' => '2026-06-15']);

    $meta = $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->getJson('/api/v1/me/log')
        ->assertOk()
        ->json('meta');

    expect($meta['years'])->toContain(2024)
        ->and($meta['years'])->toContain(2026)
        ->and($meta['years'])->toContain((int) now()->year)
        ->and($meta['count'])->toBe(2)
        ->and($meta['current_year'])->toBe((int) now()->year);
});

it('emits the event slug when the linked event still exists', function (): void {
    $event = Event::factory()->confirmed()->create();
    AttendedEvent::factory()->for($this->user)->create([
        'event_id' => $event->id,
        'event_date' => '2026-06-15',
        'event_name_snapshot' => 'Linked Match',
    ]);
    AttendedEvent::factory()->for($this->user)->create([
        'event_id' => null,
        'event_date' => '2026-06-10',
        'event_name_snapshot' => 'Manual Entry',
    ]);

    $rows = $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->getJson('/api/v1/me/log')
        ->assertOk()
        ->json('data');

    $byName = collect($rows)->keyBy('event_name');

    expect($byName['Linked Match']['event_slug'])->toBe($event->slug)
        ->and($byName['Manual Entry']['event_slug'])->toBeNull();
});

it('renders snapshot fields even when the linked event is gone', function (): void {
    $event = Event::factory()->confirmed()->create();
    $row = AttendedEvent::factory()->for($this->user)->create([
        'event_id' => $event->id,
        'event_date' => '2026-06-15',
        'event_name_snapshot' => 'Steel Snapshot',
        'discipline_name_snapshot' => 'Steel Challenge',
        'venue_snapshot' => 'Gauteng Range',
        'host_snapshot' => 'Local Club',
    ]);

    $event->delete();

    $payload = $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->getJson('/api/v1/me/log')
        ->assertOk()
        ->json('data.0');

    expect($payload['event_name'])->toBe('Steel Snapshot')
        ->and($payload['discipline_name'])->toBe('Steel Challenge')
        ->and($payload['venue_name'])->toBe('Gauteng Range')
        ->and($payload['host_name'])->toBe('Local Club')
        ->and($payload['event_slug'])->toBeNull();
});
