<?php

namespace App\Models;

use App\Observers\ProviderSpecialObserver;
use Database\Factories\ProviderSpecialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A single price-drop / stock / offer a Featured industry listing has
 * published. The 72-hour boost window lives in `boosted_until`: when
 * now() is before it, the special floats to the top of the public
 * specials carousel.
 */
#[Fillable([
    'provider_id', 'title', 'body', 'external_url', 'image_path',
    'published_at', 'boosted_until', 'expires_at', 'created_by',
])]
#[ObservedBy([ProviderSpecialObserver::class])]
class ProviderSpecial extends Model
{
    /** @use HasFactory<ProviderSpecialFactory> */
    use HasFactory;

    /**
     * Default boost length for a premium special when none is set
     * explicitly. Kept in one place so staff tooling, the cache
     * window, and the public listing stay in agreement.
     */
    public const DEFAULT_BOOST_HOURS = 72;

    protected function casts(): array
    {
        return [
            'published_at' => 'immutable_datetime',
            'boosted_until' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** True when the special is published and not past its expiry. */
    public function isLive(): bool
    {
        if ($this->published_at === null) {
            return false;
        }

        if ($this->published_at->isFuture()) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /** True while the 72-hour boost is still in effect. */
    public function isBoosted(): bool
    {
        return $this->isLive()
            && $this->boosted_until !== null
            && $this->boosted_until->isFuture();
    }

    public function imageUrl(): ?string
    {
        if ($this->image_path === null || $this->image_path === '') {
            return null;
        }

        return Storage::disk('media')->url($this->image_path);
    }

    /** Live specials, boosted ones first, then newest published. */
    public function scopeForCarousel(Builder $query): Builder
    {
        $now = now();

        return $query
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $now)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->orderByRaw('CASE WHEN boosted_until IS NOT NULL AND boosted_until > ? THEN 0 ELSE 1 END', [$now])
            ->orderByDesc('published_at');
    }
}
