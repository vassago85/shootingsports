<?php

namespace App\Console\Commands;

use App\Models\PartnerSite;
use Illuminate\Console\Command;

/**
 * Rotate one of a partner's secrets from the command line.
 *
 *   php artisan partners:rotate-secret psk_abc123... signing
 *   php artisan partners:rotate-secret psk_abc123... webhook
 *
 * `signing` invalidates the partner → us HMAC immediately (every
 * subsequent API call fails `bad_signature` until the partner pastes
 * the new value into its Site Settings).
 *
 * `webhook` invalidates the us → partner HMAC immediately (the
 * partner's webhook verifier will reject our notifications until it
 * has the new value). Queued NotifyPartnerOfCheckout jobs still in
 * flight will sign with the NEW secret on their next attempt.
 */
class RotatePartnerSecret extends Command
{
    /** @var string */
    protected $signature = 'partners:rotate-secret
        {key : key_id of the partner site (the psk_... value)}
        {type : Which secret to rotate: signing or webhook}';

    /** @var string */
    protected $description = 'Rotate a partner site\'s signing or webhook secret and print the new value once.';

    public function handle(): int
    {
        $keyId = (string) $this->argument('key');
        $type = (string) $this->argument('type');

        if (! in_array($type, ['signing', 'webhook'], true)) {
            $this->error('type must be either "signing" or "webhook".');

            return self::INVALID;
        }

        /** @var PartnerSite|null $partner */
        $partner = PartnerSite::query()->where('key_id', $keyId)->first();

        if (! $partner instanceof PartnerSite) {
            $this->error(sprintf('No partner site found with key "%s".', $keyId));

            return self::FAILURE;
        }

        $column = $type === 'signing' ? 'signing_secret' : 'webhook_secret';
        $new = PartnerSite::generateSecret();

        $partner->forceFill([$column => $new])->save();

        $this->newLine();
        $this->info(sprintf('%s secret rotated for %s.', ucfirst($type), $partner->name));
        $this->newLine();
        $this->line('New value (copy now — only printed once):');
        $this->newLine();
        $this->line($new);
        $this->newLine();

        if ($type === 'signing') {
            $this->warn('All in-flight requests from this partner will now fail bad_signature until the partner pastes this value into its Site Settings.');
        } else {
            $this->warn('Our outbound checkout.paid notifications will be signed with the new secret from the next attempt. Have the partner update its webhook verifier before then.');
        }

        return self::SUCCESS;
    }
}
