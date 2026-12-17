<?php

/*
|--------------------------------------------------------------------------
| Platform event fees
|--------------------------------------------------------------------------
|
| Once-off fee that lets an organiser (typically an unpaid club or a
| one-match host) switch on Paystack / on-site entries for a single
| event without taking out the recurring Club subscription.
|
| DeadCenter admin and support is a separate optional line. The
| organiser turns it on per event. Paper scoring leaves it off.
| A subscribed club that opts in pays only that line. An event that
| also owes the once-off pays both, as separate lines on one checkout.
|
| The feature flag defaults OFF. Turning it on requires:
|   1. PAYSTACK_SECRET_KEY to be set so the charge can be started, and
|   2. `pricing.once_off_event.amount_cents` to be > 0.
|
*/

return [
    'enabled' => (bool) env('EVENT_PLATFORM_FEE_ENABLED', false),

    'pricing' => [
        'once_off_event' => [
            'amount_cents' => (int) env('EVENT_PLATFORM_FEE_CENTS', 100000),
            'display' => env('EVENT_PLATFORM_FEE_DISPLAY', 'R1 000 once-off'),
            'summary' => 'Unlocks Paystack and on-site registration for this one event. The shooter entry fees are separate.',
        ],
        'deadcenter_support' => [
            'amount_cents' => (int) env('EVENT_DEADCENTER_SUPPORT_CENTS', 50000),
            'line' => 'Admin & support (DeadCenter scoring)',
        ],
    ],
];
