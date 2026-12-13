<?php

use App\Enums\Plan;
use App\Models\Event;
use App\Models\User;
use App\Models\Venue;

/*
 * /me polish: cards must render as real cards (not bare text) and the
 * next couple of saved matches should preview inline on the My
 * calendar card so the page is useful at a glance. These tests catch
 * CSS/class drift and controller wiring regressions — they do not
 * verify computed styles, that is a browser job.
 */

beforeEach(function (): void {
    $this->withoutVite();
    config()->set('coming-soon.enabled', false);
});

it('renders me cards with the me-card class so the stylesheet can target them', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/me');

    $response->assertOk();
    // Each shooter card uses the class the stylesheet actually styles.
    $response->assertSee('class="me-card is-link"', escape: false);
    // The hero plan pill uses the new me-plan class, not a stock .tag.
    $response->assertSee('class="me-plan', escape: false);
});

it('previews the next saved matches inline on the My calendar card and counts upcoming only', function () {
    $user = User::factory()->create();
    $venue = Venue::factory()->create(['name' => 'Welbekend Range', 'town' => 'Centurion']);

    $upcoming = Event::factory()->create([
        'title' => 'Spring Precision Rifle',
        'venue_id' => $venue->id,
        'starts_at' => now()->addDays(5),
    ]);

    // Past match must not appear in the preview — only upcoming are useful.
    $past = Event::factory()->create([
        'title' => 'Autumn Service Rifle',
        'venue_id' => $venue->id,
        'starts_at' => now()->subDays(5),
    ]);

    $user->savedEvents()->attach([$upcoming->id, $past->id]);

    $response = $this->actingAs($user)->get('/me');

    $response->assertOk();
    $response->assertSee('Spring Precision Rifle');
    $response->assertSee('Welbekend Range');
    $response->assertDontSee('Autumn Service Rifle');
    // The My calendar card reports upcoming count, not total — a
    // shooter whose only saves are past matches sees "0 upcoming".
    $response->assertSee('1 upcoming');
});

it('shows the Go Pro upsell with both prices for Free shooters while Pro sales are open', function () {
    config()->set('plans.pro_enabled', true);
    config()->set('services.paystack.plan_codes.annual', 'PLN_annual');
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/me');

    $response->assertOk();
    $response->assertSee('class="me-upsell"', escape: false);
    $response->assertSee('Go Pro');
    $response->assertSee('Pro lifts the Free plan limits.');
    $response->assertSee('Upgrade to Pro');
    $response->assertSee('R45 / month');
    $response->assertSee('R450 / year');
    $response->assertDontSee('Join the waitlist');
    $response->assertDontSee('Pro is coming');
});

it('leaves the annual price off the upsell until its Paystack plan exists', function () {
    config()->set('plans.pro_enabled', true);
    config()->set('services.paystack.plan_codes.annual', null);

    $this->actingAs(User::factory()->create())
        ->get('/me')
        ->assertOk()
        ->assertSee('R45 / month')
        ->assertDontSee('R450 / year');
});

it('swaps the Pro affordance to waitlist copy while Pro sales are closed', function () {
    config()->set('plans.pro_enabled', false);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/me');

    $response->assertOk();
    // The upsell stays visible — hiding Pro entirely while sales are
    // closed would strand the shooter without a path to the waitlist.
    $response->assertSee('class="me-upsell"', escape: false);
    $response->assertSee('Pro is coming');
    $response->assertSee('Join the waitlist');
    $response->assertDontSee('Upgrade to Pro');
});

it('hides every Pro affordance from a Pro shooter regardless of sales state', function () {
    $pro = User::factory()->create([
        'plan' => Plan::Pro,
        'plan_expires_at' => now()->addYear(),
    ]);

    $response = $this->actingAs($pro)->get('/me');

    $response->assertOk();
    $response->assertDontSee('class="me-upsell"', escape: false);
    $response->assertDontSee('Pro is coming');
    $response->assertDontSee('Pro removes the limits');
});
