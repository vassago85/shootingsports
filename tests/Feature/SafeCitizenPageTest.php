<?php

it('renders the Safe Citizen page with the organisation details and outbound links', function () {
    $this->get(route('safe-citizen'))
        ->assertOk()
        ->assertSee('They fight for the people who shoot.')
        ->assertSee('Safe Citizen Campaign')
        ->assertSee('Non Profit Company')
        ->assertSee('2020/806087/08')
        ->assertSee('members@safecitizen.co.za', false)
        ->assertSee('mailto:members@safecitizen.co.za', false)
        ->assertSee('https://www.safecitizen.co.za/', false)
        ->assertSee('https://www.facebook.com/safecitizensa', false)
        ->assertSee('https://x.com/safecitizensa', false)
        ->assertSee('https://www.instagram.com/safecitizen_rsa/', false)
        ->assertSee('https://www.youtube.com/@SafeCitizenAlliance', false)
        ->assertSee('rel="noopener noreferrer"', false);
});

it('links the Safe Citizen page from the public footer, sitemap and llms.txt', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(route('safe-citizen'), false);

    $this->get('/more')
        ->assertOk()
        ->assertSee(route('safe-citizen'), false);

    $this->get('/sitemaps/pages.xml')
        ->assertOk()
        ->assertSee(route('safe-citizen'), false);

    $this->get('/llms.txt')
        ->assertOk()
        ->assertSee(route('safe-citizen'), false);
});

it('stays on the public side of the coming-soon gate', function () {
    config()->set('coming-soon.enabled', true);
    config()->set('coming-soon.expose_public', false);

    $this->get(route('safe-citizen'))->assertRedirect(route('coming-soon'));

    config()->set('coming-soon.expose_public', true);

    $this->get(route('safe-citizen'))->assertOk();
});
