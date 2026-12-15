<?php

use App\Models\Organisation;
use App\Models\OrganisationPayoutAccount;
use App\Models\PartnerSite;
use Symfony\Component\Console\Command\Command;

it('registers a partner site and surfaces the generated credentials', function () {
    $organisation = Organisation::factory()->create(['slug' => 'pretoria-rpc']);
    OrganisationPayoutAccount::factory()->active()->create(['organisation_id' => $organisation->id]);

    $this->artisan('partners:register', [
        'name' => 'Pretoria Rifle & Pistol Club',
        'organisation' => 'pretoria-rpc',
        'webhook-url' => 'https://pretoriaprc.co.za/webhooks/shootingsports',
    ])
        ->expectsOutputToContain('Signing secret')
        ->expectsOutputToContain('Webhook secret')
        ->expectsOutputToContain('pretoriaprc.co.za')
        ->assertSuccessful();

    $partner = PartnerSite::query()->firstOrFail();

    expect($partner->organisation_id)->toBe($organisation->id)
        ->and($partner->name)->toBe('Pretoria Rifle & Pistol Club')
        ->and($partner->allowed_return_host)->toBe('pretoriaprc.co.za')
        ->and($partner->active)->toBeTrue()
        ->and($partner->key_id)->toStartWith('psk_')
        ->and(strlen((string) $partner->signing_secret))->toBe(64)
        ->and(strlen((string) $partner->webhook_secret))->toBe(64);
});

it('accepts a custom allowed-host override', function () {
    $organisation = Organisation::factory()->create(['slug' => 'another-club']);
    OrganisationPayoutAccount::factory()->active()->create(['organisation_id' => $organisation->id]);

    $this->artisan('partners:register', [
        'name' => 'Another Club',
        'organisation' => 'another-club',
        'webhook-url' => 'https://api.another.co.za/hooks/ss',
        '--allowed-host' => 'www.another.co.za',
    ])->assertSuccessful();

    expect(PartnerSite::query()->firstOrFail()->allowed_return_host)->toBe('www.another.co.za');
});

it('creates the partner inactive when --inactive is passed', function () {
    $organisation = Organisation::factory()->create(['slug' => 'draft-club']);
    OrganisationPayoutAccount::factory()->active()->create(['organisation_id' => $organisation->id]);

    $this->artisan('partners:register', [
        'name' => 'Draft Club',
        'organisation' => 'draft-club',
        'webhook-url' => 'https://draft.example.test/webhook',
        '--inactive' => true,
    ])->assertSuccessful();

    expect(PartnerSite::query()->firstOrFail()->active)->toBeFalse();
});

it('fails loudly when the organisation slug does not exist', function () {
    $this->artisan('partners:register', [
        'name' => 'Nobody',
        'organisation' => 'does-not-exist',
        'webhook-url' => 'https://example.test/hook',
    ])
        ->expectsOutputToContain('No organisation found')
        ->assertFailed();

    expect(PartnerSite::count())->toBe(0);
});

it('warns but still registers when the payee has no active payout account', function () {
    Organisation::factory()->create(['slug' => 'no-payout']);

    $this->artisan('partners:register', [
        'name' => 'No Payout',
        'organisation' => 'no-payout',
        'webhook-url' => 'https://example.test/hook',
    ])
        ->expectsOutputToContain('does not have an Active payout account')
        ->assertSuccessful();

    expect(PartnerSite::count())->toBe(1);
});

it('refuses a non-http webhook URL', function () {
    Organisation::factory()->create(['slug' => 'any-club']);

    $this->artisan('partners:register', [
        'name' => 'Any Club',
        'organisation' => 'any-club',
        'webhook-url' => 'ftp://example.test/hook',
    ])
        ->expectsOutputToContain('webhook-url must be an http(s) URL.')
        ->assertExitCode(Command::INVALID);

    expect(PartnerSite::count())->toBe(0);
});
