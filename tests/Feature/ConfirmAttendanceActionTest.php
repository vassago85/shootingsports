<?php

use App\Enums\EntryStatus;
use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Enums\OrganisationUserRole;
use App\Filament\Desk\Resources\EventEntries\EventEntryResource;
use App\Filament\Desk\Resources\EventEntries\Pages\ManageEventEntries;
use App\Models\AttendedEvent;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\Organisation;
use App\Models\User;
use Livewire\Livewire;

/*
 * Desk confirm-attendance action for the NATSHOOT / SA Hunters
 * supporting letter. The host-club event manager presses "Confirm
 * attendance" on an entry, and the matching AttendedEvent row gets
 * director_confirmed_at + director_confirmed_by filled in. Unmanaged
 * events must not expose the action.
 */

beforeEach(function (): void {
    config()->set('coming-soon.enabled', false);
});

it('confirms attendance from the event-entries desk for a managed event', function () {
    $director = User::factory()->matchDirector()->create(['is_staff' => false]);
    $host = Organisation::factory()->clubPlan()->create();
    $host->users()->attach($director->id, [
        'role' => OrganisationUserRole::MatchDirector,
        'granted_at' => now(),
    ]);

    $event = Event::factory()->create([
        'host_organisation_id' => $host->id,
        'accepts_platform_entries' => true,
        'status' => EventStatus::EntriesOpen,
        'publication' => EventPublication::Published,
    ]);

    $shooter = User::factory()->pro()->create(['dedicated_body' => 'natshoot']);
    $entry = EventEntry::query()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'status' => EntryStatus::Entered->value,
        'payment_status' => 'external',
    ]);

    Livewire::actingAs($director)
        ->test(ManageEventEntries::class)
        ->callTableAction('confirmAttendance', $entry);

    $attended = AttendedEvent::query()
        ->where('user_id', $shooter->id)
        ->where('event_id', $event->id)
        ->first();

    expect($attended)->not->toBeNull()
        ->and($attended->director_confirmed_at)->not->toBeNull()
        ->and($attended->director_confirmed_by)->toBe($director->id)
        ->and($attended->event_name_snapshot)->toBe($event->title);
});

it('hides the confirm action for an event the viewer does not manage', function () {
    $director = User::factory()->matchDirector()->create(['is_staff' => false]);

    // A completely unrelated club hosts the event — the director does
    // not sit on its memberships, so the resource must not list the
    // entry at all (EventEntryResource::getEloquentQuery filters it).
    $host = Organisation::factory()->clubPlan()->create();

    $event = Event::factory()->create([
        'host_organisation_id' => $host->id,
        'accepts_platform_entries' => true,
        'status' => EventStatus::EntriesOpen,
        'publication' => EventPublication::Published,
    ]);

    $shooter = User::factory()->pro()->create();
    EventEntry::query()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'status' => EntryStatus::Entered->value,
        'payment_status' => 'external',
    ]);

    // The director can see no entries, so the resource query returns
    // nothing. canViewAny is also false until they manage something.
    $this->actingAs($director);
    expect(EventEntryResource::canViewAny())->toBeFalse();
});
