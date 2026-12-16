<?php

namespace App\Http\Controllers;

use App\Enums\PaystackFeeBearer;
use App\Models\PartnerCheckout;
use App\Services\Paystack\PaystackClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Public pay page reached by an unguessable 40-char token. No login
 * is required — PPRC members never need a Shooting Sports account.
 *
 * The routes send `noindex, nofollow` and are rate-limited per IP so
 * the token space cannot be walked by a crawler. The token itself is
 * random and the pay-page URL is never shared with search engines.
 *
 * Paystack initialise fires on POST /pay/{token} — not on GET — so a
 * bot that scrapes the page does not consume a Paystack reference.
 */
class PayPageController extends Controller
{
    public function __construct(private readonly PaystackClient $paystack) {}

    public function show(Request $request, string $token): Response
    {
        $checkout = $this->findOr404($token);

        $checkout->loadMissing('partnerSite', 'payeeOrganisation');

        return response()
            ->view('public.pay', [
                'checkout' => $checkout,
                'maskedEmail' => $this->maskEmail($checkout->email),
                'status' => session('status'),
                'returnUrl' => $this->returnUrlWithReference($checkout),
            ])
            ->withHeaders([
                'X-Robots-Tag' => 'noindex, nofollow',
                'Cache-Control' => 'no-store, max-age=0',
            ]);
    }

    public function start(Request $request, string $token): RedirectResponse
    {
        $checkout = $this->findOr404($token);

        if (! $checkout->isPending()) {
            // Paid / expired / failed — the GET page will show the
            // right state; just send them back there.
            return redirect()->route('pay.show', ['token' => $checkout->public_token]);
        }

        $checkout->loadMissing('payeeOrganisation.payoutAccount');

        $payee = $checkout->payeeOrganisation;
        $payoutAccount = $payee?->payoutAccount;
        $subaccountCode = $payoutAccount?->paystack_subaccount_code;

        if ($payee === null || $payoutAccount === null || ! $payoutAccount->acceptsOnlinePayments() || blank($subaccountCode)) {
            return redirect()
                ->route('pay.show', ['token' => $checkout->public_token])
                ->with('status', 'Card payments are unavailable right now. Try again or pay by EFT.');
        }

        $reference = PartnerCheckout::generatePaystackReference();

        try {
            $init = $this->paystack->initializeSplitTransaction(
                email: $checkout->email,
                amountCents: $checkout->amount_cents,
                subaccountCode: (string) $subaccountCode,
                transactionChargeCents: 0,
                bearer: PaystackFeeBearer::Subaccount->value,
                callbackUrl: route('paystack.callback'),
                reference: $reference,
                metadata: $this->paystackMetadata($checkout),
            );
        } catch (\Throwable $e) {
            report($e);

            Log::warning('partner_checkout: initializeSplitTransaction failed', [
                'checkout_id' => $checkout->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('pay.show', ['token' => $checkout->public_token])
                ->with('status', 'Card payments are unavailable right now. Try again or pay by EFT.');
        }

        // Stamp the reference before the redirect so the webhook can
        // resolve the checkout even if the member closes the Paystack
        // tab before we see the callback.
        $checkout->forceFill([
            'paystack_reference' => $init['reference'] ?? $reference,
        ])->save();

        return redirect()->away($init['authorization_url']);
    }

    private function findOr404(string $token): PartnerCheckout
    {
        /** @var PartnerCheckout|null $checkout */
        $checkout = PartnerCheckout::query()
            ->where('public_token', $token)
            ->first();

        if (! $checkout instanceof PartnerCheckout) {
            abort(404);
        }

        return $checkout;
    }

    private function returnUrlWithReference(PartnerCheckout $checkout): string
    {
        $url = $checkout->return_url;
        $separator = str_contains($url, '?') ? '&' : '?';

        return $url.$separator.http_build_query([
            'reference' => $checkout->partner_reference,
        ]);
    }

    /**
     * Paystack `metadata.custom_fields` entries render on the hosted
     * receipt under the amount. We use that to put a human name on
     * the receipt instead of leaving a stranger to recognise the
     * partner's reference. `partner_checkout_id` / `partner_reference`
     * remain top-level on metadata because the webhook settler
     * reads them by name, not from custom_fields.
     *
     * @return array<string, mixed>
     */
    private function paystackMetadata(PartnerCheckout $checkout): array
    {
        $metadata = [
            'purpose' => 'partner_checkout',
            'partner_checkout_id' => $checkout->id,
            'partner_reference' => $checkout->partner_reference,
        ];

        $customerName = (string) $checkout->customer_name;

        if ($customerName !== '') {
            $metadata['custom_fields'] = [
                [
                    'display_name' => 'Payer',
                    'variable_name' => 'payer_name',
                    'value' => $customerName,
                ],
            ];
        }

        return $metadata;
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);

        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return $email;
        }

        [$local, $domain] = $parts;

        $visible = substr($local, 0, 2);

        return $visible.'•••@'.$domain;
    }
}
