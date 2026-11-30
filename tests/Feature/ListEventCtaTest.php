<?php

use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
    config()->set('coming-soon.enabled', false);
});

/**
 * Pull the two "List an event" CTAs out of a public page so each
 * test asserts against the real rendered markup instead of guessing
 * which branch the layout picked. The desktop CTA is the `.btn.lime`
 * in the header; the mobile menu wraps its copy of the link in the
 * drawer nav.
 */
function listEventCtaHrefs(string $html): array
{
    $desktop = null;
    if (preg_match('/<a[^>]*class="[^"]*\bbtn\s+lime\b[^"]*"[^>]*href="([^"]+)"[^>]*>List an event<\/a>/i', $html, $m)) {
        $desktop = html_entity_decode($m[1]);
    }

    $mobile = null;
    if (preg_match('/<nav[^>]*class="[^"]*mobile-menu[^"]*"[\s\S]*?<\/nav>/i', $html, $nav)
        && preg_match('/<a[^>]*href="([^"]+)"[^>]*>\s*List an event\s*<\/a>/i', $nav[0], $m)) {
        $mobile = html_entity_decode($m[1]);
    }

    return [$desktop, $mobile];
}

it('sends a guest to the explainer page from both menus', function () {
    [$desktop, $mobile] = listEventCtaHrefs(
        $this->get(route('home'))->assertOk()->getContent()
    );

    expect($desktop)->toBe(route('events.list'))
        ->and($mobile)->toBe(route('events.list'));
});

it('renders the explainer with director signup and sign in for an organiser', function () {
    $submitUrl = route('events.submit');
    $registerUrl = route('register', ['director' => 1, 'redirect' => $submitUrl]);
    $loginUrl = route('login', ['redirect' => $submitUrl]);

    $this->get(route('events.list'))
        ->assertOk()
        ->assertSee('List an event')
        ->assertSee($registerUrl)
        ->assertSee($loginUrl);
});

it('keeps the submission form behind auth so direct hits still redirect to login', function () {
    $this->get(route('events.submit'))
        ->assertRedirect(route('login'));
});

it('sends an eligible organiser to the desk from both menus', function () {
    $director = User::factory()->create(['is_match_director' => true]);

    [$desktop, $mobile] = listEventCtaHrefs(
        $this->actingAs($director)->get(route('home'))->assertOk()->getContent()
    );

    expect($desktop)->toBe(url('/desk/events/create'))
        ->and($mobile)->toBe(url('/desk/events/create'));
});

it('sends a signed-in shooter without organiser access to the submission form', function () {
    $user = User::factory()->create([
        'is_staff' => false,
        'is_match_director' => false,
    ]);

    [$desktop, $mobile] = listEventCtaHrefs(
        $this->actingAs($user)->get(route('home'))->assertOk()->getContent()
    );

    expect($desktop)->toBe(route('events.submit'))
        ->and($mobile)->toBe(route('events.submit'));

    $this->actingAs($user)
        ->get(route('events.submit'))
        ->assertOk()
        ->assertSee('List an event');
});
