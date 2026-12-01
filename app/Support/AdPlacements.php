<?php

namespace App\Support;

use App\Enums\AdPage;
use App\Enums\Division;
use App\Enums\PlacementSlot;
use App\Models\Discipline;
use App\Models\Placement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class AdPlacements
{
    /**
     * Rotation window. Up to N concurrent brands can be booked into
     * the same slot (Dirk's commercial model caps this at three); only
     * one is picked per Johannesburg day, so each booking takes its
     * turn and no visitor sees competing banners on the same page
     * load. Change the cap in config('advertising.rotation').
     */
    protected static function maxBrandsPerSlot(): int
    {
        return max(1, (int) config('advertising.rotation.max_brands_per_slot', 3));
    }

    /**
     * Version tag baked into every cache key. The PlacementObserver
     * bumps it on save/delete so the public pages pick up the new
     * booking on the next request without a cache store flush.
     */
    public const CACHE_VERSION_KEY = 'adplacements:cache-version';

    protected static function cacheVersion(): int
    {
        return (int) (Cache::get(self::CACHE_VERSION_KEY) ?? 1);
    }

    /**
     * Bump the version. Called from PlacementObserver. Uses a
     * read-and-rewrite instead of Cache::increment because the latter
     * returns false (and does nothing) when the key is missing on
     * stores like the array / file driver.
     */
    public static function bumpCacheVersion(): void
    {
        $current = (int) (Cache::get(self::CACHE_VERSION_KEY) ?? 1);
        Cache::forever(self::CACHE_VERSION_KEY, $current + 1);
    }

    /**
     * Pick today's placement for a (page, slot, division) tuple from
     * the up-to-three concurrent bookings. The pick is a stable hash
     * of the Johannesburg date + the tuple, so:
     *
     *   - Every visitor sees the same brand all day, no refresh roulette.
     *   - Tomorrow the slot rotates to the next brand in line.
     *   - Equal rate_cents books rotate evenly over the week; higher
     *     rate_cents still wins the auction via the SQL ordering
     *     before the hash runs.
     *
     * Result is cached to the next JHB midnight so the SQL + relation
     * loads only run once per slot per day.
     *
     * @return Collection<int, Placement>
     */
    public static function for(AdPage|string $page, PlacementSlot|string $slot, int $limit = 3, Division|string|null $division = null): Collection
    {
        $pageValue = $page instanceof AdPage ? $page->value : $page;
        $slotValue = $slot instanceof PlacementSlot ? $slot->value : $slot;
        $divisionValue = $division instanceof Division ? $division->value : $division;
        $today = now('Africa/Johannesburg')->toDateString();
        $limit = max(1, $limit);

        $cacheKey = sprintf(
            'adplacements:for:v%d:%s:%s:%s:%s:%d',
            self::cacheVersion(),
            $pageValue,
            $slotValue,
            (string) ($divisionValue ?? '-'),
            $today,
            $limit,
        );

        $ids = Cache::remember(
            $cacheKey,
            self::ttlUntilNextJhbMidnight(),
            function () use ($pageValue, $slotValue, $divisionValue, $today, $limit): array {
                $candidates = Placement::query()
                    ->where('is_active', true)
                    ->whereDate('starts_on', '<=', $today)
                    ->whereDate('ends_on', '>=', $today)
                    ->when(
                        filled($divisionValue),
                        fn ($query) => $query
                            ->where('division', $divisionValue)
                            ->whereDoesntHave('disciplines'),
                    )
                    ->whereHas('adSlot', function ($query) use ($pageValue, $slotValue) {
                        $query->where('page', $pageValue)
                            ->where('slot', $slotValue)
                            ->where('is_active', true);
                    })
                    ->orderByDesc('rate_cents')
                    ->orderBy('id')
                    ->limit(self::maxBrandsPerSlot())
                    ->pluck('id')
                    ->all();

                return self::rotate($candidates, $pageValue, $slotValue, $divisionValue, $today, $limit);
            }
        );

        if ($ids === []) {
            return collect();
        }

        return Placement::query()
            ->with(['provider', 'adSlot'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Placement $p) => array_search($p->id, $ids, true))
            ->values();
    }

    /**
     * Rotate the candidate list by a stable hash of the rotation
     * tuple so every visitor sees the same pick for the day, and
     * return the first $limit entries from that rotated order.
     *
     * @param  list<int>  $candidates
     * @return list<int>
     */
    protected static function rotate(array $candidates, string $page, string $slot, ?string $division, string $date, int $limit): array
    {
        $count = count($candidates);

        if ($count === 0) {
            return [];
        }

        $seed = sprintf('%s|%s|%s|%s', $date, $page, $slot, (string) ($division ?? ''));
        $start = hexdec(substr(md5($seed), 0, 8)) % $count;

        $rotated = [];
        for ($i = 0; $i < $count; $i++) {
            $rotated[] = $candidates[($start + $i) % $count];
        }

        return array_slice($rotated, 0, $limit);
    }

    /**
     * Seconds remaining until the next Johannesburg midnight. Keeps
     * the rotation cache aligned with the day-key the hash uses, so
     * the swap happens cleanly at 00:00 instead of 24 hours after the
     * first request of the day.
     */
    protected static function ttlUntilNextJhbMidnight(): int
    {
        $now = CarbonImmutable::now('Africa/Johannesburg');
        $midnight = $now->addDay()->startOfDay();

        return max(60, (int) $now->diffInSeconds($midnight));
    }

    /**
     * One sponsor per division, in the order given, capped so a sport
     * that sits in several divisions does not become a stack of banners.
     *
     * @param  list<Division>  $divisions
     * @return Collection<int, Placement>
     */
    public static function forDivisions(array $divisions, int $limit = 3): Collection
    {
        $placements = collect();

        foreach ($divisions as $division) {
            if ($placements->count() >= $limit) {
                break;
            }

            $placement = self::for(AdPage::Disciplines, PlacementSlot::CategorySponsor, 1, $division)->first();

            if ($placement !== null) {
                $placements->push($placement);
            }
        }

        return $placements;
    }

    /**
     * The sport advert for these disciplines. One booking can cover
     * several sports, so a PRS placement linked to Precision Rifle,
     * PRS, PR22, and NRL Hunter is returned once.
     *
     * @param  iterable<int, Discipline|int>  $disciplines
     * @return Collection<int, Placement>
     */
    public static function forDisciplines(iterable $disciplines, int $limit = 1): Collection
    {
        $ids = collect($disciplines)
            ->map(fn (Discipline|int $discipline): int => $discipline instanceof Discipline ? $discipline->getKey() : $discipline)
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $today = now('Africa/Johannesburg')->toDateString();

        return Placement::query()
            ->with(['provider', 'adSlot'])
            ->where('is_active', true)
            ->whereDate('starts_on', '<=', $today)
            ->whereDate('ends_on', '>=', $today)
            ->whereHas('disciplines', fn ($query) => $query->whereIn('disciplines.id', $ids))
            ->whereHas('adSlot', function ($query) {
                $query->where('page', AdPage::Disciplines->value)
                    ->where('slot', PlacementSlot::CategorySponsor->value)
                    ->where('is_active', true);
            })
            ->orderByDesc('rate_cents')
            ->limit($limit)
            ->get();
    }

    public static function imageUrl(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        return Storage::disk('media')->url($path);
    }
}
