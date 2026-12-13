<?php

namespace App\Support;

use App\Models\Setting;
use App\Services\Paystack\PaystackClient;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Paystack keys, Pro plan codes and the Pro sales switch: admin settings
 * override .env. Secrets are stored encrypted; leave them blank on save
 * to keep the current value.
 */
final class PaystackSettings
{
    /**
     * @var list<string>
     */
    private const array SECRETS = ['secret_key', 'webhook_secret'];

    /**
     * @return array{public_key: ?string, secret_key: ?string, webhook_secret: ?string, plan_monthly: ?string, plan_annual: ?string, pro_sales_open: bool}
     */
    public static function details(): array
    {
        $salesOpen = Setting::get('paystack.pro_sales_open');

        return [
            'public_key' => Setting::get('paystack.public_key', self::configString('services.paystack.public_key')),
            'secret_key' => self::secret('secret_key', 'services.paystack.secret_key'),
            'webhook_secret' => self::secret('webhook_secret', 'services.paystack.webhook_secret'),
            'plan_monthly' => Setting::get('paystack.plan_monthly', self::configString('services.paystack.plan_codes.monthly')),
            'plan_annual' => Setting::get('paystack.plan_annual', self::configString('services.paystack.plan_codes.annual')),
            'pro_sales_open' => $salesOpen === null ? (bool) config('plans.pro_enabled') : $salesOpen === '1',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function save(array $data): void
    {
        foreach (['public_key', 'secret_key', 'webhook_secret', 'plan_monthly', 'plan_annual'] as $key) {
            $value = trim((string) ($data[$key] ?? ''));

            if (in_array($key, self::SECRETS, true)) {
                if ($value === '') {
                    continue;
                }

                $value = Crypt::encryptString($value);
            }

            Setting::put("paystack.{$key}", $value !== '' ? $value : null);
        }

        if (array_key_exists('pro_sales_open', $data)) {
            Setting::put('paystack.pro_sales_open', $data['pro_sales_open'] ? '1' : '0');
        }

        self::apply();
    }

    public static function apply(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }
        } catch (Throwable) {
            return;
        }

        $settings = self::details();

        config([
            'services.paystack.public_key' => $settings['public_key'] ?: null,
            'services.paystack.secret_key' => $settings['secret_key'] ?: null,
            'services.paystack.webhook_secret' => $settings['webhook_secret'] ?: null,
            'services.paystack.plan_codes.monthly' => $settings['plan_monthly'] ?: null,
            'services.paystack.plan_codes.annual' => $settings['plan_annual'] ?: null,
            'plans.pro_enabled' => $settings['pro_sales_open'],
        ]);
    }

    /**
     * "test", "live" or null, read from the key prefix (pk_test_, sk_live_ and so on).
     */
    public static function mode(?string $key): ?string
    {
        return match (true) {
            blank($key) => null,
            str_contains((string) $key, '_test_') => 'test',
            str_contains((string) $key, '_live_') => 'live',
            default => null,
        };
    }

    /**
     * Find or create the Pro plans on the connected Paystack account for
     * every priced cycle in config/plans.php, and store their codes.
     * Uses the same plan names as `paystack:setup-plans`, so the two
     * never create duplicates of each other.
     *
     * @return array<string, string> cycle => PLN_ code
     */
    public static function createProPlans(PaystackClient $paystack): array
    {
        $codes = [];

        foreach (['annual' => 'annually', 'monthly' => 'monthly'] as $cycle => $interval) {
            $amount = config("plans.pricing.{$cycle}.amount_cents");

            if (! is_int($amount) || $amount <= 0) {
                continue;
            }

            $plan = $paystack->createPlan(
                name: 'Shooting Sports Pro ('.ucfirst($cycle).')',
                interval: $interval,
                amountCents: $amount,
            );

            $codes[$cycle] = (string) $plan['plan_code'];
            Setting::put("paystack.plan_{$cycle}", $codes[$cycle]);
        }

        self::apply();

        return $codes;
    }

    private static function secret(string $key, string $configKey): ?string
    {
        $stored = Setting::get("paystack.{$key}");

        if (blank($stored)) {
            return self::configString($configKey);
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return $stored;
        }
    }

    private static function configString(string $key): ?string
    {
        $value = config($key);

        return filled($value) ? (string) $value : null;
    }
}
