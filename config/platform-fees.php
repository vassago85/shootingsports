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
            'summary' => 'Unlocks Paystack and on-site registration for this one event, and includes DeadCenter offline scoring on match day. The shooter entry fees are separate.',
        ],
    ],
];
