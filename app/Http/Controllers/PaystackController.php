<?php

namespace App\Http\Controllers;

use App\Enums\MembershipInvoicePaymentMethod;
use App\Mail\ProRenewalFailed;
use App\Models\Event;
use App\Models\MembershipInvoice;
use App\Models\Organisation;
use App\Models\PartnerCheckout;
use App\Models\PaystackEvent;
use App\Models\User;
use App\Services\Entries\RecordEventEntryPayment;
use App\Services\Memberships\RecordMembershipPayment;
use App\Services\Partners\RecordPartnerCheckoutPayment;
use App\Services\Paystack\ClubSubscriptionApplier;
use App\Services\Paystack\EventPlatformFeeApplier;
use App\Services\Paystack\PaystackClient;
use App\Services\Paystack\SubscriptionApplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

/**
 * Two entry points for Paystack:
 *
 *   GET  /paystack/callback  — browser return after Checkout. Verifies
 *                              the transaction, upgrades the user, and
 *                              redirects with a flash message.
 *
 *   POST /paystack/webhook   — server-to-server delivery for every
 *                              subsequent event (renewals, cancels,
 *                              failed cards). Signature-verified,
 *                              deduped, then dispatched to handlers.
 *
 * Neither route is behind auth — Paystack Checkout may return the
 * customer on a different session and the webhook comes from
 * Paystack's IPs, not the customer. The user is identified by the
 * metadata / customer email in the payload.
 */
class PaystackController extends Controller
{
    public function __construct(
        private readonly PaystackClient $client,
        private readonly SubscriptionApplier $applier,
    ) {}

    public function callback(Request $request): RedirectResponse
    {
        $reference = (string) $request->query('reference', '');

        if ($reference === '') {
            return redirect('/upgrade')->with('status', 'Missing transaction reference. Nothing was charged.');
        }

        try {
            $verified = $this->client->verifyTransaction($reference);
        } catch (\Throwable $e) {
            report($e);

            return redirect('/upgrade')->with('status', 'Could not verify that transaction. If your card was charged, contact us and we will fix it manually.');
        }

        if (($verified['status'] ?? '') !== 'success') {
            return redirect('/upgrade')->with('status', 'Payment was not completed. Nothing was charged.');
        }

        if ($this->isPartnerCheckoutPayment($verified)) {
            $checkout = app(RecordPartnerCheckoutPayment::class)->apply($verified);

            // Send the member back to their pay page — it will show the
            // receipt (on success) or the failure state. From there they
            // click "Back to <partner>" to return to the partner site.
            if ($checkout instanceof PartnerCheckout) {
                return redirect()->route('pay.show', ['token' => $checkout->public_token]);
            }

            // Fallback: no checkout could be resolved from the verified
            // payload. Send the member somewhere safe rather than the
            // Pro upgrade page (which would be nonsensical here).
            return redirect('/')->with('status', 'We could not match that payment. If your card was charged, contact the club with the Paystack reference.');
        }

        if ($this->isEventEntryPayment($verified)) {
            $entry = app(RecordEventEntryPayment::class)->markPaid($verified);
            $entry?->load('event');
            $target = $entry?->event?->publicUrl() ?? route('calendar');

            return redirect($target)->with('status', 'You are entered. The fee was paid on this site.');
        }

        if ($this->isClubMembershipPayment($verified)) {
            $invoice = $this->markMembershipPaid($verified);

            // my-memberships lands in Phase 3; until it ships we send
            // the member home with a flash message.
            $target = $invoice !== null && Route::has('my-memberships')
                ? route('my-memberships')
                : '/';

            return redirect($target)->with('status', 'Membership payment received. Your renewal is active.');
        }

        if ($this->isClubPlanPayment($verified)) {
            $organisation = app(ClubSubscriptionApplier::class)->applyFromCharge($verified);
            $target = $organisation instanceof Organisation
                ? route('club-plan.show', $organisation)
                : '/';

            return redirect($target)->with('status', 'The club subscription is active.');
        }

        if ($this->isEventPlatformFeePayment($verified)) {
            $event = app(EventPlatformFeeApplier::class)->applyFromCharge($verified);

            if (! $event instanceof Event) {
                return redirect('/')->with('status', 'We could not match that payment to an event. If your card was charged, contact us with the reference.');
            }

            return redirect($event->publicUrl())->with('status', $this->eventFeeReceivedMessage($verified));
        }

        $user = $this->resolveUserFromVerified($verified);

        if (! $user instanceof User) {
            Log::warning('Paystack callback: could not resolve user for reference', [
                'reference' => $reference,
                'customer_email' => data_get($verified, 'customer.email'),
                'metadata' => data_get($verified, 'metadata'),
            ]);

            return redirect('/upgrade')->with('status', 'We could not match that payment to your account. If your card was charged, contact us with the reference and we will sort it out.');
        }

        $cycle = $this->cycleFromMetadata($verified) ?? 'monthly';

        $this->applier->applyInitialSubscription($user, $reference, $verified, $cycle);

        // Log the user in if they're not already (Paystack Checkout can
        // land the customer on a fresh browser session, e.g. after
        // completing on their phone).
        if (auth()->guest()) {
            auth()->login($user);
        }

        return redirect()->route('my-calendar')->with('status', 'Welcome to Pro. Renewal happens automatically at the end of each billing cycle.');
    }

    /**
     * User-triggered cancel from the /upgrade page. Calls Paystack to
     * stop future charges, marks the local user as cancelling, and
     * leaves plan_expires_at alone — the customer keeps Pro until the
     * end of the billing period they've already paid for.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        if (! $user->hasActiveSubscription()) {
            return redirect('/upgrade')->with('status', 'No active subscription to cancel.');
        }

        try {
            // Cancelling a Paystack subscription requires the SUB_ code
            // AND a one-time email_token that we have to fetch fresh —
            // Paystack does not expose it on the subscription list.
            $sub = $this->client->fetchSubscription($user->paystack_subscription_code);
            $token = (string) ($sub['email_token'] ?? '');

            if ($token === '') {
                throw new \RuntimeException('Paystack did not return an email_token for the subscription.');
            }

            $this->client->disableSubscription($user->paystack_subscription_code, $token);
        } catch (\Throwable $e) {
            report($e);

            return redirect('/upgrade')->with('status', 'Could not cancel automatically. Email us and we will do it manually. No further charges will happen.');
        }

        $this->applier->applyCancellation($user);

        return redirect('/upgrade')->with('status', 'Cancelled. Pro stays active until '.$user->fresh()->plan_expires_at?->format('j M Y').'.');
    }

    public function webhook(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('x-paystack-signature', '');
        $secretKey = PaystackClient::webhookSigningSecret();

        if ($secretKey === '' || $signature === '' || ! PaystackClient::verifyWebhookSignature($rawBody, $signature, $secretKey)) {
            // Return 200 anyway per Paystack docs — a 401 causes their
            // retry queue to keep hammering the endpoint. Log for audit
            // then move on.
            Log::warning('Paystack webhook rejected (bad signature or missing secret)', [
                'signature_present' => $signature !== '',
                'secret_present' => $secretKey !== '',
                'ip' => $request->ip(),
            ]);

            return response()->json(['status' => 'invalid'], 200);
        }

        $payload = json_decode($rawBody, true) ?: [];
        $eventId = (string) ($payload['id'] ?? '');
        $eventType = (string) ($payload['event'] ?? '');

        if ($eventId === '' || $eventType === '') {
            return response()->json(['status' => 'malformed'], 200);
        }

        // Idempotency via unique PK on paystack_events.id. If we've
        // already logged this exact event we short-circuit — Paystack
        // retries the same event multiple times on any 5xx or timeout.
        $event = PaystackEvent::query()->find($eventId);

        if ($event !== null && $event->processed_at !== null) {
            return response()->json(['status' => 'already_processed'], 200);
        }

        if ($event === null) {
            $event = PaystackEvent::create([
                'id' => $eventId,
                'event_type' => $eventType,
                'reference' => (string) data_get($payload, 'data.reference', '') ?: null,
                'payload' => $payload,
            ]);
        }

        try {
            DB::transaction(function () use ($event, $eventType, $payload): void {
                $this->dispatch($eventType, (array) ($payload['data'] ?? []));
                $event->forceFill(['processed_at' => now(), 'error' => null])->save();
            });
        } catch (\Throwable $e) {
            report($e);
            $event->forceFill(['error' => $e->getMessage()])->save();

            // 500 makes Paystack retry — we want that when our own
            // handler bombed. Only signature / dedup skips return 200.
            return response()->json(['status' => 'handler_failed'], 500);
        }

        return response()->json(['status' => 'ok'], 200);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function dispatch(string $eventType, array $data): void
    {
        match ($eventType) {
            'charge.success' => $this->onChargeSuccess($data),
            'subscription.create' => $this->onSubscriptionCreate($data),
            'subscription.disable', 'subscription.not_renew' => $this->onSubscriptionCancelled($data),
            'invoice.payment_failed' => $this->onInvoicePaymentFailed($data),
            default => null, // Unknown events are recorded but not processed. Fine.
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isEventEntryPayment(array $data): bool
    {
        return $this->metadataPurposeIs($data, 'event_entry');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isClubMembershipPayment(array $data): bool
    {
        return $this->metadataPurposeIs($data, 'club_membership');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isClubPlanPayment(array $data): bool
    {
        return $this->metadataPurposeIs($data, 'club_plan');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isEventPlatformFeePayment(array $data): bool
    {
        return $this->metadataPurposeIs($data, 'event_platform_fee');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function eventFeeReceivedMessage(array $data): string
    {
        $codes = [];
        $lines = data_get($data, 'metadata.lines');

        if (is_array($lines)) {
            foreach ($lines as $line) {
                if (is_array($line) && is_string($line['code'] ?? null)) {
                    $codes[] = $line['code'];
                }
            }
        }

        $unlock = in_array('once_off_event', $codes, true);
        $deadcenter = in_array('deadcenter_support', $codes, true);

        if ($unlock && $deadcenter) {
            return 'Once-off event fee and DeadCenter admin & support received. On-site registration is open for this match.';
        }

        if ($deadcenter) {
            return 'DeadCenter admin & support received for this match.';
        }

        return 'Once-off event fee received. On-site registration is open for this match.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isPartnerCheckoutPayment(array $data): bool
    {
        return $this->metadataPurposeIs($data, 'partner_checkout');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function metadataPurposeIs(array $data, string $expected): bool
    {
        $purpose = data_get($data, 'metadata.purpose');

        if (is_string($purpose)) {
            return $purpose === $expected;
        }

        $metadata = $data['metadata'] ?? null;

        if (is_string($metadata)) {
            $decoded = json_decode($metadata, true);

            return is_array($decoded) && ($decoded['purpose'] ?? null) === $expected;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function markMembershipPaid(array $data): ?MembershipInvoice
    {
        $invoiceId = (int) data_get($data, 'metadata.invoice_id', 0);

        if ($invoiceId <= 0) {
            // Fall back to the Paystack reference — if we initialised
            // the transaction we stored the reference against the
            // invoice before sending the user to Checkout.
            $reference = (string) data_get($data, 'reference', '');
            if ($reference === '') {
                return null;
            }

            $invoice = MembershipInvoice::query()->where('paystack_reference', $reference)->first();
        } else {
            $invoice = MembershipInvoice::query()->find($invoiceId);
        }

        if (! $invoice instanceof MembershipInvoice) {
            Log::warning('Paystack club_membership: invoice not found', [
                'invoice_id' => $invoiceId,
                'reference' => data_get($data, 'reference'),
            ]);

            return null;
        }

        return app(RecordMembershipPayment::class)(
            $invoice,
            MembershipInvoicePaymentMethod::Paystack,
            (string) data_get($data, 'reference', '') ?: null,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function onChargeSuccess(array $data): void
    {
        if ($this->isPartnerCheckoutPayment($data)) {
            app(RecordPartnerCheckoutPayment::class)->apply($data);

            return;
        }

        if ($this->isEventEntryPayment($data)) {
            app(RecordEventEntryPayment::class)->markPaid($data);

            return;
        }

        if ($this->isClubMembershipPayment($data)) {
            $this->markMembershipPaid($data);

            return;
        }

        if ($this->isClubPlanPayment($data)) {
            app(ClubSubscriptionApplier::class)->applyFromCharge($data);

            return;
        }

        if ($this->isEventPlatformFeePayment($data)) {
            app(EventPlatformFeeApplier::class)->applyFromCharge($data);

            return;
        }

        $email = (string) data_get($data, 'customer.email', '');
        $subscriptionCode = (string) data_get($data, 'plan_object.subscription_code', '');

        $user = $this->resolveUser($email, $subscriptionCode);

        if (! $user instanceof User) {
            return;
        }

        $planInterval = (string) data_get($data, 'plan.interval', '');
        $cycle = $planInterval === 'annually' ? 'annual' : 'monthly';

        // First-charge and renewal look almost identical in the payload
        // — we distinguish by whether we've already recorded this user
        // as subscribed. First time: applyInitialSubscription (sets the
        // authorisation + customer code). Subsequent: applyRenewal.
        if ($user->paystack_subscription_code === null || $user->paystack_customer_code === null) {
            $this->applier->applyInitialSubscription(
                user: $user,
                reference: (string) ($data['reference'] ?? ''),
                verified: $data,
                cycle: $cycle,
            );
        } else {
            $this->applier->applyRenewal($user, $cycle);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function onSubscriptionCreate(array $data): void
    {
        if ($this->isClubPlanPayment($data)) {
            app(ClubSubscriptionApplier::class)->rememberCodes($data);

            return;
        }

        $email = (string) data_get($data, 'customer.email', '');
        $subscriptionCode = (string) data_get($data, 'subscription_code', '');
        $customerCode = (string) data_get($data, 'customer.customer_code', '');

        $user = $this->resolveUser($email, $subscriptionCode);

        if (! $user instanceof User) {
            return;
        }

        // Fill in the codes if the callback missed them (Paystack
        // sometimes fires subscription.create before charge.success
        // is fully persisted on their side).
        $user->forceFill([
            'paystack_subscription_code' => $subscriptionCode !== '' ? $subscriptionCode : $user->paystack_subscription_code,
            'paystack_customer_code' => $customerCode !== '' ? $customerCode : $user->paystack_customer_code,
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function onSubscriptionCancelled(array $data): void
    {
        $subscriptionCode = (string) data_get($data, 'subscription_code', '');
        $organisation = $subscriptionCode !== ''
            ? Organisation::query()->where('paystack_subscription_code', $subscriptionCode)->first()
            : null;

        if ($organisation instanceof Organisation) {
            app(ClubSubscriptionApplier::class)->applyCancellation($organisation);

            return;
        }

        $email = (string) data_get($data, 'customer.email', '');

        $user = $this->resolveUser($email, $subscriptionCode);

        if (! $user instanceof User) {
            return;
        }

        $this->applier->applyCancellation($user);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function onInvoicePaymentFailed(array $data): void
    {
        // Pro stays live until plan_expires_at rolls past; Paystack
        // retries the charge on its own. We only tell the subscriber
        // so they can update their card before the window closes.
        Log::info('Paystack invoice payment failed', [
            'reference' => data_get($data, 'reference'),
            'customer_email' => data_get($data, 'customer.email'),
        ]);

        $subscriptionCode = (string) data_get($data, 'subscription.subscription_code', '');

        if ($subscriptionCode !== '' && Organisation::query()->where('paystack_subscription_code', $subscriptionCode)->exists()) {
            return;
        }

        $user = $this->resolveUser((string) data_get($data, 'customer.email', ''), $subscriptionCode);

        if (! $user instanceof User || $user->paystack_subscription_code === null) {
            return;
        }

        Mail::send(new ProRenewalFailed($user));
    }

    /**
     * Send the subscriber to Paystack's hosted page to replace the
     * card on file. Reached from /me/settings and the renewal-failed
     * email.
     */
    public function updateCard(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User || $user->paystack_subscription_code === null) {
            return redirect()->route('me.settings')->with('status', 'There is no card subscription on this account to update.');
        }

        try {
            $link = $this->client->subscriptionManageLink($user->paystack_subscription_code);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('me.settings')->with('status', 'Could not open the card update page. Try again in a minute, or email us if it keeps failing.');
        }

        return redirect()->away($link);
    }

    /**
     * @param  array<string, mixed>  $verified
     */
    private function resolveUserFromVerified(array $verified): ?User
    {
        $metadataUserId = (int) data_get($verified, 'metadata.user_id', 0);
        if ($metadataUserId > 0) {
            $user = User::query()->find($metadataUserId);
            if ($user instanceof User) {
                return $user;
            }
        }

        $email = (string) data_get($verified, 'customer.email', '');

        return $this->resolveUser($email, '');
    }

    private function resolveUser(string $email, string $subscriptionCode): ?User
    {
        if ($subscriptionCode !== '') {
            $bySub = User::query()->where('paystack_subscription_code', $subscriptionCode)->first();
            if ($bySub instanceof User) {
                return $bySub;
            }
        }

        if ($email !== '') {
            $byEmail = User::query()->whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
            if ($byEmail instanceof User) {
                return $byEmail;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $verified
     */
    private function cycleFromMetadata(array $verified): ?string
    {
        $cycle = (string) data_get($verified, 'metadata.cycle', '');
        if ($cycle === 'annual' || $cycle === 'monthly') {
            return $cycle;
        }

        // Fall back to the plan interval on the verified transaction —
        // Paystack returns 'monthly' or 'annually' on the plan object.
        $interval = (string) data_get($verified, 'plan.interval', '');

        return $interval === 'annually' ? 'annual' : ($interval === 'monthly' ? 'monthly' : null);
    }
}
