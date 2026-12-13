<?php

use App\Enums\Plan;
use App\Livewire\SaveToCalendar;
use App\Livewire\Settings\Account;
use App\Models\Event;
use App\Models\User;
use Livewire\Livewire;

/*
 * Signed-in users must be able to see what Pro adds: a Free vs Pro
 * table (with their usage) on /me, the settings plan card, the app's
 * /api/v1/me payload, and a Pro badge wherever a Free limit bites.
 */

beforeEach(function (): void {
    $this->withoutVite();
    config()->set('coming-soon.enabled', false);
    config()->set('plans.pro_enabled', true);
});

it('shows a Free user what Pro adds next to their usage on /me', function () {
    $user = User::factory()->create();
    $user->savedEvents()->attach(Event::factory()->count(2)->create()->pluck('id'));

    $this->actingAs($user)
        ->get('/me')
        ->assertOk()
        ->assertSee('data-test="pro-features-compare"', escape: false)
        ->assertSeeInOrder(['Saved matches', '2 of 3 used', 'Unlimited'])
        ->assertSeeInOrder(['Log export (PDF and CSV)', 'Not included', 'Included'])
        ->assertSee('Dedicated-status tracker')
        ->assertDontSee('Limit reached');
});

it('shows the personal calendar and its integrations as included on every plan', function () {
    $this->actingAs(User::factory()->create())
        ->get('/me')
        ->assertSeeInOrder([
            'On every plan',
            'Your own calendar of saved matches', 'Included', 'Included',
            'Sync to Google, Apple or Outlook calendar', 'Included', 'Included',
            'Embed your calendar on your own site',
            'Public shooter page (optional)',
        ]);
});

it('keeps every-plan features out of the Pro checklist', function () {
    $this->actingAs(User::factory()->pro()->create())
        ->get('/me')
        ->assertSee('Your Pro features')
        ->assertDontSee('Sync to Google, Apple or Outlook calendar');
});

it('flags a Free limit that has been reached', function () {
    $user = User::factory()->create();
    $user->savedEvents()->attach(Event::factory()->count(3)->create()->pluck('id'));

    $this->actingAs($user)
        ->get('/me')
        ->assertSeeInOrder(['Saved matches', '3 of 3 used', 'Limit reached']);
});

it('lists the features a Pro user has instead of the upsell', function () {
    $this->actingAs(User::factory()->pro()->create())
        ->get('/me')
        ->assertOk()
        ->assertSee('Your Pro features')
        ->assertSee('Unlimited saved matches')
        ->assertSee('Full calendar and log history')
        ->assertDontSee('data-test="pro-features-compare"', escape: false);
});

it('tells a trial user what their trial includes', function () {
    $user = User::factory()->create([
        'plan' => Plan::Pro,
        'plan_expires_at' => now()->addDays(10),
        'pro_trial_started_at' => now()->subDays(20),
    ]);

    $this->actingAs($user)
        ->get('/me')
        ->assertSee('Your Pro trial includes')
        ->assertSee('Unlimited shooting log entries');
});

it('shows the comparison in the settings plan card for Free and the owned list for Pro', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Account::class)
        ->assertSee('What Pro adds')
        ->assertSee('0 of 3 used');

    Livewire::actingAs(User::factory()->pro()->create())
        ->test(Account::class)
        ->assertSee('Your Pro features')
        ->assertSee('Unlimited follows')
        ->assertDontSee('What Pro adds');
});

it('sends the same Free vs Pro rows to the app', function () {
    $user = User::factory()->create();
    $user->savedEvents()->attach(Event::factory()->create()->id);

    $response = $this->withHeader('Authorization', 'Bearer '.$user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/me')
        ->assertOk();

    expect(collect($response->json('data.pro_features'))->keyBy('key')->all())
        ->toHaveKeys(['saved_events', 'attended_events_slots', 'follows', 'saved_searches', 'history_months', 'export', 'dedicated_tracker', 'own_calendar', 'calendar_sync', 'calendar_embed', 'shooter_page'])
        ->and($response->json('data.pro_features.0'))->toMatchArray([
            'key' => 'saved_events',
            'label' => 'Saved matches',
            'free' => '3',
            'pro' => 'Unlimited',
            'used' => 1,
            'limit' => 3,
            'at_limit' => false,
            'every_plan' => false,
        ]);
});

it('badges the Save button once the Free saved-match limit is reached', function () {
    $user = User::factory()->create();
    $user->savedEvents()->attach(Event::factory()->count(3)->create()->pluck('id'));

    Livewire::actingAs($user)
        ->test(SaveToCalendar::class, ['event' => Event::factory()->create()])
        ->assertSee('class="pro-badge"', escape: false)
        ->assertSee('Free saved-match limit reached. Pro removes it.');
});

it('does not badge the Save button below the limit or for Pro', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(SaveToCalendar::class, ['event' => Event::factory()->create()])
        ->assertDontSee('class="pro-badge"', escape: false);

    $pro = User::factory()->pro()->create();
    $pro->savedEvents()->attach(Event::factory()->count(3)->create()->pluck('id'));

    Livewire::actingAs($pro)
        ->test(SaveToCalendar::class, ['event' => Event::factory()->create()])
        ->assertDontSee('class="pro-badge"', escape: false);
});

it('badges the export button on the log for Free users only', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('my-log'))
        ->assertOk()
        ->assertSeeInOrder(['Export for renewals', 'class="pro-badge"'], escape: false);

    $this->actingAs(User::factory()->pro()->create())
        ->get(route('my-log'))
        ->assertOk()
        ->assertDontSee('class="pro-badge"', escape: false);
});
