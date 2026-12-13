<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Discipline;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Discipline
 */
class DisciplineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            // Always the discipline's own name ("PR22 Rimfire"), so the
            // mobile app card and the website event page agree on what
            // shooters are looking at. Grouping lives in `family` and
            // `family_label`; a caller that wants the rolled-up parent
            // label (older cards, condensed chips) reads `display_name`.
            'name' => $this->name,
            'display_name' => $this->displayName(),
            'family' => $this->family?->value,
            'family_label' => $this->family?->getLabel(),
            'short_blurb' => $this->short_blurb,
            'parent_id' => $this->parent_id,
            'upcoming_count' => $this->whenNotNull($this->events_count ?? null),
            'photo_url' => $this->heroPhotoUrl(),
            'photo_is_illustrative' => $this->heroPhotoIsIllustrative(),
            'url' => route('disciplines.show', $this->slug),
        ];
    }
}
