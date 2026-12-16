<?php

namespace App\Http\Controllers\Api\Partner;

use App\Enums\PartnerCheckoutPurpose;
use App\Enums\PartnerCheckoutStatus;
use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\PartnerCheckout;
use App\Models\PartnerSite;
use App\Services\Partners\RecordPartnerCheckoutPayment;
use App\Services\Paystack\PaystackClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Server-to-server endpoints the partner site calls when its member
 * picks "Pay by card".
 *
 * Signature verification + partner resolution is already done by the
 * `partner.signed` middleware, which attaches the resolved PartnerSite
 * on the request.
 *
 * Paystack is NOT called here. A row is created in `pending`, and
 * the actual initializeSplitTransaction happens when the member
 * presses Pay on the Shooting Sports pay page. That keeps the API
 * synchronous and free of transport flakes to Paystack.
 */
class CheckoutController extends Controller
{
    public function __construct(private readonly PaystackClient $paystack) {}

    public function store(Request $request): JsonResponse
    {
        $partner = $this->partner($request);

        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:120'],
            'purpose' => ['required', Rule::enum(PartnerCheckoutPurpose::class)],
            'amount_cents' => ['required', 'integer', 'min:100'],
            'currency' => ['required', 'string', 'in:ZAR'],
            'email' => ['required', 'email:rfc'],
            'customer_name' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:255'],
            'return_url' => ['required', 'url'],
            'payee_organisation_slug' => ['nullable', 'string', 'max:120'],
            // `payee` is the pre-rename name. Kept as a deprecated
            // alias for one release so partners that already shipped
            // against the old contract do not break the day we deploy
            // this change. New integrations should use the slug key.
            'payee' => ['nullable', 'string', 'max:120'],
        ]);

        $returnHost = parse_url($validated['return_url'], PHP_URL_HOST);

        if (! is_string($returnHost) || strcasecmp($returnHost, $partner->allowed_return_host) !== 0) {
            return response()->json(['error' => 'return_url_host_not_allowed'], 422);
        }

        $payeeSlug = $validated['payee_organisation_slug'] ?? $validated['payee'] ?? null;

        if (($validated['payee_organisation_slug'] ?? null) === null && ($validated['payee'] ?? null) !== null) {
            Log::info('partner_checkout: deprecated `payee` field used; migrate to `payee_organisation_slug`', [
                'partner_site_id' => $partner->id,
                'reference' => $validated['reference'],
            ]);
        }

        $payee = $this->resolvePayee($partner, $payeeSlug);

        if (! $payee instanceof Organisation) {
            return response()->json(['error' => 'payee_not_allowed'], 422);
        }

        $payee->loadMissing('payoutAccount');
        $payoutAccount = $payee->payoutAccount;

        if ($payoutAccount === null || ! $payoutAccount->acceptsOnlinePayments()) {
            return response()->json(['error' => 'payee_not_ready'], 422);
        }

        /** @var PartnerCheckout|null $existing */
        $existing = PartnerCheckout::query()
            ->where('partner_site_id', $partner->id)
            ->where('partner_reference', $validated['reference'])
            ->first();

        if ($existing instanceof PartnerCheckout) {
            if ($existing->status === PartnerCheckoutStatus::Paid) {
                return response()->json(['error' => 'already_paid'], 409);
            }

            if ($existing->amount_cents !== (int) $validated['amount_cents']) {
                return response()->json(['error' => 'reference_conflict'], 409);
            }

            if ($existing->status === PartnerCheckoutStatus::Pending) {
                return response()->json($this->payload($existing), 200);
            }

            // Failed or expired. Reuse the row with a fresh token so
            // the partner can retry under the same reference without
            // hitting reference_conflict.
            $existing->forceFill([
                'status' => PartnerCheckoutStatus::Pending,
                'public_token' => PartnerCheckout::generatePublicToken(),
                'paystack_reference' => null,
                'paystack_payload' => null,
                'last_notify_error' => null,
                'payee_organisation_id' => $payee->id,
                'subaccount_code' => $payoutAccount->paystack_subaccount_code,
                'email' => $validated['email'],
                'customer_name' => $validated['customer_name'],
                'return_url' => $validated['return_url'],
                'description' => $validated['description'],
                'purpose' => $validated['purpose'],
            ])->save();

            return response()->json($this->payload($existing->fresh()), 200);
        }

        $checkout = PartnerCheckout::query()->create([
            'partner_site_id' => $partner->id,
            'payee_organisation_id' => $payee->id,
            'subaccount_code' => $payoutAccount->paystack_subaccount_code,
            'partner_reference' => $validated['reference'],
            'purpose' => $validated['purpose'],
            'amount_cents' => (int) $validated['amount_cents'],
            'currency' => $validated['currency'],
            'email' => $validated['email'],
            'customer_name' => $validated['customer_name'],
            'return_url' => $validated['return_url'],
            'description' => $validated['description'],
            'public_token' => PartnerCheckout::generatePublicToken(),
            'status' => PartnerCheckoutStatus::Pending,
        ]);

        return response()->json($this->payload($checkout), 201);
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        $partner = $this->partner($request);

        /** @var PartnerCheckout|null $checkout */
        $checkout = PartnerCheckout::query()
            ->where('partner_site_id', $partner->id)
            ->where('partner_reference', $reference)
            ->first();

        if (! $checkout instanceof PartnerCheckout) {
            return response()->json(['error' => 'not_found'], 404);
        }

        // Instant-confirm path: when the partner's return handler
        // arrives faster than the Paystack webhook, this call verifies
        // against Paystack directly and settles so the partner sees
        // the payment on the very first poll.
        if ($checkout->isPending() && $checkout->paystack_reference !== null) {
            $this->verifyAndSettle($checkout);
            $checkout->refresh();
        }

        return response()->json($this->showPayload($checkout));
    }

    private function partner(Request $request): PartnerSite
    {
        $partner = $request->attributes->get('partner_site');

        if (! $partner instanceof PartnerSite) {
            // Should not happen — the middleware guarantees it — but
            // we fail loud rather than carry on with a null partner.
            abort(500, 'Partner site missing from request attributes.');
        }

        return $partner;
    }

    private function resolvePayee(PartnerSite $partner, ?string $slug): ?Organisation
    {
        if ($slug === null || $slug === '') {
            return $partner->organisation;
        }

        /** @var Organisation|null $payee */
        $payee = Organisation::query()->where('slug', $slug)->first();

        if ($payee === null) {
            return null;
        }

        // A non-null payee must be the partner's own organisation
        // or a direct child of it. Match director sub-orgs sit as
        // children under the club in the federation sub-org plan.
        if ($payee->id === $partner->organisation_id) {
            return $payee;
        }

        if ($payee->parent_id === $partner->organisation_id) {
            return $payee;
        }

        return null;
    }

    private function verifyAndSettle(PartnerCheckout $checkout): void
    {
        try {
            $verified = $this->paystack->verifyTransaction((string) $checkout->paystack_reference);
        } catch (\Throwable $e) {
            Log::warning('partner_checkout: verify failed on show', [
                'checkout_id' => $checkout->id,
                'reference' => $checkout->paystack_reference,
                'message' => $e->getMessage(),
            ]);

            return;
        }

        if (($verified['status'] ?? '') !== 'success') {
            return;
        }

        app(RecordPartnerCheckoutPayment::class)->apply($verified);
    }

    /**
     * The 201/200 body on create — intentionally thin so it can't leak
     * the partner's or payee's internal state.
     *
     * @return array<string, mixed>
     */
    private function payload(PartnerCheckout $checkout): array
    {
        return [
            'reference' => $checkout->partner_reference,
            'status' => $checkout->status->value,
            'pay_url' => $checkout->payUrl(),
            'expires_at' => $checkout->expiresAt()?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function showPayload(PartnerCheckout $checkout): array
    {
        $channel = (string) data_get($checkout->paystack_payload ?? [], 'channel', '');

        return [
            'reference' => $checkout->partner_reference,
            'paystack_reference' => $checkout->paystack_reference,
            'status' => $checkout->status->value,
            'amount_cents' => $checkout->amount_cents,
            'currency' => $checkout->currency,
            'paid_at' => $checkout->paid_at?->toIso8601String(),
            'expires_at' => $checkout->expiresAt()?->toIso8601String(),
            'channel' => $channel !== '' ? $channel : null,
        ];
    }
}
