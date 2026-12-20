<?php

namespace App\Services\Directors;

use App\Enums\EntryStatus;
use App\Enums\MembershipStatus;
use App\Enums\OrganisationUserRole;
use App\Jobs\SendPushNotification;
use App\Mail\DirectorSignupAlert;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\Organisation;
use App\Models\TeamEntry;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Emails and pushes directors who asked to hear about match signups.
 * Only a current club subscription unlocks the alert, and only an
 * approved match-running seat receives it.
 */
class NotifyDirectorsOfSignup
{
    public function entered(EventEntry $entry): void
    {
        if ($entry->status !== EntryStatus::Entered) {
            return;
        }

        $event = $this->eventFor($entry->event_id);
        $shooter = $entry->user;

        if (! $event instanceof Event || ! $shooter instanceof User) {
            return;
        }

        $this->notify(
            event: $event,
            kind: 'entered',
            who: $shooter->name,
            exceptUserId: $shooter->id,
        );
    }

    public function withdrawn(EventEntry $entry): void
    {
        $event = $this->eventFor($entry->event_id);
        $shooter = $entry->user;

        if (! $event instanceof Event || ! $shooter instanceof User) {
            return;
        }

        $this->notify(
            event: $event,
            kind: 'withdrawn',
            who: $shooter->name,
            exceptUserId: $shooter->id,
        );
    }

    public function teamEntered(TeamEntry $entry): void
    {
        $event = $this->eventFor($entry->event_id);

        if (! $event instanceof Event) {
            return;
        }

        $this->notify(
            event: $event,
            kind: 'team',
            who: $entry->team_name,
            exceptUserId: null,
        );
    }

    private function eventFor(int $eventId): ?Event
    {
        return Event::query()
            ->with('hostOrganisation')
            ->find($eventId);
    }

    private function notify(Event $event, string $kind, string $who, ?int $exceptUserId): void
    {
        $organisation = $event->hostOrganisation;

        if (! $organisation instanceof Organisation || ! $organisation->allowsClubFeature('entry_alerts')) {
            return;
        }

        $roles = array_map(
            fn (OrganisationUserRole $role): string => $role->value,
            OrganisationUserRole::canManageEvents(),
        );

        $directors = User::query()
            ->where('director_entry_alerts_enabled', true)
            ->when($exceptUserId !== null, fn ($query) => $query->whereKeyNot($exceptUserId))
            ->whereHas('organisationMemberships', function ($query) use ($organisation, $roles): void {
                $query->where('organisation_id', $organisation->id)
                    ->where('status', MembershipStatus::Approved->value)
                    ->whereIn('role', $roles);
            })
            ->get();

        foreach ($directors as $director) {
            if (filled($director->email)) {
                Mail::to($director->email)->queue(new DirectorSignupAlert($director, $event, $kind, $who));
            }

            SendPushNotification::dispatch(
                $director->id,
                $this->pushTitle($kind, $event),
                $this->pushBody($kind, $who),
                [
                    'type' => 'director_signup',
                    'kind' => $kind,
                    'event_id' => $event->id,
                    'slug' => $event->slug,
                    'url' => $event->publicUrl(),
                ],
            );
        }
    }

    private function pushTitle(string $kind, Event $event): string
    {
        return match ($kind) {
            'entered' => 'New entry: '.$event->title,
            'withdrawn' => 'Entry withdrawn: '.$event->title,
            'team' => 'Team entry: '.$event->title,
            default => 'Match signup: '.$event->title,
        };
    }

    private function pushBody(string $kind, string $who): string
    {
        return match ($kind) {
            'entered' => $who.' entered this match.',
            'withdrawn' => $who.' withdrew from this match.',
            'team' => $who.' sent a team entry.',
            default => $who,
        };
    }
}
