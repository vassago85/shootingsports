<?php

namespace App\Models;

use Database\Factories\ProviderPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * One photo in a Featured-tier supplier's shop gallery. Files sit on
 * the same "media" disk as organisation logos; sort_order drives the
 * public gallery sequence.
 */
#[Fillable(['provider_id', 'image_path', 'alt', 'sort_order'])]
class ProviderPhoto extends Model
{
    /** @use HasFactory<ProviderPhotoFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function imageUrl(): ?string
    {
        if ($this->image_path === '') {
            return null;
        }

        return Storage::disk('media')->url($this->image_path);
    }
}
