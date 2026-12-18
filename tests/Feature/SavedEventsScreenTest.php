<?php

use App\Livewire\SaveToCalendar;
use App\Models\Event;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
    config()->set('coming-soon.enabled', false);
});

it('sends a guest to login with a redirect back to the event they were viewing', function (): void {
    $event = Event::factory()->confirmed()->create([
        'starts_at' => now()->addDays(10),
    ]);

    Livewire::test(SaveToCalendar::class, ['event' => $event])
        ->call('toggle')
        ->assertRedirect(route('login', ['redirect' => route('events.show', $event->slug)]));
});

it('redirects a guest from /saved to login', function (): void {
    $this->get(route('saved'))
        ->assertRedirect(route('login'));
});

it('sends a signed-in shooter from /saved to the one saved list at /me/calendar', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('saved'))
        ->assertRedirect(route('my-calendar'));
});
