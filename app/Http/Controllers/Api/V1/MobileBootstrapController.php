<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * One-shot config endpoint the mobile app hits on launch.
 *
 * Returns the public RevenueCat SDK keys plus the feature flag the
 * app uses to decide whether to initialise the IAP flow at all.
 * Keeping these in the API response (instead of baking them into
 * the app binary via `app.config.ts`) lets us:
 *
 *   - Kill-switch IAP without an app-store resubmit (flip
 *     REVENUECAT_ENABLED=false on the server).
 *   - Swap RC projects (test → prod) without rebuilding the app.
 *   - Keep a single source of truth for the entitlement id so the
 *     server-side webhook applier and the mobile paywall stay
 *     agreed on what "pro" means.
 *
 * iOS and Android SDK keys are *public* by design — RevenueCat ships
 * them in SDK docs and they're expected to be visible in a mobile
 * binary — so this endpoint is unauthenticated and cacheable.
 */
class MobileBootstrapController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $enabled = (bool) config('services.revenuecat.enabled');

        return response()->json([
            'iap' => [
                'enabled' => $enabled,
                'ios_api_key' => $enabled ? (string) config('services.revenuecat.ios_api_key') : null,
                'android_api_key' => $enabled ? (string) config('services.revenuecat.android_api_key') : null,
                'entitlement_id' => (string) config('services.revenuecat.entitlement_id', 'pro'),
            ],
        ])->setPublic()->setMaxAge(300);
    }
}
