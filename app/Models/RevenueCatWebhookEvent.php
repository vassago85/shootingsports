<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per RevenueCat webhook we've accepted. The unique index on
 * event_id is what makes the controller idempotent: a duplicate hit
 * from RevenueCat's at-least-once delivery hits the index, fails the
 * insert, and skips the applier.
 *
 * The `payload` column stores the envelope so support can replay
 * events without needing the raw HTTP log. We trim it to the
 * `event` member before saving so SubscriberAttributes dumps don't
 * bloat the table.
 */
#[Fillable([
    'event_id', 'event_type', 'app_user_id', 'user_id', 'environment', 'store',
    'product_id', 'event_timestamp', 'payload',
])]
class RevenueCatWebhookEvent extends Model
{
    protected $table = 'revenuecat_webhook_events';

    protected function casts(): array
    {
        return [
            'event_timestamp' => 'immutable_datetime',
            'payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
