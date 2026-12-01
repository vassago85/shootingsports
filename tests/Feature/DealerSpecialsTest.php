<?php

use App\Enums\ListingStatus;
use App\Enums\ProviderCategory;
use App\Enums\ProviderTier;
use App\Jobs\SendPushNotification;
use App\Mail\NewSupplierSpecial;
use App\Models\Follow;
use App\Models\Provider;
use App\Models\ProviderSpecial;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/*
 * Dealer-specials coverage. Three things to pin:
 *
 *  1. The public /suppliers/specials carousel shows boosted premium
 *     specials first and then recent published ones.
 *  2. Publishing a special on a Featured-tier supplier queues a
 *     Pro-only alert (push + mail) to every follower.
 *  3. The carousel cache is dropped as soon as a special is saved,
 *     so the page is never more than one request stale.
 */

beforeEach(function (): void {
    config()->set('coming-soon.enabled', false);
    Cache::flush();
});

it('orders the carousel boosted-first, newest-next', function () {
    $dealer = Provider::factory()->create([
        'status' => ListingStatus::Published,
        'tier' => ProviderTier::Featured,
        'category' => ProviderCategory::Dealer,
    ]);

    $old = ProviderSpecial::factory()->create([
        'provider_id' => $dealer->id,
        'title' => 'Older published',
        'published_at' => now()->subDays(2),
    ]);
    $newer = ProviderSpecial::factory()->create([
        'provider_id' => $dealer->id,
        'title' => 'Newer published',
        'published_at' => now()->subHour(),
    ]);
    $boosted = ProviderSpecial::factory()->boosted()->create([
        'provider_id' => $dealer->id,
        'title' => 'Boosted hotness',
        'published_at' => now()->subDays(3),
    ]);

    $ordered = ProviderSpecial::query()->forCarousel()->get();

    expect($ordered->pluck('id')->all())->toBe([$boosted->id, $newer->id, $old->id]);
});

it('hides drafts and expired specials from the carousel', function () {
    $dealer = Provider::factory()->create([
        'status' => ListingStatus::Published,
        'tier' => ProviderTier::Featured,
        'category' => ProviderCategory::Dealer,
    ]);

    ProviderSpecial::factory()->draft()->create(['provider_id' => $dealer->id]);
    ProviderSpecial::factory()->expired()->create(['provider_id' => $dealer->id]);
    $live = ProviderSpecial::factory()->create([
        'provider_id' => $dealer->id,
        'published_at' => now()->subHour(),
    ]);

    $ordered = ProviderSpecial::query()->forCarousel()->get();

    expect($ordered->pluck('id')->all())->toBe([$live->id]);
});

it('publishes a special and alerts a Pro follower by push and mail', function () {
    Bus::fake([SendPushNotification::class]);
    Mail::fake();

    $dealer = Provider::factory()->create([
        'status' => ListingStatus::Published,
        'tier' => ProviderTier::Featured,
        'category' => ProviderCategory::Dealer,
    ]);
    $pro = User::factory()->pro()->create();
    $free = User::factory()->create();

    foreach ([$pro, $free] as $user) {
        Follow::query()->create([
            'user_id' => $user->id,
            'followable_type' => 'provider',
            'followable_id' => $dealer->id,
        ]);
    }

    ProviderSpecial::factory()->create([
        'provider_id' => $dealer->id,
        'title' => 'Half-price scope mounts',
        'published_at' => now(),
    ]);

    Bus::assertDispatchedTimes(SendPushNotification::class, 1);
    Bus::assertDispatched(SendPushNotification::class, fn (SendPushNotification $job): bool => $job->userId === $pro->id);
    Mail::assertQueued(NewSupplierSpecial::class, 1);
    Mail::assertQueued(NewSupplierSpecial::class, fn (NewSupplierSpecial $mail): bool => $mail->hasTo($pro->email));
});

it('does not alert on a non-Featured dealer even when publishing', function () {
    Bus::fake([SendPushNotification::class]);
    Mail::fake();

    $dealer = Provider::factory()->create([
        'status' => ListingStatus::Published,
        'tier' => ProviderTier::Free,
        'category' => ProviderCategory::Dealer,
    ]);
    $pro = User::factory()->pro()->create();

    Follow::query()->create([
        'user_id' => $pro->id,
        'followable_type' => 'provider',
        'followable_id' => $dealer->id,
    ]);

    ProviderSpecial::factory()->create([
        'provider_id' => $dealer->id,
        'title' => 'Oops not allowed',
        'published_at' => now(),
    ]);

    Bus::assertNotDispatched(SendPushNotification::class);
    Mail::assertNothingQueued();
});

it('does not alert again when a draft becomes a draft update', function () {
    Bus::fake([SendPushNotification::class]);
    Mail::fake();

    $dealer = Provider::factory()->create([
        'status' => ListingStatus::Published,
        'tier' => ProviderTier::Featured,
        'category' => ProviderCategory::Dealer,
    ]);
    $pro = User::factory()->pro()->create();

    Follow::query()->create([
        'user_id' => $pro->id,
        'followable_type' => 'provider',
        'followable_id' => $dealer->id,
    ]);

    $special = ProviderSpecial::factory()->create([
        'provider_id' => $dealer->id,
        'published_at' => now(),
    ]);
    $special->update(['title' => 'Edited title']);

    Bus::assertDispatchedTimes(SendPushNotification::class, 1);
    Mail::assertQueued(NewSupplierSpecial::class, 1);
});

it('drops the carousel cache when a special is created or updated', function () {
    Bus::fake([SendPushNotification::class]);
    Mail::fake();

    Cache::put('provider-specials:carousel:v1', collect(['stale']), now()->addHour());
    expect(Cache::has('provider-specials:carousel:v1'))->toBeTrue();

    $dealer = Provider::factory()->create([
        'status' => ListingStatus::Published,
        'tier' => ProviderTier::Featured,
        'category' => ProviderCategory::Dealer,
    ]);

    ProviderSpecial::factory()->create([
        'provider_id' => $dealer->id,
        'published_at' => now(),
    ]);

    expect(Cache::has('provider-specials:carousel:v1'))->toBeFalse();
});

it('serves the public /suppliers/specials page', function () {
    $dealer = Provider::factory()->create([
        'status' => ListingStatus::Published,
        'tier' => ProviderTier::Featured,
        'category' => ProviderCategory::Dealer,
        'name' => 'Example Firearms Co',
    ]);
    ProviderSpecial::factory()->create([
        'provider_id' => $dealer->id,
        'title' => 'Winter sale',
        'body' => 'Twenty per cent off selected scopes.',
        'published_at' => now()->subHour(),
    ]);

    $this->get(route('suppliers.specials'))
        ->assertOk()
        ->assertSeeText('Winter sale')
        ->assertSeeText('Example Firearms Co');
});
