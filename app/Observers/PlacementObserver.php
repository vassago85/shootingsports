<?php

namespace App\Observers;

use App\Enums\AdPage;
use App\Enums\PlacementSlot;
use App\Models\AdSlot;
use App\Models\Placement;
use App\Support\AdPlacements;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Placement housekeeping:
 *
 *  - Enforce the "one creative swap per calendar month" rule on the
 *    rate-card slots (discipline main page + Cat B). Any edit that
 *    changes headline, body, image, or click URL inside the current
 *    JHB month is rejected unless the previous swap sits in another
 *    month.
 *  - Stamp `creative_replaced_on` when a swap does land, so the UI
 *    and the public rotation both know when to cycle.
 *  - Drop the AdPlacements cache after any save/delete so the public
 *    pages do not render an old pick.
 */
class PlacementObserver
{
    /**
     * Fires for creates and updates. On a brand-new booking we leave
     * `creative_replaced_on` null — the initial creative does not use
     * up the monthly swap quota. On a real update we check the month
     * guard, then stamp the swap date when we let the save through.
     */
    public function saving(Placement $placement): void
    {
        if (! $placement->exists) {
            return;
        }

        if (! self::creativeFieldsDirty($placement)) {
            return;
        }

        if (self::slotRequiresTerm($placement->ad_slot_id)) {
            $priorSwap = $placement->getOriginal('creative_replaced_on');

            if ($priorSwap !== null) {
                $priorDate = $priorSwap instanceof \DateTimeInterface
                    ? CarbonImmutable::parse($priorSwap->format('Y-m-d'), 'Africa/Johannesburg')
                    : CarbonImmutable::parse((string) $priorSwap, 'Africa/Johannesburg');

                if ($priorDate->isSameMonth(now('Africa/Johannesburg'))) {
                    throw ValidationException::withMessages([
                        'creative_replaced_on' => [
                            'This booking already had its one creative change for the month. Next swap opens at the start of '.now('Africa/Johannesburg')->addMonth()->format('F').'.',
                        ],
                    ]);
                }
            }
        }

        $placement->creative_replaced_on = now('Africa/Johannesburg')->toDateString();
    }

    public function saved(Placement $placement): void
    {
        self::forgetRotationCache();
    }

    public function deleted(Placement $placement): void
    {
        self::forgetRotationCache();
    }

    /**
     * True when any field on Placement::CREATIVE_FIELDS is dirty. On a
     * brand-new booking that already has creative, `isDirty` returns
     * true for every field — which is correct, we want to stamp
     * creative_replaced_on on first save.
     */
    protected static function creativeFieldsDirty(Placement $placement): bool
    {
        foreach (Placement::CREATIVE_FIELDS as $field) {
            if ($placement->isDirty($field)) {
                return true;
            }
        }

        return false;
    }

    protected static function slotRequiresTerm(?int $slotId): bool
    {
        if (! $slotId) {
            return false;
        }

        $slot = AdSlot::query()->find($slotId);

        if (! $slot instanceof AdSlot) {
            return false;
        }

        $page = $slot->page instanceof AdPage ? $slot->page->value : (string) $slot->page;
        $slotValue = $slot->slot instanceof PlacementSlot ? $slot->slot->value : (string) $slot->slot;

        return $page === AdPage::Disciplines->value
            && in_array($slotValue, [
                PlacementSlot::CategorySponsor->value,
                PlacementSlot::CatB->value,
            ], true);
    }

    /**
     * Bump the AdPlacements cache version so the next page load skips
     * every cached pick without needing tagged cache store support.
     */
    protected static function forgetRotationCache(): void
    {
        AdPlacements::bumpCacheVersion();
    }
}
