<?php

namespace App\Services\Alerts;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Upcoming matches for the Monday digest.
 *
 * Same rule as the signed-in home feed: a match hosted by a followed
 * club or federation, or a followed sport whose range is in the
 * shooter's home or extra provinces.
 */
final class FollowedWeek
{
    /**
     * @return Collection<int, Event>
     */
    public function forUser(User $user, Carbon $from, Carbon $to): Collection
    {
        $follows = $user->follows()
            ->whereIn('followable_type', ['organisation', 'discipline'])
            ->get(['followable_type', 'followable_id']);

        $organisationIds = $follows
            ->where('followable_type', 'organisation')
            ->pluck('followable_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values();

        $disciplineIds = $follows
            ->where('followable_type', 'discipline')
            ->pluck('followable_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values();

        $provinces = collect([$user->home_province?->value])
            ->merge($user->extra_provinces ?? [])
            ->filter()
            ->unique()
            ->values();

        if ($organisationIds->isEmpty() && ($disciplineIds->isEmpty() || $provinces->isEmpty())) {
            return collect();
        }

        $hasBranch = false;

        $events = Event::query()
            ->upcoming()
            ->with(['venue', 'hostOrganisation'])
            ->overlapping($from, $to)
            ->where(function (Builder $outer) use ($organisationIds, $disciplineIds, $provinces, &$hasBranch): void {
                if ($organisationIds->isNotEmpty()) {
                    $outer->whereIn('host_organisation_id', $organisationIds->all());
                    $hasBranch = true;
                }

                if ($disciplineIds->isNotEmpty() && $provinces->isNotEmpty()) {
                    $discipline = function (Builder $sub) use ($disciplineIds, $provinces): void {
                        $sub->whereHas('disciplines', function (Builder $query) use ($disciplineIds): void {
                            $query->whereIn('disciplines.id', $disciplineIds->all());
                        })->whereHas('venue', function (Builder $venue) use ($provinces): void {
                            $venue->whereIn('venues.province', $provinces->all());
                        });
                    };

                    $hasBranch ? $outer->orWhere($discipline) : $outer->where($discipline);
                    $hasBranch = true;
                }
            })
            ->orderBy('starts_at')
            ->limit(8)
            ->get();

        if (! $hasBranch) {
            return collect();
        }

        return $events;
    }
}
