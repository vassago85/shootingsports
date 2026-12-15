<?php

namespace App\Models;

use App\Services\Partners\PartnerSignature;
use Database\Factories\PartnerSiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A site allowed to open card checkouts on this gateway. PPRC is the
 * first; others are opt-in and registered by staff in Filament.
 *
 * Both secrets are encrypted at rest and hidden from serialisation.
 * {@see PartnerSignature} is the only place
 * that reads them when verifying an inbound call or signing an
 * outbound webhook.
 */
#[Fillable([
    'name', 'organisation_id',
    'key_id', 'signing_secret', 'webhook_secret',
    'webhook_url', 'allowed_return_host', 'active',
])]
#[Hidden(['signing_secret', 'webhook_secret'])]
class PartnerSite extends Model
{
    /** @use HasFactory<PartnerSiteFactory> */
    use HasFactory;

    protected $attributes = [
        'active' => true,
    ];

    protected function casts(): array
    {
        return [
            'signing_secret' => 'encrypted',
            'webhook_secret' => 'encrypted',
            'active' => 'boolean',
        ];
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function checkouts(): HasMany
    {
        return $this->hasMany(PartnerCheckout::class);
    }

    /**
     * The public identifier the partner sends in X-Partner-Key. Short,
     * `psk_` prefixed so it is obvious in logs what kind of key it is.
     */
    public static function generateKeyId(): string
    {
        return 'psk_'.Str::lower(Str::random(24));
    }

    /**
     * 256 bits of entropy for HMAC-SHA256. Returned as hex so operators
     * can paste it into a Site Settings textbox without losing bytes.
     */
    public static function generateSecret(): string
    {
        return bin2hex(random_bytes(32));
    }
}
