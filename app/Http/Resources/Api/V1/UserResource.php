<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\Province;
use App\Enums\SubscriptionSource;
use App\Models\User;
use App\Support\DeskCapabilities;
use App\Support\ProFeatures;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public profile shape returned to the mobile client. Deliberately
 * excludes admin/MD flags, subscription internals, and unsubscribe
 * tokens — the client only needs identity + display + plan +
 * capability flags so it can decide which tabs and cards to render.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $capabilities = DeskCapabilities::kindsFor($this->resource);

        $followCount = $this->follows()->count();
        $savedSearchCount = $this->savedSearches()->count();
        $logCount = $this->attendedEvents()->count();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'calendar_slug' => $this->calendar_slug,
            'home_province' => $this->home_province?->getLabel(),
            'home_province_slug' => $this->home_province?->urlSlug(),
            // Secondary provinces for the /me/feed discipline-follow
            // scoping. Returned as [{label, slug}] mirroring the
            // single home_province representation above so the mobile
            // client doesn't need to re-enum anything client-side.
            'extra_provinces' => collect($this->extra_provinces ?? [])
                ->map(fn (string $value) => Province::tryFrom($value))
                ->filter()
                ->map(fn (Province $province) => [
                    'label' => $province->getLabel(),
                    'slug' => $province->urlSlug(),
                ])
                ->values()
                ->all(),
            'travel_radius_km' => $this->travel_radius_km,
            // Home range — the geo anchor for the `/me/feed`
            // "Near you" bucket. Null until the shooter picks one.
            // Only emits coords when the venue has them; a venue
            // row without lat/lng is a geocoding gap, not a config
            // bug, so the mobile side treats both the same.
            'home_venue' => $this->homeVenue !== null ? [
                'id' => $this->homeVenue->id,
                'slug' => $this->homeVenue->slug,
                'name' => $this->homeVenue->name,
                'town' => $this->homeVenue->town,
                'province_slug' => $this->homeVenue->province?->urlSlug(),
                'has_coordinates' => $this->homeVenue->hasCoordinates(),
            ] : null,
            'plan' => $this->plan?->value,
            'is_pro' => $this->isPro(),
            'on_trial' => $this->isOnTrial(),
            'trial_days_remaining' => $this->trialDaysRemaining(),

            // Where the Pro entitlement is currently billed. The mobile
            // app uses this to decide whether to show an in-app
            // "Manage subscription" button (ios/android, deep-links to
            // the store) or point the user at the website (paystack /
            // manual — the app must not link out to our own site for
            // store policy reasons).
            'subscription' => [
                'source' => $this->subscription_source,
                'store_product_id' => $this->store_product_id,
                'manage_url' => SubscriptionSource::tryFrom((string) $this->subscription_source)
                    ?->manageSubscriptionUrl(),
                'cancelled_at' => $this->plan_cancelled_at?->toIso8601String(),
                'expires_at' => $this->plan_expires_at?->toIso8601String(),
            ],

            // Capability summary — just the kinds so the mobile client
            // can decide whether to render the Manage hub without
            // waterfall-fetching the detailed card payload. Call
            // GET /api/v1/me/capabilities for names + URLs.
            'capabilities' => $capabilities,
            'has_desk_access' => $this->hasDeskAccess(),

            // Freemium — limits (null = unlimited) and current usage
            // so the UI can show "2 of 3" or lock a card without a
            // second roundtrip. Mirrors config/plans.php; mobile stays
            // out of the business of deciding what Pro buys.
            'limits' => [
                'follows' => $this->limit('follows'),
                'saved_searches' => $this->limit('saved_searches'),
                'attended_events_slots' => $this->limit('attended_events_slots'),
                'history_months' => $this->limit('history_months'),
                'export' => $this->allows('export'),
                'household_profiles' => $this->limit('household_profiles'),
            ],
            'usage' => [
                'follows' => $followCount,
                'saved_searches' => $savedSearchCount,
                'attended_events_slots' => $logCount,
            ],
            'remaining' => [
                'follows' => $this->remaining('follows', $followCount),
                'saved_searches' => $this->remaining('saved_searches', $savedSearchCount),
                'attended_events_slots' => $this->remaining('attended_events_slots', $logCount),
            ],

            // Free vs Pro rows with this user's usage, the same list the
            // website renders, so the app never decides what Pro buys.
            'pro_features' => ProFeatures::for($this->resource),

            'email_prefs' => [
                'marketing' => (bool) $this->emails_marketing_enabled,
                'match_alerts' => (bool) $this->emails_match_alerts_enabled,
                'weekly_digest' => (bool) $this->emails_weekly_digest_enabled,
                'product_updates' => (bool) $this->emails_product_updates_enabled,
            ],

            // Paid-club match tools. The apps show the signup-alert
            // switch and the entries list from these flags, and the
            // write endpoints enforce the same gate.
            'club_entries_available' => $this->canUsePaidClubEntryTools(),
            'director_entry_alerts_available' => $this->canUsePaidClubEntryTools(),
            'director_entry_alerts_enabled' => (bool) $this->director_entry_alerts_enabled,
        ];
    }
}
