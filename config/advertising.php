<?php

/*
|--------------------------------------------------------------------------
| Advertising rate card
|--------------------------------------------------------------------------
|
| Public rate card rendered on /advertise and used by ProviderResource
| to show tier pricing in Filament helper text. Prices are display
| values (integer rands, formatted at render time) — no payment
| provider is wired in this phase.
|
| Every product has a stable `key` (used in enquiry context) and,
| optionally, an ad-slot `page` + `slot` pair. When both are set the
| view can pull live dimension / availability info from AdSlot.
|
| Keys used elsewhere in the codebase:
|   - featured            → ProviderResource "Premium listing" helper
|   - division_sponsor    → Handgun / bolt-action rifle / self-loading
|                           rifle / shotgun main pages
|   - cat_b               → Every /disciplines/{slug} sport page,
|                           sitting below the division sponsor
|
*/

use App\Enums\AdPage;
use App\Enums\PlacementSlot;

return [

    'products' => [
        /*
        | Premium dealer listing. Staff still mark a provider Featured
        | on the Filament resource. The rand amount is deliberately
        | unset until Dirk provides one; the public rate card shows
        | "Confirmed on enquiry" instead of a number.
        */
        'featured' => [
            'key' => 'featured',
            'name' => 'Premium dealer listing',
            'summary' => 'Shop photos, specials with a 72-hour top-of-carousel boost, and premium shoppers are notified when a new special lands on a dealer they follow. Sorts above regular listings, alphabetical within each band.',
            'price_per_month_cents' => null,
            'price_display' => 'Confirmed on enquiry',
            'page' => null,
            'slot' => null,
            'audience' => 'Every shopper on the industry directory and on a shop profile.',
            'term_months' => null,
            'term_summary' => null,
        ],

        /*
        | Division sponsor: handgun / bolt-action rifle / self-loading
        | rifle / shotgun main pages. The slot already renders via
        | <x-ad-slot page="disciplines" placement-slot="category_sponsor">
        | on /divisions/{division}. Two or three brands per division
        | rotate once a day (see App\Support\AdPlacements for the
        | daily pick). One creative replacement per calendar month.
        */
        'division_sponsor' => [
            'key' => 'division_sponsor',
            'name' => 'Discipline main page',
            'summary' => 'Sponsor one of the handgun, bolt-action rifle, self-loading rifle or shotgun main pages. Two or three brands share the slot and rotate once a day. One creative change per month is included.',
            'price_per_month_cents' => 200000,
            'price_display' => 'R2 000 / month',
            'page' => AdPage::Disciplines->value,
            'slot' => PlacementSlot::CategorySponsor->value,
            'audience' => 'Shooters browsing the division page and every sport inside it.',
            'term_months' => 6,
            'term_summary' => 'Minimum 6 months, or pay 10 months upfront for 12.',
        ],

        /*
        | Cat B placement. Sits under the R2000 division sponsor on
        | every individual sport page (/disciplines/{slug}). Same
        | 2-3 brand daily rotation and one-creative-swap-per-month
        | rules as the division ad. One booking covers every sport
        | page — not scoped to a discipline or division.
        */
        'cat_b' => [
            'key' => 'cat_b',
            'name' => 'Cat B placement',
            'summary' => 'Runs under the division sponsor on every sport page. Two or three brands rotate once a day; one creative change per month is included.',
            'price_per_month_cents' => 75000,
            'price_display' => 'R750 / month',
            'page' => AdPage::Disciplines->value,
            'slot' => PlacementSlot::CatB->value,
            'audience' => 'Every shooter who opens a sport page, across all disciplines.',
            'term_months' => 6,
            'term_summary' => 'Minimum 6 months, or pay 10 months upfront for 12.',
        ],
    ],

    'commitments' => [
        'One national register — no discipline is favoured, no federation buys editorial.',
        'Ads are labelled and never dressed up as match listings.',
        'We do not sell firearms, take a cut of a transfer or broker ammunition. Advertising and optional Pro fund the free calendar and directory.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Term options
    |--------------------------------------------------------------------------
    |
    | Enquiries and Filament placement forms both read this. A
    | "6-month" booking charges 6 months of the monthly rate; a
    | "12-for-10" booking charges 10 months upfront and runs 12.
    |
    */
    'term_options' => [
        '6_months' => [
            'label' => '6 months',
            'months_billed' => 6,
            'months_run' => 6,
        ],
        '12_for_10' => [
            'label' => '12 months for the price of 10',
            'months_billed' => 10,
            'months_run' => 12,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rotation rules (division sponsor and Cat B)
    |--------------------------------------------------------------------------
    |
    | - At most `max_brands_per_slot` concurrent paying brands on one
    |   division. A fourth concurrent booking is rejected by the
    |   Filament placement form.
    | - Exactly one creative change per calendar month is free; a
    |   second change in the same month is refused.
    |
    */
    'rotation' => [
        'max_brands_per_slot' => 3,
        'creative_changes_per_month' => 1,
    ],
];
