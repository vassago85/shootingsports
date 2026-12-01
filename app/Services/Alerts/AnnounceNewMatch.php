<?php

namespace App\Services\Alerts;

use App\Enums\EmailCategory;
use App\Enums\EventPublication;
use App\Jobs\SendPushNotification;
use App\Mail\NewMatchPosted;
use App\Models\Event;
use App\Models\Follow;
use App\Models\SavedSearch;
use App\Models\User;
use App\Queries\PublicEventQuery;
use App\Support\EmailPreferences;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Tells shooters once when a match first appears on the public calendar
 * and matches a club, range, or sport they follow, or a search they saved.
 */
final class AnnounceNewMatch
{
    public function announce(Event $event): void
    {
        $event->refresh();

        if ($event->match_alerts_sent_at !== null || ! $this->isListable($event)) {
            return;
        }

        $claimed = Event::query()
            ->whereKey($event->id)
            ->whereNull('match_alerts_sent_at')
            ->update(['match_alerts_sent_at' => now()]);

        if ($claimed === 0) {
            return;
        }

        $event->match_alerts_sent_at = now();

        foreach (array_keys($this->recipientIds($event)) as $userId) {
            $user = User::query()->find($userId);

            if (! $user instanceof User) {
                continue;
            }

            // New-match alerts are a Pro feature: follows and the
            // public calendar stay free, but the mail + push notice
            // only goes to paid shooters. An upgrade starts alerts
            // for follows the user already has.
            if (! $user->isPro()) {
                continue;
            }

            SendPushNotification::dispatch(
                userId: $user->id,
                title: 'New match',
                body: $event->title ?? 'A match was just posted',
                data: [
                    'type' => 'event.posted',
                    'event_id' => $event->id,
                    'event_slug' => $event->slug,
                ],
            );

            if (EmailPreferences::canSend($user, EmailCategory::MatchAlerts)) {
                Mail::to($user)->queue(new NewMatchPosted($user, $event));
            }
        }
    }

    private function isListable(Event $event): bool
    {
        if (in_array($event->publication, [EventPublication::PendingReview, EventPublication::Rejected], true)) {
            return false;
        }

        return Event::query()->upcoming()->whereKey($event->id)->exists();
    }

    /**
     * @return array<int, true>
     */
    private function recipientIds(Event $event): array
    {
        $ids = [];

        foreach ($this->followerIds($event) as $userId) {
            $ids[$userId] = true;
        }

        SavedSearch::query()
            ->orderBy('id')
            ->select(['id', 'user_id', 'params'])
            ->chunkById(200, function ($searches) use ($event, &$ids): void {
                foreach ($searches as $search) {
                    if (isset($ids[$search->user_id])) {
                        continue;
                    }

                    if ($this->searchMatches($search, $event)) {
                        $ids[$search->user_id] = true;
                    }
                }
            });

        if ($event->created_by !== null) {
            unset($ids[$event->created_by]);
        }

        return $ids;
    }

    /**
     * @return list<int>
     */
    private function followerIds(Event $event): array
    {
        $disciplineIds = $event->disciplines()->pluck('disciplines.id')->all();

        if ($event->host_organisation_id === null && $disciplineIds === [] && $event->venue_id === null) {
            return [];
        }

        return Follow::query()
            ->where(function (Builder $query) use ($event, $disciplineIds): void {
                $started = false;

                if ($event->host_organisation_id !== null) {
                    $query->where(function (Builder $organisation) use ($event): void {
                        $organisation->where('followable_type', 'organisation')
                            ->where('followable_id', $event->host_organisation_id);
                    });
                    $started = true;
                }

                if ($disciplineIds !== []) {
                    $discipline = function (Builder $inner) use ($disciplineIds): void {
                        $inner->where('followable_type', 'discipline')
                            ->whereIn('followable_id', $disciplineIds);
                    };

                    $started ? $query->orWhere($discipline) : $query->where($discipline);
                    $started = true;
                }

                if ($event->venue_id !== null) {
                    $venue = function (Builder $inner) use ($event): void {
                        $inner->where('followable_type', 'venue')
                            ->where('followable_id', $event->venue_id);
                    };

                    $started ? $query->orWhere($venue) : $query->where($venue);
                }
            })
            ->pluck('user_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function searchMatches(SavedSearch $search, Event $event): bool
    {
        $params = is_array($search->params) ? $search->params : [];
        $query = PublicEventQuery::fromRequest(Request::create('/', 'GET', $params));
        $query->eventIds = [$event->id];

        return $query->get()->contains(fn (Event $match): bool => $match->id === $event->id);
    }
}
