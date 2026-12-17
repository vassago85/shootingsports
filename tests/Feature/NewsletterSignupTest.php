<?php

use App\Livewire\NewsletterSignup;
use App\Models\NewsletterSubscriber;
use Livewire\Livewire;

it('stores a footer signup with confirmed_at empty', function () {
    Livewire::test(NewsletterSignup::class)
        ->set('email', 'Shooter@Example.com')
        ->call('subscribe')
        ->assertSet('joined', true)
        ->assertHasNoErrors();

    $row = NewsletterSubscriber::query()->first();

    expect($row)->not->toBeNull()
        ->and($row->email)->toBe('shooter@example.com')
        ->and($row->source)->toBe('footer')
        ->and($row->confirmed_at)->toBeNull();
});

it('does not add a second row for the same address', function () {
    NewsletterSubscriber::query()->create([
        'email' => 'shooter@example.com',
        'source' => 'footer',
    ]);

    Livewire::test(NewsletterSignup::class)
        ->set('email', 'shooter@example.com')
        ->call('subscribe')
        ->assertSet('joined', true);

    expect(NewsletterSubscriber::query()->count())->toBe(1);
});

it('rejects an address that is not an email', function () {
    Livewire::test(NewsletterSignup::class)
        ->set('email', 'not-an-email')
        ->call('subscribe')
        ->assertHasErrors(['email']);

    expect(NewsletterSubscriber::query()->count())->toBe(0);
});

it('ignores a signup that fills the honeypot', function () {
    Livewire::test(NewsletterSignup::class)
        ->set('email', 'bot@example.com')
        ->set('company_website', 'https://spam.test')
        ->call('subscribe')
        ->assertSet('joined', true);

    expect(NewsletterSubscriber::query()->count())->toBe(0);
});
