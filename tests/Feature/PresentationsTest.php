<?php

use App\Support\PresentationPricing;

/*
|--------------------------------------------------------------------------
| Sales decks — clubs + organisers
|--------------------------------------------------------------------------
|
| The two decks are the public sales material for ShootingSports. The
| tests below pin:
|
|   1. Copy that cannot drift silently (headline, closing CTA, the
|      "Your money stays yours" message that anchors the commercial
|      promise).
|   2. Every screenshot still being referenced (so a missing PNG trips
|      CI instead of a presenter).
|   3. The commercial pricing matching the single source of truth in
|      PresentationPricing — because the decks now read from it and
|      so does the calculator JS.
|   4. The decks remaining open to a guest, even while the coming-soon
|      gate is on.
|   5. No fabricated email addresses anywhere on the public pages.
|
| The old inline terms slides were replaced with discreet links to the
| real /terms and /payout-terms pages, per the brief. Those pages still
| serve the full legal copy and are covered by a separate assertion.
*/

it('shows the club deck to a guest', function () {
    $this->get(route('presentations.clubs'))
        ->assertOk()
        ->assertSee('Your club.', false)
        ->assertSee('Your members.', false)
        ->assertSee('Your money.', false)
        ->assertSee('Spend more time running your club.', false)
        ->assertSee('Put your club on the national map.', false)
        ->assertSee('Know who your members are.', false)
        ->assertSee('Let your members take care of their renewals.', false)
        ->assertSee('Focus on running the event.', false)
        ->assertSee('/presentations/calendar.png', false)
        ->assertSee('/presentations/club.png', false)
        ->assertSee('/presentations/match.png', false)
        ->assertSee('/presentations/desk-members.png', false)
        ->assertSee('/presentations/desk-reports.png', false)
        ->assertSee('Give your committee visibility.', false)
        ->assertSee('Your money stays yours.', false)
        ->assertSee('R'.PresentationPricing::clubMonthlyRand(), false)
        ->assertSee('2.9% + R1', false)
        ->assertSee('0% to ShootingSports.', false)
        ->assertSee('Keep more of your club\'s revenue.', false)
        ->assertSee('data-calc="club"', false)
        ->assertSee(route('presentations.organisers'), false);
});

it('shows the one-match deck to a guest', function () {
    $this->get(route('presentations.organisers'))
        ->assertOk()
        ->assertSee('Your event.', false)
        ->assertSee('One platform.', false)
        ->assertSee('Reach the right shooters.', false)
        ->assertSee('Getting your event noticed costs nothing.', false)
        ->assertSee('Unlock more when you need it.', false)
        ->assertSee('Turn interest into entries.', false)
        ->assertSee('/presentations/match.png', false)
        ->assertSee('R'.PresentationPricing::eventUnlockRand(), false)
        ->assertSee('DeadCenter')
        ->assertSee('2.9% + R1', false)
        ->assertSee('0% to ShootingSports.', false)
        ->assertSee('See what it costs your event.', false)
        ->assertSee('data-calc="event"', false)
        ->assertSee('From a single event to an entire club.', false)
        ->assertSee(route('presentations.clubs'), false);
});

it('reads its pricing numbers from the single source of truth', function () {
    foreach (['presentations.clubs', 'presentations.organisers'] as $route) {
        $body = $this->get(route($route))->assertOk()->getContent();

        expect($body)
            ->toContain('"clubMonthlyRand":'.PresentationPricing::clubMonthlyRand())
            ->and($body)
            ->toContain('"eventUnlockRand":'.PresentationPricing::eventUnlockRand())
            ->and($body)
            ->toContain('"paystackPercent":'.PresentationPricing::paystackFeePercent())
            ->and($body)
            ->toContain('"platformCommissionPercent":'.PresentationPricing::platformCommissionPercent());
    }
});

it('links to the legal pages instead of inlining the terms', function () {
    foreach (['presentations.clubs', 'presentations.organisers'] as $route) {
        $this->get(route($route))
            ->assertOk()
            ->assertSee(route('terms'), false)
            ->assertSee(route('payout-terms'), false);
    }
});

it('serves the same terms text on the public pages', function () {
    $this->get(route('terms'))
        ->assertOk()
        ->assertSee('independent discovery register');

    $this->get(route('payout-terms'))
        ->assertOk()
        ->assertSee('0% platform cut')
        ->assertSee((string) config('paystack.terms_version'));
});

it('never promises an email address we do not run', function () {
    foreach (['presentations.clubs', 'presentations.organisers', 'terms', 'payout-terms', 'privacy'] as $name) {
        $response = $this->get(route($name))->assertOk();

        expect($response->getContent())
            ->not->toContain('hello@shootingsports.co.za')
            ->and($response->getContent())
            ->toContain(route('contact'));
    }
});

it('does not claim Paystack KYCs the clubs', function () {
    $body = $this->get(route('payout-terms'))->assertOk()->getContent();

    expect($body)
        ->toContain('Business-identity verification sits with us, not with Paystack')
        ->and($body)->not->toContain('KYC checks pass')
        ->and($body)->not->toContain('valid KYC document');
});

it('keeps both decks open when the coming-soon gate is on', function () {
    config()->set('coming-soon.enabled', true);

    $this->get(route('presentations.clubs'))->assertOk();
    $this->get(route('presentations.organisers'))->assertOk();
    $this->get(route('presentations.nrl22'))->assertOk();
    $this->get(route('presentations.nrl22-owner'))->assertOk();
});

it('shows the NRL22 match-director deck to a guest', function () {
    $body = $this->get(route('presentations.nrl22'))
        ->assertOk()
        ->assertSee('For NRL22 Match Directors', false)
        ->assertSee('Your match.', false)
        ->assertSee('Your money.', false)
        ->assertSee('Our admin.', false)
        ->assertSee('R'.PresentationPricing::nrl22TransactionRand(), false)
        ->assertSee('R'.PresentationPricing::nrl22MemberFeeRand(), false)
        ->assertSee('R'.PresentationPricing::nrl22NonMemberFeeRand(), false)
        ->assertSee('Active NRL22 membership', false)
        ->assertSee('2.9% + R1', false)
        ->assertSee('The full NRL22 match calendar.', false)
        ->assertSee('Register first. Pay online, or pay cash.', false)
        ->assertSee('You mark the payment on the list.', false)
        ->assertSee('Download a CSV', false)
        ->assertSee('No payout request', false)
        ->assertSee('Each Match Director gets their own payout.', false)
        ->assertSee('NRL22 memberships live on shootingsports.co.za.', false)
        ->assertSee('NRL22 owns the register. We run the desk. You run the match.', false)
        ->assertSee('Your bank confirmation letter', false)
        ->assertSee('deleted', false)
        ->assertSee('data-calc="nrl22"', false)
        ->assertSee(route('contact'), false)
        ->assertSee(route('home'), false)
        ->getContent();

    // The 0% commission line belongs to the other two decks. Repeating
    // it here would contradict the R10 fee next to it.
    expect($body)
        ->not->toContain('0% to ShootingSports.')
        ->and($body)->not->toContain('R'.PresentationPricing::eventUnlockRand().' per event');
});

it('reads its NRL22 pricing from the single source of truth', function () {
    $body = $this->get(route('presentations.nrl22'))->assertOk()->getContent();

    expect($body)
        ->toContain('"nrl22TransactionRand":'.PresentationPricing::nrl22TransactionRand())
        ->and($body)
        ->toContain('"nrl22MemberFeeRand":'.PresentationPricing::nrl22MemberFeeRand())
        ->and($body)
        ->toContain('"nrl22NonMemberFeeRand":'.PresentationPricing::nrl22NonMemberFeeRand());
});

it('shows the NRL22 owner deck to a guest', function () {
    $illustrative = PresentationPricing::nrl22IllustrativeMembershipRand();
    $settle = PresentationPricing::nrl22MembershipSettlement($illustrative);

    $body = $this->get(route('presentations.nrl22-owner'))
        ->assertOk()
        ->assertSee('For the NRL22 owner', false)
        ->assertSee('Your members.', false)
        ->assertSee('Your money.', false)
        ->assertSee('Our admin.', false)
        ->assertSee('Two prices. Both come off the top.', false)
        ->assertSee('Shooters join NRL22 on shootingsports.co.za.', false)
        ->assertSee('Illustrated on an R'.$illustrative.' membership.', false)
        ->assertSee(PresentationPricing::formatRand($settle['platform']), false)
        ->assertSee(PresentationPricing::formatRand($settle['nrl22']), false)
        ->assertSee('Each Match Director keeps their own payout.', false)
        ->assertSee('One live membership roll.', false)
        ->assertSee('Activate NRL22\'s payout account.', false)
        ->assertSee('A bank confirmation letter for NRL22\'s account', false)
        ->assertSee('deleted', false)
        ->assertSee('NRL22 owns it. We run it.', false)
        ->assertSee('data-calc="nrl22-owner"', false)
        ->assertSee(route('contact'), false)
        ->assertSee(route('presentations.nrl22'), false)
        ->getContent();

    // The owner deck must talk to the owner, not the Match Director,
    // so the MD deck's hero line cannot leak across by accident.
    expect($body)->not->toContain('Run the match, not the admin.');
});

it('reads its NRL22 owner pricing from the single source of truth', function () {
    $body = $this->get(route('presentations.nrl22-owner'))->assertOk()->getContent();

    expect($body)
        ->toContain('"nrl22MembershipFeePercent":'.PresentationPricing::nrl22MembershipFeePercent())
        ->and($body)
        ->toContain('"nrl22IllustrativeMembershipRand":'.PresentationPricing::nrl22IllustrativeMembershipRand());
});

it('has every CTA pointing at a real public route', function () {
    // Shared CTAs on both decks: Return to home, request a demo.
    foreach (['presentations.clubs', 'presentations.organisers'] as $route) {
        $this->get(route($route))
            ->assertOk()
            ->assertSee(route('contact'), false)
            ->assertSee(route('home'), false);
    }

    // The club deck's primary closing CTA is /claim.
    $this->get(route('presentations.clubs'))
        ->assertOk()
        ->assertSee(route('claim'), false);

    // The organiser deck's primary closing CTA is /events/submit.
    // /claim is not shown because /events/submit prompts sign-in and
    // the host-club step happens inside that flow anyway.
    $this->get(route('presentations.organisers'))
        ->assertOk()
        ->assertSee(route('events.submit'), false);
});

it('keeps the organiser comparison inside a labelled scroll region', function () {
    $this->get(route('presentations.organisers'))
        ->assertOk()
        ->assertSee('class="compare-scroll"', false)
        ->assertSee('aria-label="Plan comparison"', false)
        ->assertSee('compare-corner">Feature', false)
        ->assertSee('scope="row">Paystack processing fee', false);
});

it('does not fabricate a shooter plan price when Pro is still off', function () {
    // Pro is disabled by default (config/plans.php, 'pro_enabled').
    // None of the three decks should quote the shooter R45/month price
    // — those are not clubs-and-organisers conversations.
    foreach (['presentations.clubs', 'presentations.organisers', 'presentations.nrl22', 'presentations.nrl22-owner'] as $route) {
        $this->get(route($route))
            ->assertOk()
            ->assertDontSee('R45 / month');
    }
});
