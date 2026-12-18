<?php

use App\Enums\EnquiryStatus;
use App\Enums\EnquiryType;
use App\Enums\EventStatus;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\ProviderCategory;
use App\Filament\Resources\Disciplines\DisciplineResource;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Providers\ProviderResource;
use App\Filament\Resources\Venues\VenueResource;
use App\Models\Discipline;
use App\Models\Enquiry;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Provider;
use App\Models\User;
use App\Models\Venue;

beforeEach(function () {
    $this->withoutVite();
});

it('names the signed-in person on recent desk activity', function () {
    $staff = User::factory()->staff()->create(['name' => 'Sam Editor']);

    $this->actingAs($staff);
    Event::factory()->create(['title' => 'Named Editor Shoot']);
    Organisation::factory()->create(['name' => 'Attributed Rifle Club']);
    Provider::factory()->create(['name' => 'Attributed Supplier']);

    $this->get('/admin')
        ->assertOk()
        ->assertSee('Sam Editor updated event: Named Editor Shoot')
        ->assertSee('Sam Editor updated club: Attributed Rifle Club')
        ->assertSee('Sam Editor updated supplier: Attributed Supplier');
});

it('does not invent an editor for a save that had no signed-in user', function () {
    $staff = User::factory()->staff()->create();
    Event::factory()->create([
        'title' => 'Unattributed Shoot',
        'created_by' => null,
    ]);

    $this->actingAs($staff)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Event updated: Unattributed Shoot')
        ->assertDontSee('Director updated event: Unattributed Shoot');
});

it('shows the Today dashboard with the attention list for submitted matches', function () {
    $staff = User::factory()->create(['is_staff' => true]);
    Event::factory()->create([
        'title' => 'Waiting Club Shoot',
        'status' => EventStatus::Draft,
        'confirmed_at' => null,
        'source' => ListingSource::Submission,
    ]);

    // Phase 2 rename: "Needs attention" + "Quick actions" grid are
    // gone. The dashboard is now "Today" with a "Fix these" attention
    // list and headline tiles. Submitted matches still surface in Fix
    // these as a critical row, so the draft above drives the count.
    $this->actingAs($staff)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Today')
        ->assertSee('Fix these')
        ->assertSee('Submitted matches')
        ->assertSee('Critical')
        ->assertSee('Add event')
        ->assertSee('Inbox items open')
        ->assertSee('Next 7 days')
        ->assertSee('Recent desk activity');
});

it('opens only new enquiries from the attention list', function () {
    $staff = User::factory()->staff()->create();
    Enquiry::query()->create([
        'type' => EnquiryType::General,
        'name' => 'New Shooter',
        'email' => 'new@example.com',
        'body' => 'Where can I shoot this weekend?',
        'status' => EnquiryStatus::New,
    ]);
    Enquiry::query()->create([
        'type' => EnquiryType::General,
        'name' => 'Closed Shooter',
        'email' => 'closed@example.com',
        'body' => 'Already answered.',
        'status' => EnquiryStatus::Closed,
    ]);

    $this->actingAs($staff)
        ->get(EnquiryResource::getUrl('index', [
            'filters' => ['status' => ['value' => EnquiryStatus::New->value]],
        ]))
        ->assertOk()
        ->assertSee('New Shooter')
        ->assertDontSee('Closed Shooter');
});

it('opens only matches missing an organiser from the attention list', function () {
    $staff = User::factory()->staff()->create();
    Event::factory()->create([
        'title' => 'No Organiser Shoot',
        'host_organisation_id' => null,
    ]);
    Event::factory()->draft()->create([
        'title' => 'Draft Orphan Shoot',
        'host_organisation_id' => null,
    ]);
    Event::factory()->create([
        'title' => 'Hosted Shoot',
    ]);
    Event::factory()->create([
        'title' => 'Old Orphan Shoot',
        'host_organisation_id' => null,
        'starts_at' => now()->subDays(3),
        'ends_at' => now()->subDays(2),
    ]);

    $this->actingAs($staff)
        ->get('/admin')
        ->assertSee('Events without a club')
        ->assertSee('missing_organiser');

    $this->actingAs($staff)
        ->get(EventResource::getUrl('index', [
            'filters' => ['missing_organiser' => ['isActive' => true]],
        ]))
        ->assertOk()
        ->assertSee('No Organiser Shoot')
        ->assertDontSee('Draft Orphan Shoot')
        ->assertDontSee('Hosted Shoot')
        ->assertDontSee('Old Orphan Shoot');
});

it('does not flag a past submitted match on the dashboard', function () {
    $staff = User::factory()->staff()->create();
    Event::factory()->draft()->create([
        'title' => 'Old Submitted Shoot',
        'source' => ListingSource::Submission,
        'starts_at' => now()->subWeek(),
        'ends_at' => now()->subDays(6),
    ]);
    Event::factory()->draft()->create([
        'title' => 'Upcoming Submitted Shoot',
        'source' => ListingSource::Submission,
        'starts_at' => now()->addWeek(),
    ]);

    $this->actingAs($staff)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Upcoming Submitted Shoot')
        ->assertSee('Submitted matches');

    $this->actingAs($staff)
        ->get(EventResource::getUrl('index', [
            'filters' => ['awaiting_approval' => ['isActive' => true]],
        ]))
        ->assertOk()
        ->assertSee('Upcoming Submitted Shoot')
        ->assertDontSee('Old Submitted Shoot');
});

it('opens only upcoming matches missing a registration link from the attention list', function () {
    $staff = User::factory()->staff()->create();
    Event::factory()->create([
        'title' => 'No Entry Shoot',
        'entry_url' => null,
    ]);
    Event::factory()->completed()->create([
        'title' => 'Finished Shoot',
        'entry_url' => null,
    ]);
    Event::factory()->create([
        'title' => 'Linked Shoot',
        'entry_url' => 'https://example.com/enter',
    ]);

    $this->actingAs($staff)
        ->get(EventResource::getUrl('index', [
            'filters' => ['missing_registration_link' => ['isActive' => true]],
        ]))
        ->assertOk()
        ->assertSee('No Entry Shoot')
        ->assertDontSee('Finished Shoot')
        ->assertDontSee('Linked Shoot');
});

it('opens only published ranges missing GPS from the attention list', function () {
    $staff = User::factory()->staff()->create();
    Venue::factory()->create([
        'name' => 'Unmapped Range',
        'lat' => null,
        'lng' => null,
    ]);
    Venue::factory()->create([
        'name' => 'Closed Range',
        'lat' => null,
        'lng' => null,
        'status' => ListingStatus::Archived,
    ]);
    Venue::factory()->create([
        'name' => 'Mapped Range',
        'lat' => -26.1,
        'lng' => 28.0,
    ]);

    $this->actingAs($staff)
        ->get(VenueResource::getUrl('index', [
            'filters' => ['missing_gps' => ['isActive' => true]],
        ]))
        ->assertOk()
        ->assertSee('Unmapped Range')
        ->assertDontSee('Closed Range')
        ->assertDontSee('Mapped Range');
});

it('opens only published sports without a longer description from the attention list', function () {
    $staff = User::factory()->staff()->create();
    Discipline::factory()->create([
        'name' => 'Thin Sport',
        'body' => null,
        'is_published' => true,
    ]);
    Discipline::factory()->create([
        'name' => 'Hidden Sport',
        'body' => null,
        'is_published' => false,
    ]);
    Discipline::factory()->create([
        'name' => 'Full Sport',
        'body' => 'A longer description of the sport.',
        'is_published' => true,
    ]);

    $this->actingAs($staff)
        ->get(DisciplineResource::getUrl('index', [
            'filters' => ['without_longer_description' => ['isActive' => true]],
        ]))
        ->assertOk()
        ->assertSee('Thin Sport')
        ->assertDontSee('Hidden Sport')
        ->assertDontSee('Full Sport');
});

it('opens only pending industry listings from the attention list', function () {
    $staff = User::factory()->staff()->create();
    Provider::factory()->create([
        'name' => 'Pending Guns',
        'category' => ProviderCategory::Dealer,
        'status' => ListingStatus::Pending,
    ]);
    Provider::factory()->create([
        'name' => 'Live Guns',
        'category' => ProviderCategory::Dealer,
        'status' => ListingStatus::Published,
    ]);

    $this->actingAs($staff)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Supplier listings pending')
        ->assertSee('Attention');

    $this->actingAs($staff)
        ->get(ProviderResource::getUrl('index', [
            'filters' => ['status' => ['value' => ListingStatus::Pending->value]],
        ]))
        ->assertOk()
        ->assertSee('Pending Guns')
        ->assertDontSee('Live Guns');
});
