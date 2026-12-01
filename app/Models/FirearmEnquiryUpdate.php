<?php

namespace App\Models;

use Database\Factories\FirearmEnquiryUpdateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single SAPS firearm-enquiry update the shooter recorded, or that
 * staff recorded on their behalf. There is no automated SAPS feed —
 * this is a reminder log, not a live tracker.
 */
#[Fillable([
    'user_id', 'created_by', 'reference', 'status', 'body', 'recorded_at',
])]
class FirearmEnquiryUpdate extends Model
{
    /** @use HasFactory<FirearmEnquiryUpdateFactory> */
    use HasFactory;

    public const STATUSES = [
        'new' => 'New',
        'in_progress' => 'In progress',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'withdrawn' => 'Withdrawn',
        'other' => 'Other',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
