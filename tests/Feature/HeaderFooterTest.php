<?php

use App\Models\User;

it('puts discovery under Find and names the directory Suppliers', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)
        ->toContain('>Find<')
        ->toContain('>Suppliers<')
        ->toContain('href="'.route('calendar').'"')
        ->toContain('>Events<')
        ->toContain('href="'.route('disciplines.index').'"')
        ->toContain('>Sports<')
        ->not->toContain('>Industry<')
        ->not->toContain('>Participate<')
        ->not->toContain('>Activity<')
        ->not->toContain('Open the app')
        ->not->toContain('mailto:');
});

it('offers list actions and sign in to a guest', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('List your business')
        ->assertSee('List an event')
        ->assertSee(route('register', ['supplier' => 1]), false)
        ->assertSee('Sign in')
        ->assertDontSee('My home')
        ->assertSee('For organisers')
        ->assertSee('On Target Africa')
        ->assertSee('Not a firearms dealer', false)
        ->assertSee('All rights reserved.', false);

    $this->get(route('search'))
        ->assertOk()
        ->assertSee('Search clubs, ranges, events, sports...', false);
});

it('keeps desk and admin inside the account menu', function () {
    // Shared AccountNav drives the signed-in menu, so the avatar
    // dropdown shows the five tabs (home, matches, saved, log,
    // settings) plus manage and admin for staff.
    $this->actingAs(User::factory()->staff()->create(['name' => 'Paul Charsley']))
        ->get(route('home'))
        ->assertOk()
        ->assertSee('aria-haspopup="menu"', false)
        ->assertSee('aria-controls="account-menu-panel"', false)
        ->assertSee('>PC<', false)
        ->assertSee('My home')
        ->assertSee('>Saved<', false)
        ->assertSee('>Settings<', false)
        ->assertSee('>Manage<', false)
        ->assertSee('>Admin<', false)
        ->assertSee('Log out');

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('>Admin<', false)
        ->assertDontSee('>Manage<', false);
});
