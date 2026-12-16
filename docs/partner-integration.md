# Shooting Sports partner payments: integration guide

Take card payments on `shootingsports.co.za` on behalf of your website. The payment is made on a Shooting Sports pay page, Paystack splits it straight into your organisation's subaccount, and we POST a signed `partner_checkout.paid` notification back to your site so you can settle the matching record on your end.

This guide is for engineers at a partner site. The reference implementation lives at [`pretoriaprc/app/Services/Payments/ShootingSportsGateway`](https://github.com/vassago85/pprc) (PPRC). Everything on this page is the gateway side — Shooting Sports does not touch your database.

- [How it works](#how-it-works)
- [Before you start](#before-you-start)
- [1. Get credentials](#1-get-credentials)
- [2. Sign requests to us](#2-sign-requests-to-us)
- [3. Create a checkout](#3-create-a-checkout)
- [4. Redirect the member to the pay URL](#4-redirect-the-member-to-the-pay-url)
- [5. Handle the webhook](#5-handle-the-webhook)
- [6. Confirm on return](#6-confirm-on-return)
- [Error reference](#error-reference)
- [Expiry and retries](#expiry-and-retries)
- [Rotating a leaked secret](#rotating-a-leaked-secret)

## How it works

```
Member ──"Pay by card"──▶ Partner site ──signed POST /api/partner/v1/checkouts──▶ Shooting Sports (creates checkout, returns pay_url)
Member ◀──redirect to pay_url──────────────────────────────────────────────────── Partner site
Member ──"Pay R950 by card"──▶ Shooting Sports /pay/{token}
                                   │ initializeSplitTransaction(subaccount=you, charge=0, bearer=subaccount)
                                   ▼
Member ──pays by card──▶ Paystack Checkout
Paystack ──charge.success──▶ Shooting Sports webhook ──signed POST──▶ Partner /webhooks/shootingsports ──▶ your settler
Paystack ──browser callback──▶ Shooting Sports callback ──▶ /pay/{token} receipt
                                   └── "Back to {your site}" ──▶ Partner return URL
                                           └── GET /api/partner/v1/checkouts/{reference} ──▶ settle if paid
```

Only Shooting Sports talks to Paystack. You never hold Paystack keys and never see a card.

Shooting Sports takes no cut: `transaction_charge = 0`, `bearer = subaccount`. Your subaccount pays Paystack's ~3% processing fee off the settled amount, and the rest arrives in your bank account about three working days later.

## Before you start

- Your organisation must exist on Shooting Sports (in the `organisations` table — ask staff to add it if it does not).
- The organisation must have an **Active** payout account with a Paystack subaccount. The create-checkout endpoint returns `payee_not_ready` until that is in place. The approval workflow is in [Filament → Payout accounts](/admin/payout-accounts).
- Your webhook endpoint must be reachable over HTTPS from Shooting Sports' egress IP.
- You must have an HTTPS URL on your own domain for the browser return (and it must match the registered `allowed_return_host`).

## 1. Get credentials

Staff can either use Filament → Partner sites → Create, or the Artisan command on the Shooting Sports server:

```bash
php artisan partners:register \
    "Pretoria Precision Rifle Club" \
    pprc \
    https://pretoriaprc.co.za/webhooks/shootingsports
```

The command prints three values **once**:

| Credential       | What it is                                                                                |
|------------------|-------------------------------------------------------------------------------------------|
| `key_id`         | Public identifier. You send it in `X-Partner-Key` on every call.                          |
| `signing_secret` | HMAC key for signing **your** calls to us. 64 hex chars. Treat like a password.           |
| `webhook_secret` | HMAC key we sign **our** `checkout.paid` notifications with. You verify incoming hits.    |

Both secrets are encrypted at rest in Shooting Sports' database. If you lose them, use Filament → Partner sites → Edit → Reveal, or rotate with `php artisan partners:rotate-secret <key_id> {signing|webhook}`.

## 2. Sign requests to us

Every call to `/api/partner/v1/*` must include three headers:

| Header                 | Value                                                         |
|------------------------|---------------------------------------------------------------|
| `X-Partner-Key`        | Your `key_id`.                                                |
| `X-Partner-Timestamp`  | Current Unix seconds (not milliseconds).                      |
| `X-Partner-Signature`  | `hex(hmac_sha256(timestamp + "." + raw_body, signing_secret))`|

- For `GET` requests `raw_body` is the empty string.
- For `POST` requests `raw_body` is the **exact** bytes you send on the wire. Build it once and reuse it, do not re-serialise.
- Clock skew window is ±5 minutes. A stale or unsynchronised server clock is the most common cause of `bad_signature`.
- Compare with `hash_equals` on your side when you verify ours.

### PHP example (Guzzle / Laravel Http client)

```php
use Illuminate\Support\Facades\Http;

$body = json_encode($payload, JSON_THROW_ON_ERROR);
$timestamp = time();
$signature = hash_hmac('sha256', $timestamp.'.'.$body, $signingSecret);

$response = Http::withHeaders([
    'X-Partner-Key' => $keyId,
    'X-Partner-Timestamp' => (string) $timestamp,
    'X-Partner-Signature' => $signature,
    'Content-Type' => 'application/json',
])
    ->withBody($body, 'application/json')
    ->post('https://shootingsports.co.za/api/partner/v1/checkouts');
```

## 3. Create a checkout

`POST /api/partner/v1/checkouts`

Request body:

```json
{
  "reference": "PPRC-20261215-0042",
  "purpose": "membership",
  "amount_cents": 95000,
  "currency": "ZAR",
  "email": "member@example.com",
  "customer_name": "Jane Smith",
  "description": "PPRC membership renewal 2027",
  "return_url": "https://pretoriaprc.co.za/payments/card/return",
  "payee_organisation_slug": null
}
```

Field notes:

- `reference` — your identifier for what is being paid. Unique on your side. We enforce uniqueness per partner.
- `purpose` — one of `membership`, `match_entry`, `shop_order`. Shows up in the webhook body so your router does not have to decode metadata.
- `amount_cents` — integer, minimum 100. Currency is `ZAR`.
- `email` — the member's email. Shown masked on the pay page and sent to Paystack as the Checkout customer.
- `customer_name` — the person's full name. Shown under the amount on the pay page and forwarded to Paystack as a `custom_fields` entry so the receipt reads "Payer: Jane Smith" instead of a masked email. Required.
- `description` — one line shown on the pay page and on the Paystack receipt.
- `return_url` — HTTPS URL where the member lands after paying. The host must match the `allowed_return_host` you registered. We append `?reference={your_reference}` when we send them back.
- `payee_organisation_slug` — leave `null` to use your organisation's default subaccount. Pass an organisation slug to redirect the payout to a different organisation that you own (your organisation or a direct child of it on Shooting Sports). The pre-rename key `payee` is still accepted as a deprecated alias for one release.

Response (`201 Created` on first call, `200 OK` on a repeat of a pending row):

```json
{
  "reference": "PPRC-20261215-0042",
  "status": "pending",
  "pay_url": "https://shootingsports.co.za/pay/Xk3...40chars",
  "expires_at": "2026-12-16T06:58:12+02:00"
}
```

- `expires_at` is 24 hours after the row was created — past that point our `partners:expire-checkouts` safety net will flip the row to `expired` and send you a `partner_checkout.expired` webhook. Treat it as a hint for your reconcile loop.
- We do **not** call Paystack here. The split transaction fires on the pay page when the member presses Pay.
- Repeat the exact same body and you get the same `pay_url` back. Safe to retry on timeouts.

## 4. Redirect the member to the pay URL

Just send a `302` to `pay_url`. The member fills in their card on Paystack Checkout and we handle the rest.

Nothing else is required on your side until the member returns.

## 5. Handle the webhook

As soon as Paystack confirms the charge we queue a signed `POST` to the `webhook_url` you registered. The same endpoint also receives `.failed` (amount or currency mismatch between what we told Paystack to charge and what Paystack reports) and `.expired` (24 hours of pending with no successful charge).

The same `X-Partner-*` header trio used for inbound calls is reused for outbound deliveries, so you only ever implement one signing scheme and one set of header names.

Headers:

| Header                 | Value                                                            |
|------------------------|------------------------------------------------------------------|
| `X-Partner-Key`        | Your `key_id`. Informational — lets you reject deliveries for someone else's key before you even run HMAC. |
| `X-Partner-Timestamp`  | Unix seconds of when we signed the body.                         |
| `X-Partner-Signature`  | `hex(hmac_sha256(timestamp + "." + raw_body, webhook_secret))`   |
| `Content-Type`         | `application/json`                                               |

Body for `partner_checkout.paid`:

```json
{
  "event": "partner_checkout.paid",
  "reference": "PPRC-20261215-0042",
  "paystack_reference": "ssp_abc123...",
  "purpose": "membership",
  "amount_cents": 95000,
  "currency": "ZAR",
  "paid_at": "2026-12-15T06:58:12+02:00"
}
```

Body for `partner_checkout.failed` — no `paystack_reference`, no `paid_at`, with an optional `reason` string:

```json
{
  "event": "partner_checkout.failed",
  "reference": "PPRC-20261215-0042",
  "purpose": "membership",
  "amount_cents": 95000,
  "currency": "ZAR",
  "reason": "amount_or_currency_mismatch"
}
```

Body for `partner_checkout.expired` — same fields as `.failed` minus `reason`:

```json
{
  "event": "partner_checkout.expired",
  "reference": "PPRC-20261215-0042",
  "purpose": "membership",
  "amount_cents": 95000,
  "currency": "ZAR"
}
```

What your handler must do:

1. Read the **raw** request body before any framework middleware parses or re-serialises it.
2. Verify `X-Partner-Timestamp` is within ±5 minutes of your clock.
3. Compute `hash_hmac('sha256', $timestamp.'.'.$rawBody, $webhookSecret)` and `hash_equals` it against `X-Partner-Signature`. Reject with `401` on mismatch.
4. Route on `event`, then look up your record by `reference`. If the reference is unknown, log it and return `200` so we stop retrying.
5. Settle idempotently on `.paid` — `paystack_reference` is unique per charge, use it as the idempotency key. On `.failed` / `.expired` just mark your row and release any hold on the underlying resource (shop stock, match slot, etc.).
6. Return any `2xx` status within 15 seconds to ACK. Anything else (or a timeout) is treated as a failure and we retry.

### PHP verification snippet

```php
$rawBody = file_get_contents('php://input');
$timestamp = (int) ($_SERVER['HTTP_X_PARTNER_TIMESTAMP'] ?? 0);
$signature = (string) ($_SERVER['HTTP_X_PARTNER_SIGNATURE'] ?? '');

if (abs(time() - $timestamp) > 300) {
    http_response_code(401);
    exit;
}

$expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $webhookSecret);

if (! hash_equals($expected, $signature)) {
    http_response_code(401);
    exit;
}

// Safe to decode and process.
```

## 6. Confirm on return

When the member clicks "Back to \<your site\>" on the pay page, we redirect to:

```
{your return_url}?reference={partner_reference}
```

Your return handler should:

1. Call `GET /api/partner/v1/checkouts/{reference}` with the same signed-headers recipe (empty body).
2. If `status` is `paid`, show "Payment received" and run your settler — the webhook has probably already fired, but the webhook might be a few seconds behind the browser, in which case **this call will trigger the verify + settle on our side** so you see `paid` on the very first poll.
3. If `status` is `pending`, show "Still confirming, we'll email you". Your settler will run when the webhook arrives.
4. If `status` is `failed` or `expired`, show "Payment not completed, try again or pay by EFT".

Response shape:

```json
{
  "reference": "PPRC-20261215-0042",
  "paystack_reference": "ssp_abc123...",
  "status": "paid",
  "amount_cents": 95000,
  "currency": "ZAR",
  "paid_at": "2026-12-15T06:58:12+02:00",
  "expires_at": "2026-12-16T06:58:12+02:00",
  "channel": "card"
}
```

## Error reference

| HTTP | `error` body                     | When it happens                                                                 |
|------|----------------------------------|---------------------------------------------------------------------------------|
| 401  | `missing_signature_headers`      | One of the three `X-Partner-*` headers is missing.                              |
| 401  | `bad_timestamp`                  | `X-Partner-Timestamp` is not a positive integer.                                |
| 401  | `stale_timestamp`                | More than 5 minutes out from server time. Check your clock.                     |
| 401  | `unknown_or_inactive_key`        | `X-Partner-Key` is not registered, or the partner has been toggled inactive.    |
| 401  | `bad_signature`                  | HMAC did not match. Re-check you signed the exact raw body.                     |
| 404  | `not_found`                      | `GET /checkouts/{reference}` for a reference that belongs to another partner.   |
| 409  | `already_paid`                   | `POST` for a reference that is already paid — do not re-send.                   |
| 409  | `reference_conflict`             | `POST` for an existing pending reference with a different `amount_cents`.       |
| 422  | `return_url_host_not_allowed`    | `return_url` host does not match `allowed_return_host`.                         |
| 422  | `payee_not_allowed`              | `payee` is not your organisation or a direct child of it.                       |
| 422  | `payee_not_ready`                | The payee has no Active payout account with a Paystack subaccount yet.         |
| 422  | `validation` (standard Laravel)  | Missing or malformed field — see the `errors` object.                           |
| 429  | —                                | Throttle: 60 requests per minute per key.                                       |

## Expiry and retries

- A pending checkout is marked `expired` 24 hours after it was created. We run one final `verifyTransaction` against Paystack first in case the member paid at the last second; if that is successful we settle and send you the `partner_checkout.paid` webhook instead of expiring. Otherwise we flip the row to `expired` and send you `partner_checkout.expired`.
- All three event types (`partner_checkout.paid` / `.failed` / `.expired`) are retried with backoff `1, 5, 15, 60, 240` minutes then hourly for up to 24 hours. Your 500 or timeout will come back. Your 2xx stops the retries.
- `notified_at` is stamped the first time you ACK. A retry after that is a no-op.

Your settler must be idempotent on `paystack_reference`. Design for "the webhook arrives twice" and "the return handler and the webhook settle at the same moment" — both are expected.

## Rotating a leaked secret

If `signing_secret` leaks:

1. Staff runs `php artisan partners:rotate-secret <your_key_id> signing` on the Shooting Sports server.
2. The partner pastes the new value into Site Settings.
3. All in-flight requests from your side will 401 `bad_signature` until step 2.

If `webhook_secret` leaks:

1. Staff runs `php artisan partners:rotate-secret <your_key_id> webhook`.
2. The partner updates its webhook verifier with the new value.
3. The next `checkout.paid` we send will be signed with the new secret.

To stop traffic entirely while you investigate: Filament → Partner sites → Edit → Active off. Every subsequent request from your `key_id` 401s `unknown_or_inactive_key` until you flip it back on.

## Embed match results

Shooting Sports publishes every match result at a stable URL you can embed directly in your own site. Nothing on your side has to be built — it is a plain HTML iframe, no JavaScript, no signing, no credentials.

Two modes:

- **Single match:** `?event={match-slug}` renders that one match's results, grouped by discipline and division with the podium highlighted.
- **Club or federation roll-up:** `?organisation={club-or-federation-slug}` renders the organisation's most recent 25 results across every hosted match.

The hosted embed page lives at:

```text
https://shootingsports.co.za/embed/results?event={slug}
https://shootingsports.co.za/embed/results?organisation={slug}
```

Both URLs serve a `noindex` themed page and accept the same theme query parameters (`theme=light|dark`, plus hex `accent`, `color`, `bg`, `ink`, and an allow-listed `font`) as the calendar embed. Height is set by the iframe itself, so pick whatever fits your layout (320–1600 px).

Organisation embeds require the organisation's `embed` feature flag on their Shooting Sports plan — the embed 404s otherwise. Event embeds have no gate: if the match is published, the results page is public.

### Raw iframe

```html
<iframe
  src="https://shootingsports.co.za/embed/results?event=2027-pprc-club-champs"
  width="100%" height="520" loading="lazy"
  style="width:100%;min-height:520px;border:0" title="Match results">
</iframe>
```

### WordPress shortcode

If you install the [Shooting Sports WordPress plugin](https://shootingsports.co.za/partners/integration), drop either shortcode on a page:

```text
[ss_results event="2027-pprc-club-champs"]
[ss_results organisation="pprc" height="640" theme="dark"]
```

Exactly one of `event` or `organisation` is required. If both are given, `event` wins. All the theme parameters (`theme`, `accent`, `color`, `bg`, `ink`, `font`) are passed through to the embed URL so the frame colour-matches your site.

### oEmbed

Both URL shapes advertise oEmbed discovery via `<link rel="alternate" type="application/json+oembed">`, so the WordPress block editor (and anything else that follows oEmbed) will render a Shooting Sports results embed from a bare URL paste. The oEmbed endpoint only honours same-host embed URLs — pasting an evil third-party look-alike URL 404s.
