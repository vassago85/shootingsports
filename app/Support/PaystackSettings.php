<?php

namespace App\Support;

use App\Models\Setting;
use App\Services\Paystack\PaystackClient;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Paystack keys, Pro plan codes, the test-mode switch and the Pro sales
 * switch: admin settings override .env.
 *
 * Paystack issues separate test and live keys, and plans created with
 * one set don't exist for the other, so each mode keeps its own keys and
 * plan codes. The test-mode switch picks which set is applied to
 * services.paystack.*. Secrets are stored encrypted; leave them blank on
 * save to keep the current value.
 */
final class PaystackSettings
{
    /**
     * @var list<string>
     */
    public const array MODES = ['test', 'live'];

    /**
     * @var list<string>
     */
    private const array SLOT_FIELDS = ['public_key', 'secret_key', 'plan_monthly', 'plan_annual'];

    /**
     * @var list<string>
     */
    private const array SECRETS = ['secret_key', 'webhook_secret'];

    /**
     * @return array<string, string|bool|null>
     */
    public static function details(): array
    {
        $details = [
            'test_mode' => self::testMode(),
            'webhook_secret' => self::secret('paystack.webhook_secret', self::envString('services.paystack.webhook_secret')),
            'pro_sales_open' => self::proSalesOpen(),
        ];

        foreach (self::MODES as $mode) {
            foreach (self::slot($mode) as $field => $value) {
                $details["{$mode}_{$field}"] = $value;
            }
        }

        return $details;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function save(array $data): void
    {
        $fields = ['webhook_secret'];

        foreach (self::MODES as $mode) {
            foreach (self::SLOT_FIELDS as $field) {
                $fields[] = "{$mode}_{$field}";
            }
        }

        foreach ($fields as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = trim((string) $data[$key]);

            if (self::isSecret($key)) {
                if ($value === '') {
                    continue;
                }

                $value = Crypt::encryptString($value);
            }

            Setting::put("paystack.{$key}", $value !== '' ? $value : null);
        }

        foreach (['test_mode', 'pro_sales_open'] as $switch) {
            if (array_key_exists($switch, $data)) {
                Setting::put("paystack.{$switch}", $data[$switch] ? '1' : '0');
            }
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

        $active = self::slot(self::activeMode());

        config([
            'services.paystack.public_key' => $active['public_key'],
            'services.paystack.secret_key' => $active['secret_key'],
            'services.paystack.webhook_secret' => self::secret('paystack.webhook_secret', self::envString('services.paystack.webhook_secret')),
            'services.paystack.plan_codes.monthly' => $active['plan_monthly'],
            'services.paystack.plan_codes.annual' => $active['plan_annual'],
            'services.paystack.test_mode' => self::testMode(),
            'plans.pro_enabled' => self::proSalesOpen(),
        ]);
    }

    /**
     * Read from the applied config so it stays a cheap check on every
     * payment screen.
     */
    public static function isTestMode(): bool
    {
        return (bool) config('services.paystack.test_mode', false);
    }

    public static function activeMode(): string
    {
        return self::testMode() ? 'test' : 'live';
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
     * Find or create the Pro plans on the active Paystack account for
     * every priced cycle in config/plans.php, and store their codes for
     * the active mode. Uses the same plan names as `paystack:setup-plans`,
     * so the two never create duplicates of each other.
     *
     * @return array<string, string> cycle => PLN_ code
     */
    public static function createProPlans(PaystackClient $paystack): array
    {
        $mode = self::activeMode();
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
            Setting::put("paystack.{$mode}_plan_{$cycle}", $codes[$cycle]);
        }

        self::apply();

        return $codes;
    }

    private static function testMode(): bool
    {
        $stored = Setting::get('paystack.test_mode');

        return $stored === null ? self::envMode() === 'test' : $stored === '1';
    }

    private static function proSalesOpen(): bool
    {
        $stored = Setting::get('paystack.pro_sales_open');

        return $stored === null ? (bool) config('plans.pro_enabled') : $stored === '1';
    }

    /**
     * Keys and plan codes for one mode. Anything not saved in admin falls
     * back to .env, but only for the mode the .env secret key belongs to.
     *
     * @return array{public_key: ?string, secret_key: ?string, plan_monthly: ?string, plan_annual: ?string}
     */
    private static function slot(string $mode): array
    {
        $fromEnv = self::envMode() === $mode;
        $env = static fn (string $key): ?string => $fromEnv ? self::envString($key) : null;

        return [
            'public_key' => Setting::get("paystack.{$mode}_public_key", $env('services.paystack.public_key')),
            'secret_key' => self::secret("paystack.{$mode}_secret_key", $env('services.paystack.secret_key')),
            'plan_monthly' => Setting::get("paystack.{$mode}_plan_monthly", $env('services.paystack.plan_codes.monthly')),
            'plan_annual' => Setting::get("paystack.{$mode}_plan_annual", $env('services.paystack.plan_codes.annual')),
        ];
    }

    /**
     * The mode the .env secret key belongs to. An unprefixed or missing
     * key counts as test, the safe default.
     */
    private static function envMode(): string
    {
        return self::mode(self::envString('services.paystack.secret_key')) ?? 'test';
    }

    /**
     * The .env value as loaded by config/services.php. The first read
     * snapshots every Paystack value, because apply() overwrites them.
     */
    private static function envString(string $key): ?string
    {
        $snapshot = config('services.paystack_env');

        if (! is_array($snapshot)) {
            $snapshot = [];

            foreach (['public_key', 'secret_key', 'webhook_secret', 'plan_codes.monthly', 'plan_codes.annual'] as $field) {
                $value = config("services.paystack.{$field}");
                $snapshot["services.paystack.{$field}"] = filled($value) ? (string) $value : null;
            }

            config(['services.paystack_env' => $snapshot]);
        }

        return $snapshot[$key] ?? null;
    }

    private static function isSecret(string $key): bool
    {
        foreach (self::SECRETS as $secret) {
            if (str_ends_with($key, $secret)) {
                return true;
            }
        }

        return false;
    }

    private static function secret(string $settingKey, ?string $fallback): ?string
    {
        $stored = Setting::get($settingKey);

        if (blank($stored)) {
            return $fallback;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return $stored;
        }
    }
}
