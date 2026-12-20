<?php

use App\Enums\ClubPlan;

/*
|--------------------------------------------------------------------------
| Club subscription
|--------------------------------------------------------------------------
|
| Separate from the shooter Pro plan in config/plans.php. Uploading
| events, the public club page, and a link out to the organiser's own
| entry system stay free. The keys below are the tools a Club
| subscription unlocks.
|
| Prices are placeholders. Fill amount_cents and display before
| turning CLUB_PLANS_ENABLED on. Do not invent a price here.
|
*/

return [
    /*
    | Off until prices and Paystack plan codes are set. The lock page
    | shows a subscribe button only while this is true. The feature
    | checks below still apply when it is false.
    */
    'enabled' => (bool) env('CLUB_PLANS_ENABLED', false),

    ClubPlan::Free->value => [
        'members' => false,
        'invoices' => false,
        'guest_days' => false,
        'reports' => false,
        'on_site_entries' => false,
        'entry_alerts' => false,
        'embed' => false,
    ],

    ClubPlan::Club->value => [
        'members' => true,
        'invoices' => true,
        'guest_days' => true,
        'reports' => true,
        'on_site_entries' => true,
        'entry_alerts' => true,
        'embed' => true,
    ],

    'pricing' => [
        /*
        | Annual is not sold today. The key stays so the checkout and
        | webhook code can handle it without special-casing when an
        | annual rand amount is finally agreed. UI hides the annual
        | option while `amount_cents` is null.
        */
        'annual' => [
            'amount_cents' => null,
            'display' => null,
            'summary' => null,
        ],
        'monthly' => [
            'amount_cents' => 50000,
            'display' => 'R500 / month',
            'summary' => 'Members, invoices, guest days, reports, on-site entries, signup alerts, embed. Cancel any time.',
        ],
    ],
];
