<?php

namespace App\Models;

use App\Enums\PartnerCheckoutPurpose;
use App\Enums\PartnerCheckoutStatus;
use Database\Factories\PartnerCheckoutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Fillable([
    'partner_site_id', 'payee_organisation_id', 'subaccount_code',
    'partner_reference', 'purpose', 'amount_cents', 'currency',
    'email', 'customer_name', 'return_url', 'description',
    'public_token', 'paystack_reference',
    'status', 'paid_at', 'paystack_payload',
    'notified_at', 'notify_attempts', 'last_notify_error',
])]
class PartnerCheckout extends Model
{
    /** @use HasFactory<PartnerCheckoutFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'pending',
        'currency' => 'ZAR',
        'notify_attempts' => 0,
    ];

    protected function casts(): array
    {
        return [
            'purpose' => PartnerCheckoutPurpose::class,
            'status' => PartnerCheckoutStatus::class,
            'amount_cents' => 'integer',
            'notify_attempts' => 'integer',
            'paid_at' => 'datetime',
            'notified_at' => 'datetime',
            'paystack_payload' => 'array',
        ];
    }

    public function partnerSite(): BelongsTo
    {
        return $this->belongsTo(PartnerSite::class);
    }

    public function payeeOrganisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'payee_organisation_id');
    }

    /**
     * 40 random characters, lowercase + digits. Not the partner's
     * reference — that's enumerable and would let scrapers walk every
     * pay page by brute-forcing yesterday's dates.
     */
    public static function generatePublicToken(): string
    {
        return Str::lower(Str::random(40));
    }

    /**
     * Reference prefix that makes it obvious in the Paystack dashboard
     * which integration a transaction came from. `ssp_` = Shooting
     * Sports Partner. The suffix is 24 lowercase chars + digits.
     */
    public static function generatePaystackReference(): string
    {
        return 'ssp_'.Str::lower(Str::random(24));
    }

    public function payUrl(): string
    {
        return route('pay.show', ['token' => $this->public_token]);
    }

    /**
     * Deadline past which the hourly `partners:expire-checkouts` safety
     * net will flip the row to `expired`. Returned to partners in the
     * create and status responses so their reconcile jobs know when it
     * is safe to stop polling.
     */
    public function expiresAt(): ?Carbon
    {
        return $this->created_at?->copy()->addHours(self::ExpiryHours);
    }

    public function isPending(): bool
    {
        return $this->status === PartnerCheckoutStatus::Pending;
    }

    public function isPaid(): bool
    {
        return $this->status === PartnerCheckoutStatus::Paid;
    }

    /**
     * Matches the default `--hours` option on the
     * `partners:expire-checkouts` safety net so the deadline we tell
     * partners about is the same one the command enforces.
     */
    public const int ExpiryHours = 24;
}
