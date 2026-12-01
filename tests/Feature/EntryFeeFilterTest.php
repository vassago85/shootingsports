<?php

use App\Livewire\CalendarFilter;
use App\Models\Event;
use App\Queries\PublicEventQuery;
use Illuminate\Http\Request;
use Livewire\Livewire;

it('keeps matches inside the rand fee range and drops unknown fees', function () {
    $cheap = Event::factory()->create(['title' => 'Cheap Club Day', 'entry_fee_cents' => 8000]);
    $pricey = Event::factory()->create(['title' => 'Pricey Open', 'entry_fee_cents' => 45000]);
    Event::factory()->create(['title' => 'Fee Not Listed', 'entry_fee_cents' => null]);

    $ids = (new PublicEventQuery(feeMinCents: 5000, feeMaxCents: 20000))
        ->builder()
        ->pluck('id');

    expect($ids)->toContain($cheap->id)
        ->and($ids)->not->toContain($pricey->id);

    $this->getJson('/api/v1/events?fee_min=50&fee_max=200')
        ->assertOk()
        ->assertJsonFragment(['title' => 'Cheap Club Day'])
        ->assertJsonMissing(['title' => 'Pricey Open'])
        ->assertJsonMissing(['title' => 'Fee Not Listed']);
});

it('ignores a non-numeric fee bound', function () {
    $event = Event::factory()->create(['entry_fee_cents' => null]);

    $ids = PublicEventQuery::fromRequest(Request::create('/api/v1/events', 'GET', [
        'fee_max' => 'nope',
    ]))->builder()->pluck('id');

    expect($ids)->toContain($event->id);
});

it('filters the calendar list by the entry fee fields', function () {
    Event::factory()->create(['title' => 'Cheap Club Day', 'entry_fee_cents' => 8000]);
    Event::factory()->create(['title' => 'Pricey Open', 'entry_fee_cents' => 45000]);

    Livewire::test(CalendarFilter::class)
        ->set('fee_max', '200')
        ->assertSee('Cheap Club Day')
        ->assertDontSee('Pricey Open')
        ->call('clearAll')
        ->assertSet('fee_max', null);
});
