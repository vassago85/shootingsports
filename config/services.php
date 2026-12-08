<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.eu.mailgun.net'),
        'scheme' => 'https',
    ],

    // Shared bearer token for the SAPRF partner events feed
    // (/api/v1/events/feed on saprf.co.za). The same string lives on
    // the SAPRF server under PARTNER_FEED_TOKEN. Rotate both ends
    // together. A blank value makes the importer fail fast rather than
    // call the feed and get a 401 for every match.
    'saprf' => [
        'feed_token' => env('SAPRF_FEED_TOKEN'),
    ],

    // Cloudflare Turnstile (coming-soon contributor form). Leave both
    // blank locally/testing to bypass verification; production must set both.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Search Console verification (fallback). Prefer the static
    // public/google*.html file — this meta tag is a belt-and-braces
    // secondary handshake for the same property.
    'google' => [
        'site_verification' => env('GOOGLE_SITE_VERIFICATION'),
        // Public-page container. Empty string disables the snippet
        // (local and preview). The embed calendar never loads it.
        'tag_manager_id' => env('GOOGLE_TAG_MANAGER_ID', 'GTM-P4VMCZ6G'),
        // Browser key for the public match map and ranges map. This is
        // not the Android key baked into the mobile app — Maps
        // JavaScript API keys are restricted by HTTP referrer.
        'maps_web_key' => env('GOOGLE_MAPS_WEB_API_KEY'),
    ],

    // Shared Umami analytics (self-hosted, first-party). Both values must
    // be set for the script tag to render; leaving either blank keeps the
    // public layout tracker-free for local dev and previews.
    'umami' => [
        'script_url' => env('UMAMI_SCRIPT_URL'),
        'website_id' => env('UMAMI_WEBSITE_ID'),
    ],

    // IndexNow key is public (it lives in /public/{key}.txt). Production
    // pings on listing changes unless INDEXNOW_ENABLED is set false.
    // An empty INDEXNOW_KEY keeps the shipped key so the file and the
    // ping stay in sync without a server env edit.
    'indexnow' => [
        'key' => env('INDEXNOW_KEY') ?: 'cc62820955164261944e17736b6d3752',
        'enabled' => env('INDEXNOW_ENABLED') === null || env('INDEXNOW_ENABLED') === ''
            ? env('APP_ENV') === 'production'
            : filter_var(env('INDEXNOW_ENABLED'), FILTER_VALIDATE_BOOLEAN),
    ],

    // Optional CARTO basemap key for /map. Used only when
    // GOOGLE_MAPS_WEB_API_KEY is blank. When both are blank, the map
    // falls back to free OSM tiles with a CSS mute — CARTO watermarks
    // "API KEY REQUIRED" without a key.
    'carto' => [
        'api_key' => env('CARTO_API_KEY'),
    ],

    // Paystack subscriptions. Test keys start pk_test_ / sk_test_ and are
    // safe to commit around (they only touch the sandbox). Live keys start
    // pk_live_ / sk_live_ and are set on the server only, never here.
    //
    // Plan codes are created once via `php artisan paystack:setup-plans`
    // (idempotent) and pasted back into the server .env. Leaving them
    // blank makes the UpgradePrompt fall back to the waitlist-only mode.
    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        // Paystack signs webhooks with the secret key. Set this only when
        // a dedicated signing secret is issued; blank falls back to secret_key.
        'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET'),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        'currency' => env('PAYSTACK_CURRENCY', 'ZAR'),
        'plan_codes' => [
            'annual' => env('PAYSTACK_PLAN_ANNUAL'),
            'monthly' => env('PAYSTACK_PLAN_MONTHLY'),
        ],
        // Club subscription plans. Separate from the shooter Pro codes
        // above. Leave blank until the prices in config/club-plans.php
        // are filled in and `paystack:setup-plans` has a club mode.
        'club_plan_codes' => [
            'annual' => env('PAYSTACK_CLUB_PLAN_ANNUAL'), // TODO
            'monthly' => env('PAYSTACK_CLUB_PLAN_MONTHLY'), // TODO
        ],
    ],

    // RevenueCat is the receipt-validation + webhook broker for mobile
    // in-app purchases (iOS StoreKit and Google Play Billing). Shooter
    // Pro on mobile goes through here; club subscriptions stay on
    // Paystack because they're B2B and not subject to App Store rules.
    //
    // webhook_secret matches the Authorization header RevenueCat sends
    // on outbound webhooks (Project Settings → Integrations → Webhooks
    // → Authorization). Leave blank in local/testing and the controller
    // 401s unauthenticated calls.
    //
    // ios_api_key / android_api_key are the *public* SDK keys the
    // mobile app sends to the RevenueCat SDK on init. They are not
    // secrets (they ship inside the app binary), but we pass them
    // through this config so the mobile app can fetch them from
    // /api/mobile/bootstrap instead of hard-coding one env per build.
    //
    // entitlement_id is the RevenueCat entitlement name linked to both
    // the iOS and Android products. The name the dashboard uses is
    // what controls Pro access; the two product IDs themselves can
    // differ (Apple and Google have separate SKU namespaces).
    'revenuecat' => [
        'enabled' => filter_var(env('REVENUECAT_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'webhook_secret' => env('REVENUECAT_WEBHOOK_SECRET'),
        'ios_api_key' => env('REVENUECAT_IOS_API_KEY'),
        'android_api_key' => env('REVENUECAT_ANDROID_API_KEY'),
        'entitlement_id' => env('REVENUECAT_ENTITLEMENT_ID', 'pro'),
    ],

];
