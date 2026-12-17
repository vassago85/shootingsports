<?php

use App\Enums\ClubMemberStatus;
use App\Enums\EntryCollection;
use App\Enums\EntryPaymentStatus;
use App\Enums\EntryStatus;
use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Livewire\EnterEvent;
use App\Livewire\FindYourDiscipline;
use App\Models\Article;
use App\Models\ClubMember;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\EventResult;
use App\Models\Organisation;
use App\Models\OrganisationPayoutAccount;
use App\Models\User;
use App\Support\DisciplineRecommender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('filters training events and redirects old match urls', function () {
    $training = Event::factory()->confirmed()->create([
        'title' => 'PRS Fundamentals',
        'kind' => EventKind::Training,
    ]);
    $competition = Event::factory()->confirmed()->create([
        'title' => 'Club PRS',
        'kind' => EventKind::Competition,
    ]);

    $this->get(route('calendar', ['kind' => 'training']))
        ->assertOk()
        ->assertSee('PRS Fundamentals')
        ->assertDontSee('Club PRS');

    $this->get('/matches/'.$competition->slug)
        ->assertRedirect(route('events.show', $competition->slug));

    $this->get(route('events.show', $training))->assertOk()->assertSee('PRS Fundamentals');
});

it('recommends pistol speed sports', function () {
    $slugs = (new DisciplineRecommender)->recommend([
        'firearm' => 'pistol',
        'pace' => 'speed',
        'setting' => 'outdoor',
        'distance' => 'up-close',
        'company' => 'individual',
        'budget' => 'medium',
    ]);

    expect($slugs)->toContain('ipsc-practical')
        ->and($slugs)->toContain('steel-challenge')
        ->and($slugs[0])->toBe('ipsc-practical');
});

it('walks the find your discipline questions', function () {
    Discipline::factory()->create([
        'slug' => 'ipsc-practical',
        'name' => 'IPSC',
        'short_blurb' => 'Practical pistol.',
        'is_published' => true,
    ]);

    Livewire::test(FindYourDiscipline::class)
        ->call('choose', 'firearm', 'pistol')
        ->call('choose', 'pace', 'speed')
        ->call('choose', 'setting', 'outdoor')
        ->call('choose', 'distance', 'up-close')
        ->call('choose', 'company', 'individual')
        ->call('choose', 'budget', 'medium')
        ->assertSee('IPSC');
});

it('records an entry, blocks a full event, and allows withdrawal', function () {
    $event = Event::factory()->create([
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::External,
        'capacity' => 1,
    ]);
    $first = User::factory()->create();
    $second = User::factory()->create();

    Livewire::actingAs($first)->test(EnterEvent::class, ['event' => $event])
        ->call('enter')
        ->assertHasNoErrors();

    expect($event->fresh()->enteredCount())->toBe(1);

    Livewire::actingAs($second)->test(EnterEvent::class, ['event' => $event->fresh()])
        ->call('enter')
        ->assertHasErrors('division');

    Livewire::actingAs($first)->test(EnterEvent::class, ['event' => $event->fresh()])
        ->call('withdraw');

    expect($event->entries()->where('status', EntryStatus::Entered)->count())->toBe(0);
});

it('starts a split paystack charge when the host has an approved subaccount', function () {
    config(['services.paystack.secret_key' => 'sk_test_dummy']);

    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/test',
                'access_code' => 'abc',
                'reference' => 'ignored',
            ],
        ]),
    ]);

    $club = Organisation::factory()->clubPlan()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $club->id,
        'paystack_subaccount_code' => 'ACCT_test123',
    ]);

    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'entry_fee_cents' => 35000,
    ]);
    $shooter = User::factory()->create();

    Livewire::actingAs($shooter)->test(EnterEvent::class, ['event' => $event])
        ->call('enter')
        ->assertRedirect('https://checkout.paystack.com/test');

    $entry = $event->entries()->first();

    expect($entry->status)->toBe(EntryStatus::PendingPayment)
        ->and($entry->payment_status)->toBe(EntryPaymentStatus::Pending)
        ->and($entry->amount_cents)->toBe(35000);

    Http::assertSent(function ($request): bool {
        $body = $request->data();

        return $request->url() === 'https://api.paystack.co/transaction/initialize'
            && ($body['subaccount'] ?? null) === 'ACCT_test123'
            && ($body['transaction_charge'] ?? null) === 0
            && ($body['bearer'] ?? null) === 'subaccount';
    });
});

it('charges the NRL22 member fee when the shooter belongs to a sibling club', function () {
    config(['services.paystack.secret_key' => 'sk_test_dummy']);

    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/member',
                'access_code' => 'member',
                'reference' => 'ignored',
            ],
        ]),
    ]);

    $nrl22 = Organisation::factory()->clubPlan()->create();
    $matchDirector = Organisation::factory()->clubPlan()->create([
        'parent_id' => $nrl22->id,
    ]);
    $memberClub = Organisation::factory()->clubPlan()->create([
        'parent_id' => $nrl22->id,
    ]);
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $matchDirector->id,
        'paystack_subaccount_code' => 'ACCT_memberrate',
    ]);

    $event = Event::factory()->create([
        'host_organisation_id' => $matchDirector->id,
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'entry_fee_cents' => 35000,
        'member_fee_cents' => 30000,
    ]);

    $member = User::factory()->create();
    ClubMember::factory()->create([
        'organisation_id' => $memberClub->id,
        'user_id' => $member->id,
        'status' => ClubMemberStatus::Active,
        'expires_at' => now()->addYear()->toDateString(),
    ]);

    Livewire::actingAs($member)->test(EnterEvent::class, ['event' => $event])
        ->call('enter')
        ->assertRedirect('https://checkout.paystack.com/member');

    expect($event->entries()->first()->amount_cents)->toBe(30000);

    Http::assertSent(fn ($request): bool => ($request->data()['amount'] ?? null) === 30000);
});

it('charges the NRL22 member fee when the shooter joined NRL22 itself, not a sibling club', function () {
    // NRL22 runs its own membership desk on the platform, so a
    // shooter joins NRL22 directly (ClubMember.organisation = NRL22).
    // That has to give the member rate at every Match Director's
    // match, same as joining a sibling club under NRL22 does.
    config(['services.paystack.secret_key' => 'sk_test_dummy']);

    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/federation-member',
                'access_code' => 'federation-member',
                'reference' => 'ignored',
            ],
        ]),
    ]);

    $nrl22 = Organisation::factory()->clubPlan()->create();
    $matchDirector = Organisation::factory()->clubPlan()->create([
        'parent_id' => $nrl22->id,
    ]);
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $matchDirector->id,
        'paystack_subaccount_code' => 'ACCT_federationmember',
    ]);

    $event = Event::factory()->create([
        'host_organisation_id' => $matchDirector->id,
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'entry_fee_cents' => 35000,
        'member_fee_cents' => 30000,
    ]);

    $member = User::factory()->create();
    ClubMember::factory()->create([
        'organisation_id' => $nrl22->id,
        'user_id' => $member->id,
        'status' => ClubMemberStatus::Active,
        'expires_at' => now()->addYear()->toDateString(),
    ]);

    Livewire::actingAs($member)->test(EnterEvent::class, ['event' => $event])
        ->call('enter')
        ->assertRedirect('https://checkout.paystack.com/federation-member');

    expect($event->entries()->first()->amount_cents)->toBe(30000);

    Http::assertSent(fn ($request): bool => ($request->data()['amount'] ?? null) === 30000);
});

it('charges the NRL22 non-member fee when the shooter has no sibling membership', function () {
    config(['services.paystack.secret_key' => 'sk_test_dummy']);

    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/guest',
                'access_code' => 'guest',
                'reference' => 'ignored',
            ],
        ]),
    ]);

    $nrl22 = Organisation::factory()->clubPlan()->create();
    $matchDirector = Organisation::factory()->clubPlan()->create([
        'parent_id' => $nrl22->id,
    ]);
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $matchDirector->id,
        'paystack_subaccount_code' => 'ACCT_guestrate',
    ]);

    $event = Event::factory()->create([
        'host_organisation_id' => $matchDirector->id,
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'entry_fee_cents' => 35000,
        'member_fee_cents' => 30000,
    ]);

    Livewire::actingAs(User::factory()->create())->test(EnterEvent::class, ['event' => $event])
        ->call('enter')
        ->assertRedirect('https://checkout.paystack.com/guest');

    expect($event->entries()->first()->amount_cents)->toBe(35000);

    Http::assertSent(fn ($request): bool => ($request->data()['amount'] ?? null) === 35000);
});

it('charges the per-organisation platform fee as the Paystack transaction_charge', function () {
    config(['services.paystack.secret_key' => 'sk_test_dummy']);

    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/nrl22',
                'access_code' => 'nrl22',
                'reference' => 'ignored',
            ],
        ]),
    ]);

    // NRL22 as the parent sets the R10 fee; the Match Director's
    // organisation inherits it through parent_id, which is the setup
    // the NRL22 Match Director deck promises.
    $nrl22 = Organisation::factory()->clubPlan()->create([
        'entry_platform_fee_cents' => 1000,
    ]);
    $matchDirector = Organisation::factory()->clubPlan()->create([
        'parent_id' => $nrl22->id,
    ]);
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $matchDirector->id,
        'paystack_subaccount_code' => 'ACCT_nrl22md',
    ]);

    $event = Event::factory()->create([
        'host_organisation_id' => $matchDirector->id,
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'entry_fee_cents' => 35000,
    ]);
    $shooter = User::factory()->create();

    Livewire::actingAs($shooter)->test(EnterEvent::class, ['event' => $event])
        ->call('enter')
        ->assertRedirect('https://checkout.paystack.com/nrl22');

    Http::assertSent(function ($request): bool {
        $body = $request->data();

        return $request->url() === 'https://api.paystack.co/transaction/initialize'
            && ($body['subaccount'] ?? null) === 'ACCT_nrl22md'
            && ($body['transaction_charge'] ?? null) === 1000
            && ($body['bearer'] ?? null) === 'subaccount'
            && ($body['metadata']['platform_fee_cents'] ?? null) === 1000;
    });
});

it('refuses a registration after the Match Director\'s entries deadline', function () {
    // MD sets entries_close_at = yesterday. A shooter landing on the
    // match page today must be blocked before any entry row is written
    // and before any Paystack call is attempted. The error message
    // names the deadline so the shooter sees why.
    config(['services.paystack.secret_key' => 'sk_test_dummy']);

    Http::fake();

    $club = Organisation::factory()->clubPlan()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $club->id,
        'paystack_subaccount_code' => 'ACCT_lateentry',
    ]);

    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'entry_fee_cents' => 35000,
        'entries_close_at' => now()->subHours(2),
    ]);

    Livewire::actingAs(User::factory()->create())->test(EnterEvent::class, ['event' => $event])
        ->call('enter')
        ->assertHasErrors('division');

    expect($event->entries()->count())->toBe(0);
    expect($event->openForPlatformEntries())->toBeFalse();
    Http::assertNothingSent();
});

it('shows the Match Director\'s scoring link and WhatsApp group only to a shooter who has entered', function () {
    // Browsers see a bare public match page. Once a shooter is on
    // the entries list (status Entered), the MD's two comms links
    // appear — scoring-app squad sign-up, and the group chat.
    $club = Organisation::factory()->clubPlan()->create();

    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::External,
        'scoring_registration_url' => 'https://scoring.example.com/squad/abc',
        'whatsapp_group_url' => 'https://chat.whatsapp.com/XYZ123',
    ]);

    // Guest on the match page: neither link is visible.
    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertDontSee('https://scoring.example.com/squad/abc', false)
        ->assertDontSee('https://chat.whatsapp.com/XYZ123', false);

    $shooter = User::factory()->create();

    Livewire::actingAs($shooter)->test(EnterEvent::class, ['event' => $event])
        ->call('enter')
        ->assertHasNoErrors();

    // Entered shooter on the match page: both links are visible.
    $this->actingAs($shooter)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('Squad yourself in the scoring app', false)
        ->assertSee('https://scoring.example.com/squad/abc', false)
        ->assertSee('Join the WhatsApp group for this match', false)
        ->assertSee('https://chat.whatsapp.com/XYZ123', false);
});

it('shows the entries deadline on the public match page before and after it has passed', function () {
    $club = Organisation::factory()->clubPlan()->create();

    $open = Event::factory()->confirmed()->create([
        'host_organisation_id' => $club->id,
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => false,
        'entries_close_at' => now()->addDays(3),
    ]);
    $closed = Event::factory()->confirmed()->create([
        'host_organisation_id' => $club->id,
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => false,
        'entries_close_at' => now()->subHours(4),
    ]);

    $this->get(route('events.show', $open))
        ->assertOk()
        ->assertSee('Entries and payment close', false)
        ->assertSee('No late entries.', false);

    $this->get(route('events.show', $closed))
        ->assertOk()
        ->assertSee('Entries closed on', false)
        ->assertSee('No late entries.', false);
});

it('refuses to charge a shooter when the host has no approved subaccount', function () {
    config(['services.paystack.secret_key' => 'sk_test_dummy']);

    Http::fake();

    $club = Organisation::factory()->clubPlan()->create();

    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'status' => EventStatus::EntriesOpen,
        'accepts_platform_entries' => true,
        'entry_collection' => EntryCollection::Paystack,
        'entry_fee_cents' => 35000,
    ]);
    $shooter = User::factory()->create();

    Livewire::actingAs($shooter)->test(EnterEvent::class, ['event' => $event])
        ->call('enter')
        ->assertHasErrors('division');

    expect($event->entries()->count())->toBe(0);
    Http::assertNothingSent();
});

it('ranks linked results by wins then podiums then starts', function () {
    $discipline = Discipline::factory()->create(['is_published' => true, 'name' => 'Steel', 'slug' => 'steel-challenge']);
    $winner = User::factory()->create(['name' => 'Ada Winner']);
    $podium = User::factory()->create(['name' => 'Bea Podium']);
    $event = Event::factory()->confirmed()->create(['starts_at' => now()]);

    EventResult::query()->create([
        'event_id' => $event->id,
        'user_id' => $podium->id,
        'display_name' => $podium->name,
        'discipline_id' => $discipline->id,
        'placing' => 2,
    ]);
    EventResult::query()->create([
        'event_id' => $event->id,
        'user_id' => $winner->id,
        'display_name' => $winner->name,
        'discipline_id' => $discipline->id,
        'placing' => 1,
    ]);
    EventResult::query()->create([
        'event_id' => $event->id,
        'user_id' => null,
        'display_name' => 'Unlinked',
        'discipline_id' => $discipline->id,
        'placing' => 1,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->get(route('disciplines.rankings', $discipline))
        ->assertOk()
        ->assertSee('not a SAPRF')
        ->assertSeeInOrder(['Ada Winner', 'Bea Podium'])
        ->assertDontSee('Unlinked');

    $sql = collect(DB::getQueryLog())->pluck('query')->implode("\n");

    expect($sql)->toContain('"placing"')
        ->and($sql)->not->toMatch('/WHEN placing\b/');
});

it('shows published articles on the feed and hides drafts', function () {
    $partner = User::factory()->create(['is_media_partner' => true, 'name' => 'On Target']);
    Article::query()->create([
        'user_id' => $partner->id,
        'title' => 'Loch Lynne report',
        'excerpt' => 'A Saturday on steel.',
        'body' => 'The squad finished in the wind.',
        'event_kinds' => [EventKind::Competition->value],
        'published_at' => now(),
    ]);
    Article::query()->create([
        'user_id' => $partner->id,
        'title' => 'Secret draft',
        'body' => 'Not ready.',
        'published_at' => null,
    ]);

    $this->get(route('feed'))
        ->assertOk()
        ->assertSee('Loch Lynne report')
        ->assertDontSee('Secret draft');

    $this->get(route('feed', ['kind' => 'training']))
        ->assertOk()
        ->assertDontSee('Loch Lynne report');

    $this->actingAs($partner)->get('/desk')->assertOk();
});
