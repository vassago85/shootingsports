<?php

use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Enums\ProviderCategory;
use App\Enums\Province;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Provider;
use App\Models\Venue;

/*
 * --------------------------------------------------------------------
 * Native detail endpoints for the mobile Find screen. These feed the
 * SupplierDetailScreen, ClubDetailScreen and RangeDetailScreen on
 * Android, so a regression here hides the "deeper" surface behind the
 * Shops / Clubs / Ranges rows.
 * --------------------------------------------------------------------
 */

it('returns supplier detail with contact fields and category chips', function (): void {
    $provider = Provider::factory()->create([
        'name' => 'Pretoria Gunsmith',
        'tagline' => 'Barrel fitting and chambering',
        'description' => 'Full service gunsmithing on PRS and F-class rifles.',
        'category' => ProviderCategory::Gunsmith,
        'primary_services' => [ProviderCategory::Gunsmith->value, ProviderCategory::ChassisStocks->value],
        'services' => [ProviderCategory::Optics->value],
        'phone' => '+27 12 345 6789',
        'email' => 'shop@example.test',
        'website_url' => 'https://example.test',
        'province' => Province::Gauteng,
        'town' => 'Pretoria',
        'status' => ListingStatus::Published,
    ]);

    $data = $this->getJson('/api/v1/providers/'.$provider->slug)
        ->assertOk()
        ->assertJsonStructure(['data' => [
            'id', 'slug', 'name', 'initials',
            'category', 'category_label', 'town', 'province', 'province_slug',
            'tagline', 'description', 'logo_url', 'tier', 'url',
            'phone', 'email', 'website_url', 'lat', 'lng',
            'primary_categories', 'service_categories', 'disciplines',
        ]])
        ->json('data');

    expect($data['name'])->toBe('Pretoria Gunsmith')
        ->and($data['phone'])->toBe('+27 12 345 6789')
        ->and($data['email'])->toBe('shop@example.test')
        ->and($data['website_url'])->toBe('https://example.test')
        ->and(collect($data['primary_categories'])->pluck('slug'))
        ->toContain('gunsmith', 'chassis_stocks')
        ->and(collect($data['service_categories'])->pluck('slug'))
        ->toContain('optics')
        ->not->toContain('gunsmith');
});

it('does not expose unpublished suppliers through the detail endpoint', function (): void {
    $provider = Provider::factory()->create([
        'name' => 'Draft Shop',
        'category' => ProviderCategory::Dealer,
        'status' => ListingStatus::Pending,
    ]);

    $this->getJson('/api/v1/providers/'.$provider->slug)->assertNotFound();
});

it('does not expose distributor-only suppliers through the detail endpoint', function (): void {
    $provider = Provider::factory()->create([
        'name' => 'Trade Only',
        'category' => ProviderCategory::Distributor,
        'status' => ListingStatus::Published,
    ]);

    // Same rule as the index: distributors are advertising accounts,
    // never a shopping destination.
    $this->getJson('/api/v1/providers/'.$provider->slug)->assertNotFound();
});

it('returns club detail with description and contact fields', function (): void {
    $organisation = Organisation::factory()->create([
        'name' => 'Pretoria Rifle Club',
        'short_name' => 'PRC',
        'type' => OrganisationType::Club,
        'town' => 'Pretoria',
        'province' => Province::Gauteng,
        'description' => 'Centrefire and smallbore rifle club shooting at Zwartkop.',
        'phone' => '+27 12 345 6789',
        'email' => 'secretary@example.test',
        'website_url' => 'https://example.test',
        'facebook_url' => 'https://facebook.com/example',
        'visitors_welcome' => true,
        'status' => ListingStatus::Published,
    ]);

    $data = $this->getJson('/api/v1/organisations/'.$organisation->slug)
        ->assertOk()
        ->assertJsonStructure(['data' => [
            'id', 'slug', 'name', 'short_name', 'type', 'type_label',
            'town', 'address', 'province', 'province_slug', 'logo_url', 'url',
            'group', 'description',
            'visitors_welcome', 'private_contact',
            'phone', 'email', 'website_url', 'facebook_url', 'instagram_url', 'whatsapp_url',
            'disciplines',
        ]])
        ->json('data');

    expect($data['name'])->toBe('Pretoria Rifle Club')
        ->and($data['description'])->toContain('Centrefire')
        ->and($data['phone'])->toBe('+27 12 345 6789')
        ->and($data['visitors_welcome'])->toBeTrue();
});

it('hides phone and email on clubs that flagged their contacts as private', function (): void {
    // A club with private_contact = true still shows up in the
    // directory and in search; it just doesn't leak direct lines.
    // The mobile client uses these fields to decide whether to render
    // the Call / Email buttons at all.
    $organisation = Organisation::factory()->create([
        'name' => 'Private Club',
        'type' => OrganisationType::Club,
        'phone' => '+27 99 999 9999',
        'email' => 'secret@example.test',
        'private_contact' => true,
        'status' => ListingStatus::Published,
    ]);

    $data = $this->getJson('/api/v1/organisations/'.$organisation->slug)
        ->assertOk()
        ->json('data');

    expect($data['phone'])->toBeNull()
        ->and($data['email'])->toBeNull()
        ->and($data['private_contact'])->toBeTrue();
});

it('does not expose unpublished clubs through the detail endpoint', function (): void {
    $organisation = Organisation::factory()->create([
        'name' => 'Draft Club',
        'type' => OrganisationType::Club,
        'status' => ListingStatus::Pending,
    ]);

    $this->getJson('/api/v1/organisations/'.$organisation->slug)->assertNotFound();
});

it('returns range detail with address and upcoming events', function (): void {
    $venue = Venue::factory()->create([
        'name' => 'Zwartkop Range',
        'town' => 'Centurion',
        'province' => Province::Gauteng,
        'address' => '123 Zwartkop Road, Centurion',
        'lat' => -25.84,
        'lng' => 28.17,
        'description' => '600m centrefire and smallbore range.',
        'website_url' => 'https://example.test',
        'email' => 'range@example.test',
        'status' => ListingStatus::Published,
    ]);

    Event::factory()->confirmed()->create([
        'title' => 'Upcoming Match',
        'venue_id' => $venue->id,
    ]);

    $data = $this->getJson('/api/v1/venues/'.$venue->slug)
        ->assertOk()
        ->assertJsonStructure(['data' => [
            'id', 'slug', 'name', 'town', 'province', 'province_slug',
            'address', 'lat', 'lng', 'url', 'logo_url',
            'description', 'website_url', 'email',
            'disciplines', 'upcoming_events',
        ]])
        ->json('data');

    expect($data['name'])->toBe('Zwartkop Range')
        ->and($data['address'])->toBe('123 Zwartkop Road, Centurion')
        ->and((float) $data['lat'])->toBe(-25.84)
        ->and(collect($data['upcoming_events'])->pluck('title'))
        ->toContain('Upcoming Match');
});

it('does not expose unpublished ranges through the detail endpoint', function (): void {
    $venue = Venue::factory()->create([
        'name' => 'Pending Range',
        'status' => ListingStatus::Pending,
    ]);

    $this->getJson('/api/v1/venues/'.$venue->slug)->assertNotFound();
});

/*
 * --------------------------------------------------------------------
 * Brand guard: sponsor/supplier brands misclassified as associations
 * (no province, no contact, no hosted events) must drop out of the
 * mobile Clubs tab so a shooter doesn't tap an ammunition brand
 * expecting a shooting body.
 * --------------------------------------------------------------------
 */

it('hides sponsor-brand associations from the mobile clubs index', function (): void {
    Organisation::factory()->create([
        'name' => 'Peregrine Bullets Example',
        'type' => OrganisationType::Association,
        'status' => ListingStatus::Published,
        'province' => null,
        'town' => null,
        'phone' => null,
        'email' => null,
        'website_url' => null,
    ]);

    $slugs = collect($this->getJson('/api/v1/organisations')->assertOk()->json('data'))
        ->pluck('slug');

    expect($slugs)->not->toContain('peregrine-bullets-example');
});

it('also hides a brand-shaped association that has only a province set', function (): void {
    // Province alone is not a real-club signal — a vendor can be
    // tagged "western_cape" and still be an ammunition supplier.
    Organisation::factory()->create([
        'name' => 'Brand With Province Only',
        'type' => OrganisationType::Association,
        'status' => ListingStatus::Published,
        'province' => Province::WesternCape,
        'town' => null,
        'phone' => null,
        'email' => null,
        'website_url' => null,
    ]);

    $slugs = collect($this->getJson('/api/v1/organisations')->assertOk()->json('data'))
        ->pluck('slug');

    expect($slugs)->not->toContain('brand-with-province-only');
});

it('still shows associations that carry at least one real signal', function (): void {
    $withContact = Organisation::factory()->create([
        'name' => 'Real National Assoc With Contact',
        'type' => OrganisationType::Association,
        'status' => ListingStatus::Published,
        'province' => null,
        'town' => null,
        'phone' => null,
        'email' => 'info@example.test',
        'website_url' => null,
    ]);

    $withHostedEvent = Organisation::factory()->create([
        'name' => 'Real National Assoc With Event',
        'type' => OrganisationType::Association,
        'status' => ListingStatus::Published,
        'province' => null,
        'town' => null,
        'phone' => null,
        'email' => null,
        'website_url' => null,
    ]);
    Event::factory()->confirmed()->create(['host_organisation_id' => $withHostedEvent->id]);

    $slugs = collect($this->getJson('/api/v1/organisations')->assertOk()->json('data'))
        ->pluck('slug');

    expect($slugs)->toContain($withContact->slug)
        ->and($slugs)->toContain($withHostedEvent->slug);
});
