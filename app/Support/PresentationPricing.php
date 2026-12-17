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
 * The NLR22 match-director deck (/presentations/nlr22) is a separate
 * arrangement: R10 per paid transaction, and next year's match fees of
 * R300 (member) and R350 (non-member). It does not change the 0%
 * commission on the club and organiser decks.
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

    /** NLR22 arrangement: ShootingSports' fee on one paid transaction, in whole rand. */
    public static function nlr22TransactionRand(): int
    {
        return 10;
    }

    /** Next year's NLR22 member match fee, in whole rand. */
    public static function nlr22MemberFeeRand(): int
    {
        return 300;
    }

    /** Next year's NLR22 non-member match fee, in whole rand. */
    public static function nlr22NonMemberFeeRand(): int
    {
        return 350;
    }

    /**
     * Local-card settlement for one NLR22 match fee.
     *
     * Paystack's fee is 2.9% + R1 excluding VAT, then 15% VAT on that
     * fee. The R10 ShootingSports fee comes off the same payment. The
     * match director keeps the remainder. Integer cents so R300 does
     * not drift through a float.
     *
     * @return array{paystack_incl_vat: float, director: float}
     */
    public static function nlr22CardSettlement(int $feeRand): array
    {
        $grossCents = max(0, $feeRand) * 100;
        $exclCents = 0;

        if ($grossCents > 0) {
            $exclCents = (int) round($grossCents * self::paystackFeePercent() / 100);
            $exclCents += (int) round(self::paystackFlatRand() * 100);
        }

        $vatCents = (int) round($exclCents * 15 / 100);
        $platformCents = self::nlr22TransactionRand() * 100;
        $directorCents = max(0, $grossCents - $exclCents - $vatCents - $platformCents);

        return [
            'paystack_incl_vat' => ($exclCents + $vatCents) / 100,
            'director' => $directorCents / 100,
        ];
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
     * The NLR22 keys are whole-rand fees; that calculator still
     * estimates Paystack excluding VAT, the same basis as the others.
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
            'nlr22TransactionRand' => self::nlr22TransactionRand(),
            'nlr22MemberFeeRand' => self::nlr22MemberFeeRand(),
            'nlr22NonMemberFeeRand' => self::nlr22NonMemberFeeRand(),
        ];
    }
}
