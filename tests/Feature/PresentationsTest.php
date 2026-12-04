<?php

it('shows the club deck to a guest', function () {
    $this->get(route('presentations.clubs'))
        ->assertOk()
        ->assertSee('Your club on the national calendar')
        ->assertSee('/presentations/calendar.png', false)
        ->assertSee('/presentations/club.png', false)
        ->assertSee('/presentations/match.png', false)
        ->assertSee('/presentations/desk-members.png', false)
        ->assertSee('/presentations/desk-invoices.png', false)
        ->assertSee('/presentations/desk-reports.png', false)
        ->assertSee('This is the desk, not a mock-up.')
        ->assertSee('R500')
        ->assertSee('2.9% + R1')
        ->assertSee('0% platform cut')
        ->assertSee('You write it')
        ->assertSee('19. Consumer note')
        ->assertSee(route('presentations.organisers'), false);
});

it('shows the one-match deck to a guest', function () {
    $this->get(route('presentations.organisers'))
        ->assertOk()
        ->assertSee('One match on the national calendar')
        ->assertSee('/presentations/match.png', false)
        ->assertSee('R1 000')
        ->assertSee('DeadCenter')
        ->assertSee('2.9% + R1')
        ->assertSee('You write it')
        ->assertSee('19. Consumer note')
        ->assertSee(route('presentations.clubs'), false);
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
});
