# Mobile IAP setup (RevenueCat → App Store + Play Store)

Shooter Pro subscriptions on the mobile app run through RevenueCat.
The server honours whichever source the entitlement came from
(Apple IAP, Google IAP, or Paystack on the website) and writes
`users.subscription_source` accordingly. Clubs, dealers and once-off
event platform fees stay on Paystack — this document is about the
R45 / month shooter sub only.

Everything is wired via config: flipping `REVENUECAT_ENABLED=false`
kill-switches IAP without a resubmit, and swapping the SDK keys is an
env change plus a new mobile build.

---

## 1. First-time setup

### 1.1 Apple — App Store Connect

1. **Paid Apps agreement**, Tax, and Banking must all be green in
   App Store Connect → Agreements, Tax, and Banking. Apple blocks
   subscription offers until this is done.
2. Create the subscription **group** (e.g. `pro_access`) on the
   Shooting Sports app page → Subscriptions.
3. Add the subscription product:
   - Reference name: `Shooting Sports Pro — Monthly`
   - Product ID: `shootingsports_pro_monthly_45`
   - Duration: 1 Month
   - Price: R45.00 (Tier 7 or custom pricing for ZA)
4. Provide localized display name + description for each territory
   you ship in (at minimum English (ZA)).
5. Set the **Review Information**: screenshot of the paywall, test
   Apple ID with Pro already granted. The paywall screen is the Me
   tab → "Go Pro" card.

### 1.2 Google — Play Console

1. Shooting Sports app page → Monetization setup → add a merchant
   account if you have not already.
2. Monetize → Subscriptions → Create subscription:
   - Product ID: `shootingsports_pro_monthly_45` (match Apple's where
     possible; keeps RC product mapping simple)
   - Base plan: `monthly`
   - Price: R45.00
3. Activate the base plan.

### 1.3 RevenueCat dashboard

1. Create a new project: "Shooting Sports".
2. Add two apps to the project:
   - **iOS** — bundle id `com.shootingsports.app`, upload the StoreKit
     config (RevenueCat generates the SDK key).
   - **Android** — package `com.shootingsports.app`, paste the Play
     Console service-account JSON (RevenueCat → Project Settings →
     Integrations → Google).
3. **Products** → import both product ids (`shootingsports_pro_monthly_45`).
4. **Entitlements** → create entitlement `pro` and attach both products.
   The server reads this id from `REVENUECAT_ENTITLEMENT_ID` (defaults
   to `pro`).
5. **Offerings** → create an offering `default`, make it current, and
   attach the monthly package. The mobile app pulls
   `offerings.current.monthly` first, then falls back to the first
   available package.
6. **Project Settings → Integrations → Webhooks**:
   - URL: `https://shootingsports.co.za/webhooks/revenuecat`
   - Authorization header value: paste a strong random string. Put the
     same value in `.env` as `REVENUECAT_WEBHOOK_SECRET`. The server
     rejects anything that doesn't `hash_equals` this header.

---

## 2. Server env vars

Add these to `.env` on the Ubuntu server, then recreate the app
container so the new values are read:

```
REVENUECAT_ENABLED=true
REVENUECAT_WEBHOOK_SECRET=<paste the dashboard header value>
REVENUECAT_IOS_API_KEY=appl_<from RC dashboard → Project Settings → API keys>
REVENUECAT_ANDROID_API_KEY=goog_<from RC dashboard → Project Settings → API keys>
REVENUECAT_ENTITLEMENT_ID=pro
```

The iOS and Android keys are public SDK keys and are served to the
app at launch via `GET /api/v1/mobile/bootstrap`. Keeping them in
`.env` (not baked into the app binary) means you can roll keys without
a store resubmit.

---

## 3. Mobile build

1. `cd apps/mobile && npm install` (adds `react-native-purchases` +
   its Expo config plugin to `app.json`).
2. Rebuild the dev client — IAP requires native code so Expo Go will
   not work from this point on:
   ```
   eas build --profile development --platform ios
   eas build --profile development --platform android
   ```
3. TestFlight / internal testing:
   ```
   eas build --profile preview --platform all
   eas submit --platform ios
   eas submit --platform android
   ```

In development with `REVENUECAT_ENABLED=false`, the paywall falls
back to the website upgrade link — no SDK calls fire, no native
module is required. Same behaviour when `GET /api/v1/mobile/bootstrap`
returns `iap.enabled: false`.

---

## 4. Verifying end-to-end

1. Sign in on a TestFlight / Internal-Track build with a sandbox tester.
2. Me tab → tap "Subscribe — R45.00 per month" → complete sandbox purchase.
3. Watch the server logs for the webhook:
   ```
   docker exec -it <app container> tail -f storage/logs/laravel.log
   ```
   You should see a `revenuecat_webhook_events` row created and
   `users.plan` flip to `pro` within a second.
4. Pull-to-refresh the Me tab — the paywall now shows "You're on
   Pro — Manage on the App Store / Google Play".
5. In sandbox, Apple expires monthly subs after ~5 minutes. Wait,
   then confirm the EXPIRATION webhook downgrades the user to Free.

---

## 5. Why clubs and dealers stay on Paystack

Apple App Store Review Guideline 3.1.3(b) carves out "business
services and software" from the IAP mandate — the club dashboard,
dealer listings, and event platform fee all qualify, and they're
B2B anyway. Keeping them on Paystack:

- avoids Apple/Google's 15–30% cut on commercial revenue,
- keeps club billing addresses + invoices (which we need for POPIA +
  SARS) on our own system,
- means an existing Paystack club subscription keeps renewing when
  the club manager uninstalls the app.

Only the per-shooter R45 Pro sub is a consumer digital good inside
the app, and that's the one Apple/Google require IAP for.

---

## 6. Diagnostics

Nothing happening? Check in order:

```bash
# Is the feature flag on?
docker exec <app> php artisan config:show services.revenuecat

# Did RevenueCat deliver the webhook?
docker exec <app> php artisan tinker --execute \
  'echo \App\Models\RevenueCatWebhookEvent::query()->latest()->first()?->toJson();'

# Was the user resolved?
docker exec <app> php artisan tinker --execute \
  'echo \App\Models\User::query()->find(<id>)?->subscription_source;'
```

RevenueCat's dashboard has a "Webhook deliveries" log that shows the
exact body and response code for every attempt — the fastest way to
confirm the shared secret is wired correctly.
