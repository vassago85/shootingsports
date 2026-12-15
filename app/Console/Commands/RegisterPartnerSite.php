<?php

namespace App\Console\Commands;

use App\Models\Organisation;
use App\Models\PartnerSite;
use Illuminate\Console\Command;

/**
 * Onboard a new partner site from the command line.
 *
 * Mirrors what Filament's CreatePartnerSite page does, but reachable
 * from a deploy shell: lets an operator stand up a second, third,
 * etc. partner without clicking through the admin panel. The three
 * generated credentials are printed ONCE — the signing_secret and
 * webhook_secret are encrypted at rest, so after this call the only
 * other place they can be read is Filament's reveal action.
 *
 * Example:
 *   php artisan partners:register \
 *       "Pretoria Rifle & Pistol Club" \
 *       pretoria-rifle-and-pistol-club \
 *       https://pretoriaprc.co.za/webhooks/shootingsports
 */
class RegisterPartnerSite extends Command
{
    /** @var string */
    protected $signature = 'partners:register
        {name : Display name of the partner site}
        {organisation : Slug of the default payee organisation on Shooting Sports}
        {webhook-url : HTTPS URL we POST checkout.paid notifications to}
        {--allowed-host= : Return-URL host the partner may hand us (defaults to the webhook URL host)}
        {--inactive : Create the row but leave `active` off until the partner is ready}';

    /** @var string */
    protected $description = 'Register a new partner site and print its credentials once.';

    public function handle(): int
    {
        $name = (string) $this->argument('name');
        $slug = (string) $this->argument('organisation');
        $webhookUrl = (string) $this->argument('webhook-url');

        if (! str_starts_with($webhookUrl, 'https://') && ! str_starts_with($webhookUrl, 'http://')) {
            $this->error('webhook-url must be an http(s) URL.');

            return self::INVALID;
        }

        $parsedHost = parse_url($webhookUrl, PHP_URL_HOST);
        $allowedHost = (string) ($this->option('allowed-host') ?: $parsedHost);

        if ($allowedHost === '') {
            $this->error('Could not derive the allowed return host. Pass --allowed-host= explicitly.');

            return self::INVALID;
        }

        /** @var Organisation|null $organisation */
        $organisation = Organisation::query()->where('slug', $slug)->first();

        if (! $organisation instanceof Organisation) {
            $this->error(sprintf('No organisation found with slug "%s". Create it on Shooting Sports first.', $slug));

            return self::FAILURE;
        }

        $organisation->loadMissing('payoutAccount');

        if ($organisation->payoutAccount === null || ! $organisation->payoutAccount->acceptsOnlinePayments()) {
            // Not a hard abort — the operator may be registering the
            // partner before the Paystack subaccount is approved, and
            // the API itself returns payee_not_ready in that state.
            // But flag it loudly so nobody ships keys to a partner
            // whose payouts will not yet work.
            $this->warn(sprintf(
                'Organisation "%s" does not have an Active payout account yet. The create-checkout endpoint will return payee_not_ready until that is fixed.',
                $organisation->name,
            ));
        }

        $keyId = PartnerSite::generateKeyId();
        $signingSecret = PartnerSite::generateSecret();
        $webhookSecret = PartnerSite::generateSecret();

        $partner = PartnerSite::query()->create([
            'name' => $name,
            'organisation_id' => $organisation->id,
            'key_id' => $keyId,
            'signing_secret' => $signingSecret,
            'webhook_secret' => $webhookSecret,
            'webhook_url' => $webhookUrl,
            'allowed_return_host' => $allowedHost,
            'active' => ! $this->option('inactive'),
        ]);

        $this->newLine();
        $this->info(sprintf('Partner site #%d registered for %s.', $partner->id, $organisation->name));
        $this->newLine();
        $this->line('Copy these into the partner\'s Site Settings now — the secrets are only printed once:');
        $this->newLine();
        $this->table(
            ['Credential', 'Value'],
            [
                ['Key ID', $keyId],
                ['Signing secret', $signingSecret],
                ['Webhook secret', $webhookSecret],
                ['Webhook URL (ours → partner)', $webhookUrl],
                ['Allowed return host', $allowedHost],
                ['Active', $partner->active ? 'yes' : 'no (toggle in Filament when ready)'],
            ],
        );
        $this->newLine();
        $this->line('Secrets live in the DB encrypted; reveal them from Filament → Partner sites → Edit if needed, or rotate with `php artisan partners:rotate-secret '.$keyId.' signing`.');

        return self::SUCCESS;
    }
}
