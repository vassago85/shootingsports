<?php

use App\Livewire\SavedEvents;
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

it('lists a signed-in members upcoming saves in date order', function (): void {
    $user = User::factory()->create();

    $early = Event::factory()->confirmed()->create([
        'title' => 'Earliest Match',
        'starts_at' => now()->addDays(3),
    ]);
    $later = Event::factory()->confirmed()->create([
        'title' => 'Later Match',
        'starts_at' => now()->addDays(14),
    ]);
    $past = Event::factory()->confirmed()->create([
        'title' => 'Past Match',
        'starts_at' => now()->subDays(5),
    ]);

    $user->savedEvents()->attach([$early->id, $later->id, $past->id]);

    $this->actingAs($user)
        ->get(route('saved'))
        ->assertOk()
        ->assertSeeInOrder(['Earliest Match', 'Later Match'])
        ->assertDontSee('Past Match');
});

it('does not expose another members saves', function (): void {
    $me = User::factory()->create();
    $other = User::factory()->create();

    $theirs = Event::factory()->confirmed()->create([
        'title' => 'Theirs',
        'starts_at' => now()->addDays(4),
    ]);

    $other->savedEvents()->attach($theirs);

    $this->actingAs($me)
        ->get(route('saved'))
        ->assertOk()
        ->assertDontSee('Theirs');
});

it('lets a member opt out of change alerts from the Saved screen', function (): void {
    $user = User::factory()->create(['emails_saved_change_alerts_enabled' => true]);

    Livewire::actingAs($user)
        ->test(SavedEvents::class)
        ->assertSet('changeAlertsEnabled', true)
        ->call('toggleChangeAlerts')
        ->assertSet('changeAlertsEnabled', false);

    expect($user->fresh()->emails_saved_change_alerts_enabled)->toBeFalse();
});
