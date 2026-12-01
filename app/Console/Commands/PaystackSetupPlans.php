<?php

namespace App\Console\Commands;

use App\Services\Paystack\PaystackClient;
use Illuminate\Console\Command;

/**
 * One-shot setup: create (or verify) the Pro and Club subscription
 * plans on the currently configured Paystack account and print the
 * PLN_ codes for the operator to paste into the server .env.
 *
 * Idempotent — reruns are safe. The command looks each plan up by
 * name before creating so re-running won't spawn duplicates in the
 * Paystack dashboard. Values come from config/plans.php (shooter Pro)
 * and config/club-plans.php (club) so the display and the charged
 * amount can never disagree.
 *
 * Any cycle whose `amount_cents` is null is skipped — the commercial
 * model currently ships Pro and Club as monthly only, so the annual
 * plans are created only if an annual rand amount is set.
 *
 * Usage on the server:
 *   docker exec shootingsports-app php artisan paystack:setup-plans
 *   # copy the printed PLN_ codes into .env, then:
 *   docker exec shootingsports-app php artisan config:cache
 */
class PaystackSetupPlans extends Command
{
    protected $signature = 'paystack:setup-plans';

    protected $description = 'Idempotently create the Pro and Club Paystack plans and print their codes.';

    public function handle(PaystackClient $paystack): int
    {
        if (blank(config('services.paystack.secret_key'))) {
            $this->error('PAYSTACK_SECRET_KEY is not set. Add it to .env and rerun.');

            return self::FAILURE;
        }

        $this->line('Currency: '.config('services.paystack.currency', 'ZAR'));
        $this->newLine();

        $results = [];

        $results = array_merge($results, $this->createPlansFor(
            paystack: $paystack,
            label: 'Shooter Pro',
            configKey: 'plans.pricing',
            planName: 'Shooting Sports Pro',
            envPrefix: 'PAYSTACK_PLAN',
        ));

        $results = array_merge($results, $this->createPlansFor(
            paystack: $paystack,
            label: 'Club subscription',
            configKey: 'club-plans.pricing',
            planName: 'Shooting Sports Club',
            envPrefix: 'PAYSTACK_CLUB_PLAN',
        ));

        if ($results === []) {
            $this->warn('No plans had a usable amount_cents. Fill in config/plans.php or config/club-plans.php pricing and rerun.');

            return self::FAILURE;
        }

        $this->line('Add these to your server .env:');
        $this->newLine();
        foreach ($results as $line) {
            $this->line($line);
        }
        $this->newLine();
        $this->line('Then: php artisan config:cache');

        return self::SUCCESS;
    }

    /**
     * @return array<int, string> ENV lines for the plan codes actually created
     */
    private function createPlansFor(PaystackClient $paystack, string $label, string $configKey, string $planName, string $envPrefix): array
    {
        $this->line("--- {$label} ---");
        $lines = [];

        foreach (['annual' => 'annually', 'monthly' => 'monthly'] as $cycle => $interval) {
            $amount = config("{$configKey}.{$cycle}.amount_cents");

            if (! is_int($amount) || $amount <= 0) {
                $this->line(ucfirst($cycle).': unpriced — skipping.');

                continue;
            }

            $this->line(ucfirst($cycle)." : {$amount} cents (".($amount / 100).' per '.($cycle === 'annual' ? 'year' : 'month').')');

            try {
                $plan = $paystack->createPlan(
                    name: "{$planName} (".ucfirst($cycle).')',
                    interval: $interval,
                    amountCents: $amount,
                );
            } catch (\Throwable $e) {
                $this->error("Paystack call failed for {$label} {$cycle}: ".$e->getMessage());

                continue;
            }

            $this->info(($plan['created'] ? 'Created' : 'Reused')." {$cycle} plan: ".$plan['plan_code']);
            $lines[] = $envPrefix.'_'.strtoupper($cycle).'='.$plan['plan_code'];
        }

        $this->newLine();

        return $lines;
    }
}
