<?php

namespace App\Services\Paystack;

use Illuminate\Support\Facades\Cache;

/**
 * Cached ZAR bank list for the payout-account form.
 *
 * The Paystack `/bank` endpoint is paged and does two round-trips per
 * fetch (all banks + verification-enabled banks). The list changes
 * rarely, so a 24-hour cache keeps the Filament form rendering fast
 * and keeps the admin usable when Paystack is slow or briefly down.
 *
 * When the live fetch fails (no secret key in local, Paystack
 * timeout, HTTP error), the directory falls back to the last cached
 * value if there is one, otherwise an empty list. The form handles
 * the empty case by showing a helpful notice instead of a broken
 * select.
 */
class BankDirectory
{
    private const CACHE_KEY = 'paystack:banks:zar:v1';

    public function __construct(private readonly PaystackClient $client) {}

    /**
     * @return list<array{name: string, code: string, enabled_for_verification: bool, supported_types: list<string>}>
     */
    public function all(): array
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached)) {
            return $cached;
        }

        try {
            $banks = $this->client->listBanks();
        } catch (\Throwable $e) {
            report($e);

            return [];
        }

        Cache::put(self::CACHE_KEY, $banks, now()->addHours(24));

        return $banks;
    }

    /**
     * Form-ready options keyed by bank code.
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        $options = [];

        foreach ($this->all() as $bank) {
            $label = $bank['name'];

            if (! $bank['enabled_for_verification']) {
                $label .= ' (verification unavailable)';
            }

            $options[$bank['code']] = $label;
        }

        return $options;
    }

    /**
     * Look up a bank by its Paystack code. Returns null when the code
     * is unknown or the live fetch is empty.
     *
     * @return array{name: string, code: string, enabled_for_verification: bool, supported_types: list<string>}|null
     */
    public function find(string $code): ?array
    {
        foreach ($this->all() as $bank) {
            if ($bank['code'] === $code) {
                return $bank;
            }
        }

        return null;
    }

    /**
     * Drop the cache. Call after a Paystack dashboard change that
     * adds or removes a bank so the next form render is fresh.
     */
    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
