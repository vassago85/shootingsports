<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Coming Soon Gate
    |--------------------------------------------------------------------------
    |
    | When enabled, every request routed through the `web` middleware stack
    | is intercepted and redirected to a branded "coming soon" landing
    | page. Staff and match directors bypass the gate so the team can
    | keep building; everyone else — guests and plain shooters — see
    | the landing page. Filament panels (/admin, /desk) run on their
    | own middleware stack and are unaffected by this flag.
    |
    */

    'enabled' => (bool) env('COMING_SOON', false),

    /*
    |--------------------------------------------------------------------------
    | Expose the public directory
    |--------------------------------------------------------------------------
    |
    | When the gate is on and this flag is true, directory routes (clubs,
    | ranges, matches, disciplines, suppliers, static pages) render for
    | guests. Member, auth and billing routes stay on the coming-soon
    | page. /admin and /desk are not in this stack at all.
    |
    */

    'expose_public' => (bool) env('COMING_SOON_EXPOSE_PUBLIC', false),

    'public_routes' => [
        'home',
        'calendar',
        'calendar.month',
        'map',
        'disciplines.index',
        'divisions.show',
        'disciplines.show',
        'disciplines.about',
        'disciplines.province',
        'clubs.index',
        'clubs.show',
        'clubs.landing',
        'federations.show',
        'ranges.index',
        'ranges.show',
        'events.show',
        'corrections.store',
        'find',
        'feed',
        'disciplines.rankings',
        'suppliers.index',
        'suppliers.category',
        'suppliers.province',
        'suppliers.show',
        'suppliers.claim',
        'listings.claim',
        'claim',
        'presentations.clubs',
        'presentations.organisers',
        'presentations.nrl22',
        'presentations.nrl22-owner',
        'advertise',
        'safe-citizen',
        'placements.click',
        'contact',
        'enquiries.listing',
        'enquiries.store',
        'enquiries.thanks',
        'privacy',
        'terms',
        'embed.docs',
        'sitemap',
        'sitemap.*',
        'robots',
        'llms',
        'ical.discipline',
        'ical.organisation',
        'ical.event',
        'membership.renewal.show',
        'membership.renewal.renew',
        'membership.renewal.resign',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowlist
    |--------------------------------------------------------------------------
    |
    | Path patterns (Request::is()-style, no leading slash, `*` wildcard)
    | that pass through even when the gate is on. Login/logout must stay
    | open so staff/MDs can reach the site; `livewire/*` is needed for
    | the login form's Livewire posts. Livewire 4 hashes that path from
    | APP_KEY (`livewire-{hash}/update`), so `livewire/*` alone misses it
    | and the login POST is bounced to coming-soon before credentials
    | checked. Sitemap XML and llms.txt stay open so crawlers do not
    | receive the coming-soon HTML page. Paystack webhooks and email
    | unsubscribe links must keep working for existing users.
    |
    */

    'allowlist' => [
        'coming-soon',
        'coming-soon/interest',
        'coming-soon/confirm/*',
        'privacy',
        'events/list',
        'login',
        'register',
        'forgot-password',
        'reset-password/*',
        'logout',
        'claim/*/*',
        'presentations',
        'presentations/*',
        'supplier/*/claim',
        'up',
        'livewire/*',
        'livewire-*/*',
        'sitemap.xml',
        'sitemaps/*',
        'llms.txt',
        'robots.txt',
        '.well-known/*',
        'paystack/*',
        'membership/renewal/*',
        'email/unsubscribe/*',
        'enquiries/thread/*',
        'mockups/apps',
    ],

];
