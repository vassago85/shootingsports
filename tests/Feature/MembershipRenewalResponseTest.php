<?php

use App\Enums\ClubMemberStatus;
use App\Enums\MembershipInvoiceStatus;
use App\Mail\ClubMembershipRenewalReminder;
use App\Models\ClubMember;
use App\Models\MembershipInvoice;
use App\Models\Organisation;
use App\Models\OrganisationPayoutAccount;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

function signedRenewalShow(ClubMember $member): string
{
    return URL::temporarySignedRoute(
        'membership.renewal.show',
        now()->addDays(60),
        ['member' => $member->id],
    );
}

function paystackHttpFakes(): void
{
    config([
        'services.paystack.secret_key' => 'sk_test_dummy',
        'services.paystack.base_url' => 'https://api.paystack.co',
        'services.paystack.currency' => 'ZAR',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/renewal-test',
                'access_code' => 'ac_test',
                'reference' => 'ss_renewal_test_ref',
            ],
        ]),
    ]);
}

it('refuses the landing page without a valid signature', function () {
    $member = ClubMember::factory()->active()->create();

    $this->get(route('membership.renewal.show', $member))
        ->assertForbidden();
});

it('shows the landing page under a valid signature with both choices', function () {
    $organisation = Organisation::factory()->clubPlan()->create([
        'membership_enabled' => true,
        'membership_online_payments' => true,
    ]);
    OrganisationPayoutAccount::factory()
        ->for($organisation, 'organisation')
        ->active()
        ->create();

    $member = ClubMember::factory()->for($organisation, 'organisation')->active()->create();
    MembershipInvoice::factory()->create([
        'organisation_id' => $organisation->id,
        'club_member_id' => $member->id,
        'status' => MembershipInvoiceStatus::Issued,
        'amount_cents' => 50000,
    ]);

    $this->get(signedRenewalShow($member))
        ->assertOk()
        ->assertSee($organisation->name)
        ->assertSee('Pay now with Paystack')
        ->assertSee('Not renewing — resign me');
});

it('tells the member to pay by EFT when the club has no active payout account', function () {
    $organisation = Organisation::factory()->clubPlan()->create([
        'membership_online_payments' => true,
    ]);

    $member = ClubMember::factory()->for($organisation, 'organisation')->active()->create();
    MembershipInvoice::factory()->create([
        'organisation_id' => $organisation->id,
        'club_member_id' => $member->id,
        'status' => MembershipInvoiceStatus::Issued,
    ]);

    $this->get(signedRenewalShow($member))
        ->assertOk()
        ->assertSee('Your club takes payment by EFT')
        ->assertDontSee('Pay now with Paystack');
});

it('tells the member there is no open invoice when the club has not issued one', function () {
    $member = ClubMember::factory()->active()->create();

    $this->get(signedRenewalShow($member))
        ->assertOk()
        ->assertSee('has not issued the next renewal invoice yet');
});

it('redirects a renew POST to the Paystack split transaction', function () {
    paystackHttpFakes();

    $organisation = Organisation::factory()->clubPlan()->create([
        'membership_online_payments' => true,
    ]);
    OrganisationPayoutAccount::factory()
        ->for($organisation, 'organisation')
        ->active()
        ->create(['paystack_subaccount_code' => 'ACCT_testclubsub']);

    $member = ClubMember::factory()->for($organisation, 'organisation')->active()->create([
        'email' => 'alpha@example.test',
    ]);
    $invoice = MembershipInvoice::factory()->create([
        'organisation_id' => $organisation->id,
        'club_member_id' => $member->id,
        'status' => MembershipInvoiceStatus::Issued,
        'amount_cents' => 50000,
    ]);

    $renewUrl = URL::temporarySignedRoute(
        'membership.renewal.renew',
        now()->addDays(60),
        ['member' => $member->id],
    );

    $this->post($renewUrl)
        ->assertRedirect('https://checkout.paystack.com/renewal-test');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/transaction/initialize'
        && $request['subaccount'] === 'ACCT_testclubsub'
        && $request['amount'] === 50000
        && $request['transaction_charge'] === 0
        && $request['bearer'] === 'subaccount'
        && $request['metadata']['purpose'] === 'club_membership'
        && $request['metadata']['invoice_id'] === $invoice->id);

    expect($invoice->fresh()->paystack_reference)->toBe('ss_renewal_test_ref');
});

it('does not reach Paystack when the club has no payout account yet', function () {
    Http::preventStrayRequests();

    $organisation = Organisation::factory()->clubPlan()->create([
        'membership_online_payments' => true,
    ]);

    $member = ClubMember::factory()->for($organisation, 'organisation')->active()->create();
    MembershipInvoice::factory()->create([
        'organisation_id' => $organisation->id,
        'club_member_id' => $member->id,
        'status' => MembershipInvoiceStatus::Issued,
    ]);

    $renewUrl = URL::temporarySignedRoute(
        'membership.renewal.renew',
        now()->addDays(60),
        ['member' => $member->id],
    );

    $this->post($renewUrl)->assertRedirect();

    Http::assertNothingSent();
});

it('resigns the member, voids open invoices, and audits the status change', function () {
    $organisation = Organisation::factory()->clubPlan()->create();
    $member = ClubMember::factory()->for($organisation, 'organisation')->active()->create();
    $openInvoice = MembershipInvoice::factory()->create([
        'organisation_id' => $organisation->id,
        'club_member_id' => $member->id,
        'status' => MembershipInvoiceStatus::Issued,
        'period_start' => now()->addYear()->startOfYear()->toDateString(),
        'period_end' => now()->addYear()->endOfYear()->toDateString(),
    ]);
    $paidInvoice = MembershipInvoice::factory()->create([
        'organisation_id' => $organisation->id,
        'club_member_id' => $member->id,
        'status' => MembershipInvoiceStatus::Paid,
        'period_start' => now()->startOfYear()->toDateString(),
        'period_end' => now()->endOfYear()->toDateString(),
    ]);

    $resignUrl = URL::temporarySignedRoute(
        'membership.renewal.resign',
        now()->addDays(60),
        ['member' => $member->id],
    );

    $this->post($resignUrl)
        ->assertOk()
        ->assertSee("you're resigned", false);

    $member->refresh();
    expect($member->status)->toBe(ClubMemberStatus::Resigned)
        ->and($openInvoice->fresh()->status)->toBe(MembershipInvoiceStatus::Void)
        ->and($paidInvoice->fresh()->status)->toBe(MembershipInvoiceStatus::Paid);

    $change = $member->statusChanges()->latest('id')->first();
    expect($change?->to_status)->toBe(ClubMemberStatus::Resigned)
        ->and($change?->reason)->toBe('Declined renewal from the reminder email');
});

it('does not void the invoice again on a repeat resign click', function () {
    $organisation = Organisation::factory()->clubPlan()->create();
    $member = ClubMember::factory()->for($organisation, 'organisation')->create([
        'status' => ClubMemberStatus::Resigned,
    ]);
    $alreadyVoid = MembershipInvoice::factory()->create([
        'organisation_id' => $organisation->id,
        'club_member_id' => $member->id,
        'status' => MembershipInvoiceStatus::Void,
    ]);

    $resignUrl = URL::temporarySignedRoute(
        'membership.renewal.resign',
        now()->addDays(60),
        ['member' => $member->id],
    );

    $this->post($resignUrl)->assertOk();

    expect($member->statusChanges()->count())->toBe(0)
        ->and($alreadyVoid->fresh()->status)->toBe(MembershipInvoiceStatus::Void);
});

it('includes the signed renewal link in the reminder email', function () {
    Mail::fake();

    $organisation = Organisation::factory()->clubPlan()->create([
        'membership_enabled' => true,
    ]);
    $member = ClubMember::factory()
        ->for($organisation, 'organisation')
        ->active()
        ->create([
            'email' => 'member@example.test',
            'expires_at' => now()->addDays(6)->toDateString(),
        ]);

    $this->artisan('club-members:send-renewal-reminders')->assertSuccessful();

    Mail::assertQueued(ClubMembershipRenewalReminder::class, function (ClubMembershipRenewalReminder $mail) use ($member): bool {
        $rendered = $mail->render();

        return str_contains($rendered, route('membership.renewal.show', $member, absolute: false))
            && str_contains($rendered, 'signature=')
            && str_contains($rendered, 'Renew or resign');
    });
});
