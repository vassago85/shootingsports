<?php

use App\Enums\EnquiryType;
use App\Enums\Plan;
use App\Livewire\Settings\Account;
use App\Livewire\Upgrade;
use App\Livewire\UpgradePrompt;
use App\Models\Enquiry;
use App\Models\User;
use App\Services\StartProTrial;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    config(['plans.pro_enabled' => false]);
});

it('hides Pro sales on signup and the upgrade page', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertDontSee('30-day Pro trial');

    $user = User::factory()->create(['plan' => Plan::Free, 'plan_expires_at' => null]);

    Livewire::actingAs($user)
        ->test(Upgrade::class)
        ->assertSee('Pro is coming')
        ->assertSee('Join the waitlist')
        ->assertDontSee('Start my 30-day trial')
        ->assertDontSee('Continue to secure checkout')
        ->call('startTrial')
        ->call('checkout');

    expect($user->fresh()->isOnTrial())->toBeFalse()
        ->and(StartProTrial::for($user->fresh()))->toBeFalse();
});

it('puts a Free shooter on the waitlist once from the upgrade page', function () {
    $user = User::factory()->create(['plan' => Plan::Free]);

    Livewire::actingAs($user)
        ->test(Upgrade::class)
        ->call('joinWaitlist')
        ->call('joinWaitlist')
        ->assertSee('You are on the waitlist.')
        ->assertDontSee('wire:click="joinWaitlist"', false);

    expect(Enquiry::query()->where('type', EnquiryType::ProWaitlist->value)->where('user_id', $user->id)->count())->toBe(1);
});

it('tells a Pro shooter they are on Pro instead of offering the waitlist', function () {
    $pro = User::factory()->pro()->create();

    Livewire::actingAs($pro)
        ->test(Upgrade::class)
        ->assertSee("You're on Pro", false)
        ->assertDontSee('Pro is coming')
        ->assertDontSee('Join the waitlist')
        ->call('joinWaitlist');

    expect(Enquiry::query()->where('user_id', $pro->id)->exists())->toBeFalse();
});

it('explains a free limit without a buy button', function () {
    $user = User::factory()->create(['plan' => Plan::Free]);

    Livewire::actingAs($user)
        ->test(UpgradePrompt::class)
        ->dispatch('open-upgrade-prompt', trigger: 'follow_limit')
        ->assertSee('Pro is coming')
        ->assertSee('Join the waitlist')
        ->assertDontSee('Go Pro now')
        ->assertDontSee('Notify me when Pro launches')
        ->assertDontSee('R45');
});

it('shows a plain plan status on the settings page', function (Closure $makeUser, ?string $status, string $button) {
    $component = Livewire::actingAs($makeUser())->test(Account::class);

    if ($status !== null) {
        $component->assertSee($status);
    }

    $component->assertDontSee('comp / manual')->assertSee($button);
})->with([
    'free shooter' => [fn () => User::factory()->create(), null, 'Join the waitlist'],
    'complimentary Pro' => [fn () => User::factory()->pro()->create(), 'Active', 'Your Pro features'],
]);
