<?php

use App\Enums\EntryCollection;
use App\Enums\EventStatus;
use App\Enums\OrganisationUserRole;
use App\Livewire\EventPlatformFeeCheckout;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use App\Support\PresentationPricing;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();

    config([
        'platform-fees.enabled' => true,
        'platform-fees.pricing.once_off_event.amount_cents' => 100000,
        'platform-fees.pricing.once_off_event.display' => 'R1 000 once-off',
        'platform-fees.pricing.once_off_event.summary' => 'Unlocks Paystack and on-site registration for this one event. The shooter entry fees are separate.',
        'platform-fees.pricing.deadcenter_support.amount_cents' => 50000,
        'platform-fees.pricing.deadcenter_support.line' => 'Admin & support (DeadCenter scoring)',
        'services.paystack.secret_key' => 'sk_test_dummy',
        'services.paystack.webhook_secret' => null,
        'services.paystack.base_url' => 'https://api.paystack.co',
    ]);
});

it('lets an unpaid club turn Paystack entries on after the once-off fee is paid for that event', function () {
    $club = Organisation::factory()->create();
    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'entry_collection' => EntryCollection::External,
    ]);

    // Without the unlock, enabling Paystack entries throws.
    expect(fn () => $event->update(['entry_collection' => EntryCollection::Paystack]))
        ->toThrow(ValidationException::class);

    // After the unlock the save succeeds and openForPlatformEntries
    // reports true when the status is EntriesOpen.
    $event->forceFill([
        'platform_fee_paid_at' => now(),
        'platform_fee_amount_cents' => 100000,
    ])->save();

    $event->update([
        'entry_collection' => EntryCollection::Paystack,
        'accepts_platform_entries' => true,
        'status' => EventStatus::EntriesOpen,
    ]);

    expect($event->fresh()->openForPlatformEntries())->toBeTrue();
});

it('keeps other events of the same unpaid club external even after one event is unlocked', function () {
    $club = Organisation::factory()->create();

    $paid = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'entry_collection' => EntryCollection::External,
        'platform_fee_paid_at' => now(),
    ]);

    $other = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'entry_collection' => EntryCollection::External,
    ]);

    // The paid event accepts Paystack.
    $paid->update([
        'entry_collection' => EntryCollection::Paystack,
        'accepts_platform_entries' => true,
        'status' => EventStatus::EntriesOpen,
    ]);
    expect($paid->fresh()->openForPlatformEntries())->toBeTrue();

    // The other event of the same club still cannot.
    expect(fn () => $other->update(['entry_collection' => EntryCollection::Paystack]))
        ->toThrow(ValidationException::class);
});

it('starts a Paystack one-off charge with the event_platform_fee purpose', function () {
    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/event-fee',
                'access_code' => 'ac_fee',
                'reference' => 'ref_fee',
            ],
        ]),
    ]);

    $club = Organisation::factory()->create();
    $event = Event::factory()->create(['host_organisation_id' => $club->id]);

    $organiser = User::factory()->create();
    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $organiser->id,
        'role' => OrganisationUserRole::Admin->value,
        'granted_at' => now(),
    ]);

    Livewire::actingAs($organiser)
        ->test(EventPlatformFeeCheckout::class, ['event' => $event])
        ->call('checkout')
        ->assertRedirect('https://checkout.paystack.com/event-fee');

    Http::assertSent(function ($request) use ($event): bool {
        $body = $request->data();

        return $request->url() === 'https://api.paystack.co/transaction/initialize'
            && ($body['amount'] ?? null) === 100000
            && ($body['metadata']['purpose'] ?? null) === 'event_platform_fee'
            && ($body['metadata']['event_id'] ?? null) === $event->id
            && ($body['metadata']['lines'] ?? null) === [
                ['code' => 'once_off_event', 'amount_cents' => 100000],
            ];
    });

    $fresh = $event->fresh();
    expect($fresh->platform_fee_reference)->toStartWith('evt-fee-')
        ->and($fresh->deadcenter_support_reference)->toBeNull();
});

it('marks the event paid from the Paystack webhook charge.success', function () {
    $club = Organisation::factory()->create();
    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'platform_fee_reference' => 'evt-fee-pending',
    ]);

    $payload = [
        'id' => 'evt_event_fee_1',
        'event' => 'charge.success',
        'data' => [
            'reference' => 'evt-fee-pending',
            'amount' => 100000,
            'customer' => ['email' => 'organiser@example.com'],
            'metadata' => [
                'purpose' => 'event_platform_fee',
                'event_id' => $event->id,
            ],
        ],
    ];

    $body = json_encode($payload);
    $this->call(
        method: 'POST',
        uri: '/paystack/webhook',
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_dummy'),
        ],
        content: $body,
    )->assertOk();

    $fresh = $event->fresh();
    expect($fresh->platform_fee_paid_at)->not->toBeNull()
        ->and($fresh->platform_fee_amount_cents)->toBe(100000)
        ->and($fresh->hasPlatformFeePaid())->toBeTrue();
});

it('shows only the once-off line when the organiser has not opted into DeadCenter', function () {
    $club = Organisation::factory()->create();
    $event = Event::factory()->create(['host_organisation_id' => $club->id]);

    $organiser = User::factory()->create();
    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $organiser->id,
        'role' => OrganisationUserRole::Admin->value,
        'granted_at' => now(),
    ]);

    $this->actingAs($organiser)
        ->get(route('event-platform-fee.show', $event))
        ->assertOk()
        ->assertSee('R1 000 once-off')
        ->assertSee('Unlocks Paystack and on-site registration for this one event. The shooter entry fees are separate.')
        ->assertDontSee('Admin & support (DeadCenter scoring)');
});

it('404s the once-off checkout when the feature flag is off', function () {
    config(['platform-fees.enabled' => false]);

    $club = Organisation::factory()->create();
    $event = Event::factory()->create(['host_organisation_id' => $club->id]);

    $organiser = User::factory()->create();
    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $organiser->id,
        'role' => OrganisationUserRole::Admin->value,
        'granted_at' => now(),
    ]);

    $this->actingAs($organiser)
        ->get(route('event-platform-fee.show', $event))
        ->assertNotFound();
});

it('charges the once-off and the DeadCenter line together when the organiser opts in', function () {
    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/event-fee',
                'access_code' => 'ac_fee',
                'reference' => 'ref_fee',
            ],
        ]),
    ]);

    $club = Organisation::factory()->create();
    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'deadcenter_support' => true,
    ]);

    $organiser = User::factory()->create();
    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $organiser->id,
        'role' => OrganisationUserRole::Admin->value,
        'granted_at' => now(),
    ]);

    $this->actingAs($organiser)
        ->get(route('event-platform-fee.show', $event))
        ->assertOk()
        ->assertSee('R1 000 once-off')
        ->assertSee('Admin & support (DeadCenter scoring)')
        ->assertSee(PresentationPricing::formatRandWhole(500))
        ->assertSee('Total — '.PresentationPricing::formatRandWhole(1500));

    Livewire::actingAs($organiser)
        ->test(EventPlatformFeeCheckout::class, ['event' => $event])
        ->call('checkout')
        ->assertRedirect('https://checkout.paystack.com/event-fee');

    Http::assertSent(function ($request): bool {
        $body = $request->data();

        return ($body['amount'] ?? null) === 150000
            && ($body['metadata']['lines'] ?? null) === [
                ['code' => 'once_off_event', 'amount_cents' => 100000],
                ['code' => 'deadcenter_support', 'amount_cents' => 50000],
            ];
    });
});

it('charges only the DeadCenter line for a subscribed club that opts in', function () {
    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/deadcenter',
                'access_code' => 'ac_dc',
                'reference' => 'ref_dc',
            ],
        ]),
    ]);

    $club = Organisation::factory()->clubPlan()->create();
    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'deadcenter_support' => true,
    ]);

    $organiser = User::factory()->create();
    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $organiser->id,
        'role' => OrganisationUserRole::Admin->value,
        'granted_at' => now(),
    ]);

    Livewire::actingAs($organiser)
        ->test(EventPlatformFeeCheckout::class, ['event' => $event])
        ->call('checkout')
        ->assertRedirect('https://checkout.paystack.com/deadcenter');

    Http::assertSent(function ($request): bool {
        $body = $request->data();

        return ($body['amount'] ?? null) === 50000
            && ($body['metadata']['lines'] ?? null) === [
                ['code' => 'deadcenter_support', 'amount_cents' => 50000],
            ];
    });

    $fresh = $event->fresh();
    expect($fresh->platform_fee_reference)->toBeNull()
        ->and($fresh->deadcenter_support_reference)->toStartWith('evt-fee-');
});

it('does not start a charge for a subscribed club scoring on paper', function () {
    Http::fake();

    $club = Organisation::factory()->clubPlan()->create();
    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'deadcenter_support' => false,
    ]);

    $organiser = User::factory()->create();
    OrganisationUser::create([
        'organisation_id' => $club->id,
        'user_id' => $organiser->id,
        'role' => OrganisationUserRole::Admin->value,
        'granted_at' => now(),
    ]);

    Livewire::actingAs($organiser)
        ->test(EventPlatformFeeCheckout::class, ['event' => $event])
        ->assertSee('Nothing is due for this event.')
        ->call('checkout');

    Http::assertNothingSent();
});

it('marks each quoted line paid from one charge without folding the amounts together', function () {
    $club = Organisation::factory()->create();
    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'deadcenter_support' => true,
        'platform_fee_reference' => 'evt-fee-both',
        'deadcenter_support_reference' => 'evt-fee-both',
    ]);

    $payload = [
        'id' => 'evt_event_fee_both',
        'event' => 'charge.success',
        'data' => [
            'reference' => 'evt-fee-both',
            'amount' => 150000,
            'customer' => ['email' => 'organiser@example.com'],
            'metadata' => [
                'purpose' => 'event_platform_fee',
                'event_id' => $event->id,
                'lines' => [
                    ['code' => 'once_off_event', 'amount_cents' => 100000],
                    ['code' => 'deadcenter_support', 'amount_cents' => 50000],
                ],
            ],
        ],
    ];

    $body = json_encode($payload);
    $this->call(
        method: 'POST',
        uri: '/paystack/webhook',
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_dummy'),
        ],
        content: $body,
    )->assertOk();

    $fresh = $event->fresh();
    expect($fresh->hasPlatformFeePaid())->toBeTrue()
        ->and($fresh->platform_fee_amount_cents)->toBe(100000)
        ->and($fresh->hasDeadcenterSupportPaid())->toBeTrue()
        ->and($fresh->deadcenter_support_amount_cents)->toBe(50000)
        ->and($fresh->deadcenter_support)->toBeTrue();
});

it('does not mark lines paid when the Paystack amount does not match the quote', function () {
    $club = Organisation::factory()->create();
    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'deadcenter_support' => true,
        'platform_fee_reference' => 'evt-fee-short',
    ]);

    $payload = [
        'id' => 'evt_event_fee_short',
        'event' => 'charge.success',
        'data' => [
            'reference' => 'evt-fee-short',
            'amount' => 100000,
            'customer' => ['email' => 'organiser@example.com'],
            'metadata' => [
                'purpose' => 'event_platform_fee',
                'event_id' => $event->id,
                'lines' => [
                    ['code' => 'once_off_event', 'amount_cents' => 100000],
                    ['code' => 'deadcenter_support', 'amount_cents' => 50000],
                ],
            ],
        ],
    ];

    $body = json_encode($payload);
    $this->call(
        method: 'POST',
        uri: '/paystack/webhook',
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_dummy'),
        ],
        content: $body,
    )->assertOk();

    $fresh = $event->fresh();
    expect($fresh->hasPlatformFeePaid())->toBeFalse()
        ->and($fresh->hasDeadcenterSupportPaid())->toBeFalse();
});

it('keeps DeadCenter support on after it has been paid', function () {
    $event = Event::factory()->create([
        'deadcenter_support' => true,
        'deadcenter_support_paid_at' => now(),
        'deadcenter_support_amount_cents' => 50000,
    ]);

    $event->update(['deadcenter_support' => false]);

    expect($event->fresh()->deadcenter_support)->toBeTrue();
});
