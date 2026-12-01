import { Platform } from 'react-native';

import type { MobileBootstrap } from '@/api/bootstrap';
import { fetchMobileBootstrap } from '@/api/bootstrap';

/**
 * Thin wrapper over the RevenueCat SDK (`react-native-purchases`).
 *
 * Design goals:
 *
 *   1. **Server is the source of truth.** `fetchMobileBootstrap()`
 *      ships the public SDK keys + the entitlement id + the master
 *      kill-switch at runtime, so we can disable IAP from the admin
 *      without a store resubmit.
 *   2. **No hard dependency on the SDK at module load.** We `require`
 *      it lazily inside the configure/purchase methods so the app
 *      still boots on web, in Expo Go, or in a CI container where
 *      the native module isn't linked. The surface we export is a
 *      plain TS API; a missing SDK just resolves to `{ ok: false,
 *      reason: 'unavailable' }` — the paywall shows the web fallback.
 *   3. **One identity.** When the user signs in, we call
 *      `Purchases.logIn(userId)` so RevenueCat's app_user_id matches
 *      `users.id` server-side. The webhook controller relies on this.
 *
 * The Expo config plugin is wired separately in `app.json` — see
 * `HANDOVER-mobile-iap.md` for the TestFlight / Play setup checklist.
 */

export type ConfigureResult =
  | { ok: true }
  | { ok: false; reason: 'disabled' | 'unavailable' | 'no-key' | 'error'; detail?: string };

export type ProOffering = {
  identifier: string;
  priceString: string;
  periodLabel: string;
  productId: string;
  // Opaque — stash whatever the SDK returned so purchasePro() can
  // pass the native object back to `Purchases.purchasePackage()`.
  raw: unknown;
};

export type PurchaseResult =
  | { ok: true; entitled: boolean }
  | { ok: false; reason: 'cancelled' | 'already-owned' | 'error'; detail?: string };

export type EntitlementState = {
  entitled: boolean;
  expiresAt: string | null;
  willRenew: boolean;
  productIdentifier: string | null;
};

/* ------------------------------------------------------------------ *
 * Module-level state. The configure() call is idempotent; subsequent
 * calls with a different user id just rebind the RC app_user_id.
 * ------------------------------------------------------------------ */

type RcModule = typeof import('react-native-purchases');

let cachedBootstrap: MobileBootstrap | null = null;
let configured = false;
let activeEntitlementId = 'pro';

function loadRcModule(): RcModule | null {
  try {
    // Lazy require — never crashes a web or Expo Go build. Metro's
    // require.context is noisy about this pattern, which is fine; the
    // fallback path is what we want when the native module isn't
    // present.
    // eslint-disable-next-line @typescript-eslint/no-require-imports
    return require('react-native-purchases') as RcModule;
  } catch {
    return null;
  }
}

async function loadBootstrap(): Promise<MobileBootstrap | null> {
  if (cachedBootstrap !== null) {
    return cachedBootstrap;
  }

  try {
    cachedBootstrap = await fetchMobileBootstrap();
    return cachedBootstrap;
  } catch {
    // Offline on first launch — paywall falls back to the web link.
    // We'll retry on the next call.
    return null;
  }
}

/**
 * Configure the SDK and bind it to this user id. Safe to call
 * multiple times (e.g. on every Me-tab focus); the SDK only runs its
 * one-time setup the first time.
 */
export async function configurePurchases(userId: number | null): Promise<ConfigureResult> {
  const bootstrap = await loadBootstrap();

  if (bootstrap === null || !bootstrap.iap.enabled) {
    return { ok: false, reason: 'disabled' };
  }

  const key = Platform.OS === 'ios'
    ? bootstrap.iap.ios_api_key
    : Platform.OS === 'android'
      ? bootstrap.iap.android_api_key
      : null;

  if (key === null || key.length === 0) {
    return { ok: false, reason: 'no-key' };
  }

  const rc = loadRcModule();
  if (rc === null) {
    return { ok: false, reason: 'unavailable' };
  }

  activeEntitlementId = bootstrap.iap.entitlement_id;

  try {
    if (!configured) {
      rc.default.configure({ apiKey: key });
      configured = true;
    }

    if (userId !== null) {
      await rc.default.logIn(String(userId));
    }

    return { ok: true };
  } catch (error) {
    return {
      ok: false,
      reason: 'error',
      detail: error instanceof Error ? error.message : String(error),
    };
  }
}

/**
 * Current Pro offering for the active user. Returns null when there
 * is no offering configured for this store (common in dev before the
 * products go live in App Store Connect / Play Console).
 */
export async function getProOffering(): Promise<ProOffering | null> {
  const rc = loadRcModule();
  if (rc === null) {
    return null;
  }

  try {
    const offerings = await rc.default.getOfferings();
    const current = offerings.current;
    if (current === null) {
      return null;
    }

    // RevenueCat conventionally exposes monthly Pro under
    // `offerings.current.monthly`. This matches the paywall pricing
    // (R45/month). If the dashboard uses a custom package id we fall
    // back to the first available package.
    const pkg = current.monthly ?? current.availablePackages[0];
    if (pkg === undefined) {
      return null;
    }

    return {
      identifier: pkg.identifier,
      priceString: pkg.product.priceString,
      // Static copy — RC doesn't give us a localised cadence string
      // and we only sell one cadence (monthly) per the Phase 1 spec.
      periodLabel: 'per month',
      productId: pkg.product.identifier,
      raw: pkg,
    };
  } catch {
    return null;
  }
}

/**
 * Buy Pro. Returns `ok: true, entitled: true` on success. The server
 * side still runs: RevenueCat posts a webhook which flips `users.plan`
 * — so the UI should re-fetch /api/v1/me instead of trusting the
 * local SDK result.
 */
export async function purchasePro(offering: ProOffering): Promise<PurchaseResult> {
  const rc = loadRcModule();
  if (rc === null) {
    return { ok: false, reason: 'error', detail: 'SDK not available' };
  }

  try {
    const result = await rc.default.purchasePackage(offering.raw as never);
    const entitled = result.customerInfo.entitlements.active[activeEntitlementId] !== undefined;
    return { ok: true, entitled };
  } catch (error) {
    const err = error as { userCancelled?: boolean; code?: string; message?: string };
    if (err.userCancelled === true) {
      return { ok: false, reason: 'cancelled' };
    }
    if (err.code === 'PRODUCT_ALREADY_PURCHASED') {
      return { ok: false, reason: 'already-owned' };
    }
    return { ok: false, reason: 'error', detail: err.message ?? String(error) };
  }
}

/**
 * Trigger the SDK's "restore previous purchases" flow. Required on
 * iOS by App Store Review Guideline 3.1.1 — every paywall with a
 * subscribe button must have a visible Restore button beside it.
 */
export async function restorePurchases(): Promise<PurchaseResult> {
  const rc = loadRcModule();
  if (rc === null) {
    return { ok: false, reason: 'error', detail: 'SDK not available' };
  }

  try {
    const info = await rc.default.restorePurchases();
    const entitled = info.entitlements.active[activeEntitlementId] !== undefined;
    return { ok: true, entitled };
  } catch (error) {
    return {
      ok: false,
      reason: 'error',
      detail: error instanceof Error ? error.message : String(error),
    };
  }
}

/**
 * Read the current entitlement state from the SDK cache (no network
 * call). Useful as a secondary signal on the Me screen between
 * /api/v1/me refreshes — the server webhook is the source of truth,
 * but the local SDK knows about a fresh purchase before the webhook
 * has round-tripped.
 */
export async function getEntitlementState(): Promise<EntitlementState | null> {
  const rc = loadRcModule();
  if (rc === null) {
    return null;
  }

  try {
    const info = await rc.default.getCustomerInfo();
    const active = info.entitlements.active[activeEntitlementId];

    if (active === undefined) {
      return { entitled: false, expiresAt: null, willRenew: false, productIdentifier: null };
    }

    return {
      entitled: true,
      expiresAt: active.expirationDate,
      willRenew: active.willRenew,
      productIdentifier: active.productIdentifier,
    };
  } catch {
    return null;
  }
}

/**
 * Deep-link the user into the OS subscription-management UI. The
 * exact URL comes from the server (`subscription.manage_url` on
 * /api/v1/me) so it's a single source of truth; this helper is here
 * for symmetry with the other billing calls.
 */
export function storeManagementUrl(): string {
  return Platform.OS === 'ios'
    ? 'https://apps.apple.com/account/subscriptions'
    : 'https://play.google.com/store/account/subscriptions';
}

/** Test-only — reset module state between Jest cases. */
export function __resetForTests(): void {
  cachedBootstrap = null;
  configured = false;
  activeEntitlementId = 'pro';
}
