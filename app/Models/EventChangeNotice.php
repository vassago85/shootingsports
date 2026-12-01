<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Idempotency log for the "a saved event has changed" mailer.
 *
 * One row per (event, change_hash). The hash covers the post-change
 * material values, so re-saving an event with the same `starts_at`,
 * `ends_at`, `venue_id`, and `status` as the existing row is a no-op
 * — the second observer fire finds the row and bails out.
 *
 * Per-recipient delivery lives in {@see self::recipients()} so a
 * chunked fan-out that crashes halfway can safely resume without
 * double-mailing anyone.
 */
#[Fillable(['event_id', 'change_hash', 'diff'])]
class EventChangeNotice extends Model
{
    protected $casts = [
        'diff' => 'array',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return HasMany<EventChangeNoticeRecipient>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(EventChangeNoticeRecipient::class);
    }

    public function hasNotified(int $userId): bool
    {
        return $this->recipients()->where('user_id', $userId)->exists();
    }
}
