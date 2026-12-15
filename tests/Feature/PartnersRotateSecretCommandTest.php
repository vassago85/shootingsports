<?php

use App\Models\PartnerSite;
use Symfony\Component\Console\Command\Command;

it('rotates the signing secret and leaves the webhook secret untouched', function () {
    $partner = PartnerSite::factory()->create();

    $originalSigning = (string) $partner->signing_secret;
    $originalWebhook = (string) $partner->webhook_secret;

    $this->artisan('partners:rotate-secret', [
        'key' => $partner->key_id,
        'type' => 'signing',
    ])
        ->expectsOutputToContain('Signing secret rotated')
        ->assertSuccessful();

    $partner->refresh();

    expect((string) $partner->signing_secret)->not->toBe($originalSigning)
        ->and(strlen((string) $partner->signing_secret))->toBe(64)
        ->and((string) $partner->webhook_secret)->toBe($originalWebhook);
});

it('rotates the webhook secret and leaves the signing secret untouched', function () {
    $partner = PartnerSite::factory()->create();

    $originalSigning = (string) $partner->signing_secret;
    $originalWebhook = (string) $partner->webhook_secret;

    $this->artisan('partners:rotate-secret', [
        'key' => $partner->key_id,
        'type' => 'webhook',
    ])
        ->expectsOutputToContain('Webhook secret rotated')
        ->assertSuccessful();

    $partner->refresh();

    expect((string) $partner->webhook_secret)->not->toBe($originalWebhook)
        ->and(strlen((string) $partner->webhook_secret))->toBe(64)
        ->and((string) $partner->signing_secret)->toBe($originalSigning);
});

it('fails for an unknown key_id', function () {
    $this->artisan('partners:rotate-secret', [
        'key' => 'psk_doesnotexist',
        'type' => 'signing',
    ])
        ->expectsOutputToContain('No partner site found')
        ->assertFailed();
});

it('refuses an unknown type argument', function () {
    $partner = PartnerSite::factory()->create();

    $this->artisan('partners:rotate-secret', [
        'key' => $partner->key_id,
        'type' => 'both',
    ])
        ->expectsOutputToContain('type must be either "signing" or "webhook".')
        ->assertExitCode(Command::INVALID);
});
