<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Remember the signed-in person who last saved the row.
 * A console import or queue job has no user, so it leaves the
 * previous editor in place.
 */
trait RecordsEditor
{
    public static function bootRecordsEditor(): void
    {
        static::saving(function (Model $model): void {
            $id = auth()->id();

            if ($id === null) {
                return;
            }

            $model->setAttribute('updated_by', $id);
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
