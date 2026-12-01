import { apiFetch } from './client';

/**
 * Mobile bootstrap config — the one-shot payload the app fetches on
 * cold launch so we can kill-switch IAP or swap RevenueCat projects
 * without a store resubmit.
 *
 * Shape mirrors `App\Http\Controllers\Api\V1\MobileBootstrapController`.
 * `iap.enabled` is the master switch: if false, the Me paywall falls
 * back to the web upgrade link and the app never initialises the
 * RevenueCat SDK.
 */
export type MobileBootstrap = {
  iap: {
    enabled: boolean;
    ios_api_key: string | null;
    android_api_key: string | null;
    entitlement_id: string;
  };
};

export async function fetchMobileBootstrap(): Promise<MobileBootstrap> {
  // `auth: false` — the endpoint is deliberately public so the app
  // can read it before (or without) signing in.
  return apiFetch<MobileBootstrap>('/mobile/bootstrap', { auth: false });
}
