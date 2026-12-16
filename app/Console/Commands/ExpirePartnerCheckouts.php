<?php

namespace App\Console\Commands;

use App\Enums\PartnerCheckoutStatus;
use App\Jobs\NotifyPartnerOfCheckout;
use App\Models\PartnerCheckout;
use App\Services\Partners\RecordPartnerCheckoutPayment;
use App\Services\Paystack\PaystackClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Walks every `pending` partner checkout older than 24 hours.
 *
 * Does one last `verifyTransaction()` on Paystack per row that already
 * has a `paystack_reference` — if the member actually did pay at the
 * last second, we settle instead of expiring. Rows without a Paystack
 * reference (the member never pressed Pay) go straight to expired.
 *
 * Scheduled hourly. Safe to run manually any time; already-settled
 * rows are not revisited because the query filters to Pending only.
 */
class ExpirePartnerCheckouts extends Command
{
    /** @var string */
    protected $signature = 'partners:expire-checkouts {--hours=24 : Age in hours above which pending checkouts expire}';

    /** @var string */
    protected $description = 'Expire stale partner checkouts, verifying with Paystack once more as a safety net.';

    public function __construct(
        private readonly PaystackClient $paystack,
        private readonly RecordPartnerCheckoutPayment $settler,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours);

        $expired = 0;
        $settled = 0;

        PartnerCheckout::query()
            ->where('status', PartnerCheckoutStatus::Pending)
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(200, function ($checkouts) use (&$expired, &$settled): void {
                foreach ($checkouts as $checkout) {
                    if (! $checkout instanceof PartnerCheckout) {
                        continue;
                    }

                    if ($this->attemptLastVerify($checkout)) {
                        $settled++;

                        continue;
                    }

                    $checkout->forceFill([
                        'status' => PartnerCheckoutStatus::Expired,
                    ])->save();

                    // Tell the partner the row is gone so they can
                    // reconcile without waiting on a poll. Uses the
                    // same signing recipe and retry schedule as paid.
                    NotifyPartnerOfCheckout::dispatch(
                        $checkout->id,
                        NotifyPartnerOfCheckout::EventExpired,
                    );

                    $expired++;
                }
            });

        $this->info(sprintf('Expired %d, settled %d.', $expired, $settled));

        return self::SUCCESS;
    }

    private function attemptLastVerify(PartnerCheckout $checkout): bool
    {
        if ($checkout->paystack_reference === null) {
            return false;
        }

        try {
            $verified = $this->paystack->verifyTransaction($checkout->paystack_reference);
        } catch (\Throwable $e) {
            Log::warning('partners:expire-checkouts: verify failed', [
                'checkout_id' => $checkout->id,
                'reference' => $checkout->paystack_reference,
                'message' => $e->getMessage(),
            ]);

            return false;
        }

        if (($verified['status'] ?? '') !== 'success') {
            return false;
        }

        $settled = $this->settler->apply($verified);

        return $settled instanceof PartnerCheckout && $settled->isPaid();
    }
}
