<?php

namespace App\Http\Controllers;

use App\Enums\ClubMemberStatus;
use App\Enums\MembershipInvoiceStatus;
use App\Enums\PaystackFeeBearer;
use App\Models\ClubMember;
use App\Models\MembershipInvoice;
use App\Services\Paystack\PaystackClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/**
 * Signed-URL landing for the renewal reminder email. Lets a member
 * respond from their inbox without signing in: either take the one
 * open invoice to Paystack checkout, or resign from the club (voids
 * open invoices and audits the status change).
 *
 * Every endpoint is protected by `signed` middleware at the route
 * level; the signature expiry gives the member roughly a cycle to
 * act before the link stops working.
 */
class MembershipRenewalResponseController extends Controller
{
    public function __construct(private readonly PaystackClient $paystack) {}

    public function show(Request $request, ClubMember $member): View
    {
        $member->loadMissing('organisation.payoutAccount');

        $invoice = $this->openInvoiceFor($member);
        $onlinePayEnabled = (bool) ($member->organisation?->membership_online_payments)
            && (bool) $member->organisation?->payoutAccount?->acceptsOnlinePayments();

        return view('public.membership-renewal-response', [
            'member' => $member,
            'invoice' => $invoice,
            'onlinePayEnabled' => $onlinePayEnabled,
            'renewUrl' => $this->signedActionUrl('membership.renewal.renew', $member, $request),
            'resignUrl' => $this->signedActionUrl('membership.renewal.resign', $member, $request),
        ]);
    }

    public function renew(Request $request, ClubMember $member): RedirectResponse
    {
        if ($member->status === ClubMemberStatus::Resigned) {
            return redirect()->back()
                ->with('status', 'This membership has already been resigned.');
        }

        $member->loadMissing('organisation.payoutAccount');

        $invoice = $this->openInvoiceFor($member);

        if ($invoice === null) {
            return redirect()->back()
                ->with('status', 'Your club has not issued the next renewal invoice yet. Reply to the reminder email and we will nudge the secretary.');
        }

        $organisation = $member->organisation;
        $payoutAccount = $organisation?->payoutAccount;
        $subaccountCode = $payoutAccount?->paystack_subaccount_code;

        if (! (bool) $organisation?->membership_online_payments
            || $payoutAccount === null
            || ! $payoutAccount->acceptsOnlinePayments()
            || blank($subaccountCode)) {
            return redirect()->back()
                ->with('status', 'This club has not finished setting up online payments. Follow the EFT instructions in the reminder email instead.');
        }

        $email = (string) ($member->email ?? $member->user?->email ?? '');

        if ($email === '') {
            return redirect()->back()
                ->with('status', 'We need an email address on your member record to take payment online. Email the club to add one.');
        }

        try {
            $init = $this->paystack->initializeSplitTransaction(
                email: $email,
                amountCents: (int) $invoice->amount_cents,
                subaccountCode: (string) $subaccountCode,
                transactionChargeCents: 0,
                bearer: PaystackFeeBearer::Subaccount->value,
                callbackUrl: route('paystack.callback'),
                metadata: [
                    'purpose' => 'club_membership',
                    'invoice_id' => $invoice->id,
                    'club_member_id' => $member->id,
                    'organisation_id' => $organisation->id,
                ],
            );
        } catch (\Throwable $e) {
            report($e);
            Log::warning('Membership renewal (signed link) Paystack init failed', [
                'invoice_id' => $invoice->id,
                'club_member_id' => $member->id,
            ]);

            return redirect()->back()
                ->with('status', 'Could not start the payment. Try again in a moment, or follow the EFT instructions.');
        }

        $invoice->forceFill(['paystack_reference' => $init['reference']])->save();

        return redirect()->away($init['authorization_url']);
    }

    public function resign(Request $request, ClubMember $member): View
    {
        if ($member->status !== ClubMemberStatus::Resigned) {
            $member->loadMissing('invoices');

            $member->transitionTo(
                ClubMemberStatus::Resigned,
                reason: 'Declined renewal from the reminder email',
            );

            MembershipInvoice::query()
                ->where('club_member_id', $member->id)
                ->where('status', MembershipInvoiceStatus::Issued)
                ->update([
                    'status' => MembershipInvoiceStatus::Void->value,
                    'updated_at' => now(),
                ]);
        }

        return view('public.membership-renewal-done', [
            'member' => $member,
        ]);
    }

    /**
     * Latest Issued invoice for this member, highest period_start
     * first so the current cycle takes priority.
     */
    private function openInvoiceFor(ClubMember $member): ?MembershipInvoice
    {
        return MembershipInvoice::query()
            ->where('club_member_id', $member->id)
            ->where('status', MembershipInvoiceStatus::Issued)
            ->orderByDesc('period_start')
            ->first();
    }

    /**
     * Build a signed URL for the paired POST action that keeps the
     * same expiry as the inbound show link so Renew and Resign stay
     * valid for exactly as long as the landing page does.
     */
    private function signedActionUrl(string $routeName, ClubMember $member, Request $request): string
    {
        $expires = (int) $request->query('expires');

        if ($expires <= 0) {
            $expires = now()->addDays(60)->getTimestamp();
        }

        return URL::temporarySignedRoute(
            $routeName,
            $expires,
            ['member' => $member->id],
        );
    }
}
