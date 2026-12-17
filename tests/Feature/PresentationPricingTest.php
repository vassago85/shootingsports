<?php

use App\Support\PresentationPricing;

it('reads the club subscription price from config', function () {
    config()->set('club-plans.pricing.monthly.amount_cents', 50000);

    expect(PresentationPricing::clubMonthlyCents())->toBe(50000)
        ->and(PresentationPricing::clubMonthlyRand())->toBe(500);
});

it('reads the event unlock price from config', function () {
    config()->set('platform-fees.pricing.once_off_event.amount_cents', 100000);

    expect(PresentationPricing::eventUnlockCents())->toBe(100000)
        ->and(PresentationPricing::eventUnlockRand())->toBe(1000);
});

it('reads the DeadCenter support price from config', function () {
    config()->set('platform-fees.pricing.deadcenter_support.amount_cents', 50000);

    expect(PresentationPricing::deadcenterSupportCents())->toBe(50000)
        ->and(PresentationPricing::deadcenterSupportRand())->toBe(500);
});

it('computes the Paystack local-card fee with the published formula', function () {
    // Float math is not strictly exact for rand-cents at the edges;
    // the integer-cents implementation keeps us inside a one-cent
    // tolerance, which is all that matters for an illustrative
    // calculator.
    expect(PresentationPricing::paystackFeeOn(1000.0))->toEqualWithDelta(30.0, 0.001)
        ->and(PresentationPricing::paystackFeeOn(650.0))->toEqualWithDelta(19.85, 0.001)
        ->and(PresentationPricing::paystackFeeOn(0.0))->toBe(0.0)
        ->and(PresentationPricing::paystackFeeOn(-100.0))->toBe(0.0);
});

it('spreads the club subscription across members without dividing by zero', function () {
    config()->set('club-plans.pricing.monthly.amount_cents', 50000);

    expect(PresentationPricing::clubMonthlyPerMember(100))->toBe(5.0)
        ->and(PresentationPricing::clubMonthlyPerMember(25))->toBe(20.0)
        ->and(PresentationPricing::clubMonthlyPerMember(300))->toBe(1.67)
        ->and(PresentationPricing::clubMonthlyPerMember(0))->toBe(0.0)
        ->and(PresentationPricing::clubMonthlyPerMember(-10))->toBe(0.0);
});

it('spreads the event unlock across participants without dividing by zero', function () {
    config()->set('platform-fees.pricing.once_off_event.amount_cents', 100000);

    expect(PresentationPricing::eventUnlockPerParticipant(100))->toBe(10.0)
        ->and(PresentationPricing::eventUnlockPerParticipant(25))->toBe(40.0)
        ->and(PresentationPricing::eventUnlockPerParticipant(300))->toBe(3.33)
        ->and(PresentationPricing::eventUnlockPerParticipant(0))->toBe(0.0);
});

it('formats rand amounts the South African way', function () {
    // Non-breaking space between thousands groups; two decimals on
    // the money variant, no decimals on the headline variant.
    expect(PresentationPricing::formatRand(1234.5))->toBe("R1\xC2\xA0234.50")
        ->and(PresentationPricing::formatRandWhole(1000))->toBe("R1\xC2\xA0000")
        ->and(PresentationPricing::formatRandWhole(500))->toBe('R500');
});

it('exposes a js config matching the PHP helpers', function () {
    config()->set('club-plans.pricing.monthly.amount_cents', 50000);
    config()->set('platform-fees.pricing.once_off_event.amount_cents', 100000);

    $config = PresentationPricing::jsConfig();

    expect($config)
        ->toMatchArray([
            'clubMonthlyRand' => 500,
            'eventUnlockRand' => 1000,
            'paystackPercent' => 2.9,
            'paystackFlatRand' => 1.0,
            'platformCommissionPercent' => 0,
        ]);
});

it('matches the worked club example from the brief', function () {
    // 100 members at R600 + 6 matches of 40 entries at R450 per entry.
    // Total revenue should be R168 000; Paystack across 340 payments
    // at 2.9% + R1 on the average payment approximates R5 212.
    $totalRevenue = (100 * 600) + (6 * 40 * 450);
    $payments = 100 + (6 * 40);
    $avg = $totalRevenue / $payments;
    $paystackPer = PresentationPricing::paystackFeeOn($avg);
    $paystackTotal = $paystackPer * $payments;

    expect($totalRevenue)->toBe(168000)
        ->and($payments)->toBe(340)
        ->and(round($paystackTotal))->toEqualWithDelta(5212.0, 1.0);
});

it('matches the worked event example from the brief', function () {
    // 100 participants at R650; Paystack per payment is R19.85,
    // total Paystack is R1 985; unlock is R1 000; total costs
    // are R2 985 — about 4.59% of R65 000 revenue.
    $perPayment = PresentationPricing::paystackFeeOn(650.0);
    $paystackTotal = $perPayment * 100;
    $unlock = PresentationPricing::eventUnlockRand();
    $totalCosts = $paystackTotal + $unlock;
    $revenue = 100 * 650;
    $effective = ($totalCosts / $revenue) * 100;

    expect($perPayment)->toEqualWithDelta(19.85, 0.001)
        ->and($paystackTotal)->toEqualWithDelta(1985.0, 0.1)
        ->and($totalCosts)->toEqualWithDelta(2985.0, 0.1)
        ->and(round($effective, 2))->toEqualWithDelta(4.59, 0.01);
});
