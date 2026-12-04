<?php

namespace App\Support;

/**
 * Single source of truth for the pricing text and math rendered on
 * the public sales decks (/presentations/clubs and /presentations/organisers)
 * and their interactive calculators.
 *
 * Every rand figure on the decks reads through this helper so a change
 * to config/club-plans.php or config/platform-fees.php is picked up in
 * one place. The Paystack rate is published at paystack.com/za/pricing
 * — see the settlement partial for the full context those numbers are
 * quoted in.
 *
 * Calculator math is deliberately illustrative: one payment per member
 * or per participant, Paystack's standard local-card rate excluding
 * VAT, zero ShootingSports commission. The decks say so explicitly.
 */
class PresentationPricing
{
    /** Club subscription price in cents. */
    public static function clubMonthlyCents(): int
    {
        return (int) config('club-plans.pricing.monthly.amount_cents', 50000);
    }

    /** Club subscription price in whole rand (R500). */
    public static function clubMonthlyRand(): int
    {
        return (int) round(self::clubMonthlyCents() / 100);
    }

    /** Once-off event unlock price in cents. */
    public static function eventUnlockCents(): int
    {
        return (int) config('platform-fees.pricing.once_off_event.amount_cents', 100000);
    }

    /** Once-off event unlock price in whole rand (R1 000). */
    public static function eventUnlockRand(): int
    {
        return (int) round(self::eventUnlockCents() / 100);
    }

    /** Paystack local-card percentage portion, excluding VAT. */
    public static function paystackFeePercent(): float
    {
        return 2.9;
    }

    /** Paystack local-card flat fee in rand, excluding VAT. */
    public static function paystackFlatRand(): float
    {
        return 1.0;
    }

    /** ShootingSports' cut on entry fee and membership payments. */
    public static function platformCommissionPercent(): int
    {
        return 0;
    }

    /**
     * Paystack fee on a single rand amount, excluding VAT.
     * 2.9% of the transaction + R1. Computed in integer cents to
     * avoid float drift (so 650.00 does not come back as 19.8500000001).
     */
    public static function paystackFeeOn(float $rand): float
    {
        if ($rand <= 0) {
            return 0.0;
        }

        $cents = (int) round($rand * 100);
        $feeCents = (int) round($cents * self::paystackFeePercent() / 100);
        $feeCents += (int) round(self::paystackFlatRand() * 100);

        return $feeCents / 100;
    }

    /**
     * Format a rand amount in the South African style: "R1 234.56".
     * Uses non-breaking spaces so the currency does not break
     * mid-phrase when a slide reflows on a narrow screen.
     */
    public static function formatRand(float $rand): string
    {
        return 'R'.number_format($rand, 2, '.', "\xC2\xA0");
    }

    /** Whole-rand variant used for headline prices: "R500", "R1 000". */
    public static function formatRandWhole(float $rand): string
    {
        return 'R'.number_format($rand, 0, '.', "\xC2\xA0");
    }

    /**
     * Cost of the club subscription spread across N members, per month.
     * Used by the "per member" table on the pricing slide. Returns 0.0
     * on zero or negative member counts so the calculator does not
     * display "INF" when the user clears the field.
     *
     * @return float Rand per member per month.
     */
    public static function clubMonthlyPerMember(int $members): float
    {
        if ($members <= 0) {
            return 0.0;
        }

        return round(self::clubMonthlyRand() / $members, 2);
    }

    /**
     * Event unlock cost spread across N participants. Zero-safe.
     */
    public static function eventUnlockPerParticipant(int $participants): float
    {
        if ($participants <= 0) {
            return 0.0;
        }

        return round(self::eventUnlockRand() / $participants, 2);
    }

    /**
     * Config exposed to the browser calculators as a plain array. Only
     * the figures the vanilla-JS math actually needs — no VAT, no
     * discount tiers, no edge cases the decks do not advertise.
     *
     * @return array<string, int|float>
     */
    public static function jsConfig(): array
    {
        return [
            'clubMonthlyRand' => self::clubMonthlyRand(),
            'eventUnlockRand' => self::eventUnlockRand(),
            'paystackPercent' => self::paystackFeePercent(),
            'paystackFlatRand' => self::paystackFlatRand(),
            'platformCommissionPercent' => self::platformCommissionPercent(),
        ];
    }
}
