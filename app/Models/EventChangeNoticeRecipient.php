<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-user delivery log for an EventChangeNotice. The unique
 * (event_change_notice_id, user_id) key is what blocks the mailer
 * from sending the same alert twice to the same person — see
 * {@see EventChangeNotice} for the full idempotency design.
 */
#[Fillable(['event_change_notice_id', 'user_id', 'notified_at'])]
class EventChangeNoticeRecipient extends Model
{
    public $timestamps = false;

    protected $casts = [
        'notified_at' => 'datetime',
    ];

    public function notice(): BelongsTo
    {
        return $this->belongsTo(EventChangeNotice::class, 'event_change_notice_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
