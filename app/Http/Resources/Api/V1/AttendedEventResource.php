<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AttendedEvent;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row in the shooter's attendance log (GET /api/v1/me/log).
 *
 * The *_snapshot columns are the source of truth so the log keeps
 * rendering even when the linked event or discipline has since been
 * deleted or rescoped. The `event_slug` field is only emitted when
 * the linked Event still exists, so the mobile client can decide
 * whether a row taps through to match detail or stays inert.
 *
 * @mixin AttendedEvent
 */
class AttendedEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $event = $this->whenLoaded('event');
        $slug = $event instanceof Event ? $event->slug : null;

        return [
            'id' => $this->id,
            'event_date' => $this->event_date?->toDateString(),
            'event_name' => $this->event_name_snapshot,
            'event_slug' => $slug,
            'discipline_name' => $this->discipline_name_snapshot,
            'host_name' => $this->host_snapshot,
            'venue_name' => $this->venue_snapshot,
            'division' => $this->division,
            'classification' => $this->classification,
            'placing' => $this->placing,
            'field_size' => $this->field_size,
            'score' => $this->score,
            'director_confirmed' => $this->director_confirmed_at !== null,
        ];
    }
}
