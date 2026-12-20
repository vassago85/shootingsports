<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EntryStatus;
use App\Enums\MembershipStatus;
use App\Enums\OrganisationUserRole;
use App\Http\Controllers\Controller;
use App\Models\AttendedEvent;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\Organisation;
use App\Models\TeamEntry;
use App\Models\User;
use App\Services\AttendedEvents\ConfirmEntryAttendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Phone entries list for a match the signed-in director runs.
 * The desk stays the place for the full register. This endpoint
 * returns names, divisions, payment state, and attendance, and it
 * withholds team-member ID numbers.
 */
class ManagedEventEntryController extends Controller
{
    public function index(Request $request, int $eventId): JsonResponse
    {
        $event = $this->managedPaidEvent($request->user(), $eventId);

        $confirmedUserIds = AttendedEvent::query()
            ->where('event_id', $event->id)
            ->whereNotNull('director_confirmed_at')
            ->pluck('user_id')
            ->all();

        $entries = $event->entries()
            ->with('user:id,name,email')
            ->where('status', '!=', EntryStatus::Withdrawn->value)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (EventEntry $entry): array => [
                'id' => $entry->id,
                'shooter_name' => $entry->user?->name,
                'shooter_email' => $entry->user?->email,
                'division' => $entry->division,
                'status' => $entry->status?->value,
                'status_label' => $entry->status?->getLabel(),
                'payment_status' => $entry->payment_status?->value,
                'payment_label' => $entry->payment_status?->getLabel(),
                'entered_at' => $entry->created_at?->toIso8601String(),
                'attendance_confirmed' => in_array($entry->user_id, $confirmedUserIds, true),
            ])
            ->values()
            ->all();

        $teamEntries = $event->teamEntries()
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (TeamEntry $entry): array => [
                'id' => $entry->id,
                'team_name' => $entry->team_name,
                'captain_name' => $entry->captain_name,
                'captain_email' => $entry->captain_email,
                'captain_phone' => $entry->captain_phone,
                'member_count' => is_array($entry->members) ? count($entry->members) : 0,
                'has_proof_of_payment' => filled($entry->proof_of_payment_path),
                'submitted_at' => $entry->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return response()->json([
            'data' => [
                'event_id' => $event->id,
                'title' => $event->title,
                'entries' => $entries,
                'team_entries' => $teamEntries,
            ],
        ]);
    }

    public function confirmAttendance(Request $request, int $eventId, int $entryId): JsonResponse
    {
        $event = $this->managedPaidEvent($request->user(), $eventId);

        $entry = $event->entries()->whereKey($entryId)->firstOrFail();

        if ($entry->status !== EntryStatus::Entered) {
            abort(422, 'Only an entered shooter can be marked attended.');
        }

        ConfirmEntryAttendance::confirm($event, $entry, $request->user()->id);

        return response()->json([
            'id' => $entry->id,
            'attendance_confirmed' => true,
        ]);
    }

    private function managedPaidEvent(User $user, int $eventId): Event
    {
        $event = Event::query()->with('hostOrganisation')->findOrFail($eventId);
        $organisation = $event->hostOrganisation;

        if (! $organisation instanceof Organisation || ! $this->runsMatchesFor($user, $organisation)) {
            abort(403);
        }

        if (! $organisation->allowsClubFeature('entry_alerts')) {
            abort(403, 'Match entries are part of the club subscription.');
        }

        return $event;
    }

    private function runsMatchesFor(User $user, Organisation $organisation): bool
    {
        if ($user->is_staff) {
            return true;
        }

        $roles = array_map(
            fn (OrganisationUserRole $role): string => $role->value,
            OrganisationUserRole::canManageEvents(),
        );

        return $user->organisationMemberships()
            ->where('organisation_id', $organisation->id)
            ->where('status', MembershipStatus::Approved->value)
            ->whereIn('role', $roles)
            ->exists();
    }
}
