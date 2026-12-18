<?php

use App\Enums\EventLevel;
use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Enums\Province;
use App\Models\Event;
use App\Models\Organisation;
use Database\Seeders\DisciplineSeeder;
use Database\Seeders\TridentSadpaTier2Seeder;

it('seeds the Trident SADPA Tier 2 match from the 23 January 2027 poster', function () {
    $this->seed(DisciplineSeeder::class);
    $this->seed(TridentSadpaTier2Seeder::class);

    $host = Organisation::query()->where('slug', 'trident-sport-shooting-club')->first();

    expect($host)->not->toBeNull()
        ->and($host->name)->toBe('Trident Sport Shooting Club');

    $event = Event::query()->where('slug', 'trident-sadpa-tier-2-2027-01-23')->first();

    expect($event)->not->toBeNull()
        ->and($event->title)->toBe('SADPA Tier 2 Multi-Platform Match')
        ->and($event->starts_at->timezone('Africa/Johannesburg')->format('Y-m-d H:i'))->toBe('2027-01-23 07:30')
        ->and($event->all_day)->toBeFalse()
        ->and($event->level)->toBe(EventLevel::Club)
        ->and($event->status)->toBe(EventStatus::EntriesOpen)
        ->and($event->publication)->toBe(EventPublication::Published)
        ->and($event->entry_fee_cents)->toBe(25000)
        ->and($event->entry_url)->toBe('https://practiscore.com/tssk-sadpa-tier-2-multi-platform-match-23-january-2027/register')
        ->and($event->banner_path)->toBe('event-banners/trident-sadpa-tier-2-2027-01-23.jpg')
        ->and($event->venue?->name)->toBe('Rooikraal Shooting Range')
        ->and($event->venue?->town)->toBe('Heidelberg')
        ->and($event->venue?->province)->toBe(Province::Gauteng)
        ->and($event->disciplines->pluck('slug')->all())->toBe(['multigun']);

    $this->get(route('events.show', 'trident-sadpa-tier-2-2027-01-23'))
        ->assertOk()
        ->assertSee('SADPA Tier 2 Multi-Platform Match')
        ->assertSee('Trident Sport Shooting Club')
        ->assertSee('Rooikraal Shooting Range')
        ->assertSee('Heidelberg')
        ->assertSee('Registration and equipment check from 06:30')
        ->assertSee('R250')
        ->assertSee('R200')
        ->assertSee('SADPA Rulebook 2.6')
        ->assertSee('https://practiscore.com/tssk-sadpa-tier-2-multi-platform-match-23-january-2027/register', false)
        ->assertSee('Enter here', false)
        ->assertSee('/media/event-banners/trident-sadpa-tier-2-2027-01-23.jpg', false);
});
