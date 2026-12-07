<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Detail payload for the mobile Range screen. Extends the directory
 * row shape ({@see VenueResource}) with the long description, physical
 * address, contact fields and up to ten upcoming matches at this
 * range so the native screen can render both a mini-map and an
 * "Upcoming matches" list without a second API call.
 *
 * The `upcoming_events` key is only present when the controller
 * attached the `upcomingEvents` pseudo-relation; the resource stays
 * usable for other callers (future admin surfaces etc.) that don't
 * need the event tail.
 *
 * @mixin Venue
 */
class VenueDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'town' => $this->town,
            'province' => $this->province?->getLabel(),
            'province_slug' => $this->province?->urlSlug(),
            'address' => $this->address,
            'lat' => $this->lat !== null ? (float) $this->lat : null,
            'lng' => $this->lng !== null ? (float) $this->lng : null,
            'url' => route('ranges.show', $this->slug),
            'logo_url' => $this->logoUrl(),
            'description' => $this->description,
            'website_url' => $this->website_url,
            'email' => $this->email,

            'disciplines' => $this->whenLoaded(
                'disciplines',
                fn () => $this->disciplines
                    ->map(fn ($d) => ['slug' => $d->slug, 'name' => $d->displayName()])
                    ->unique('name')
                    ->values()
                    ->all(),
                [],
            ),

            'upcoming_events' => $this->whenLoaded(
                'upcomingEvents',
                fn () => EventResource::collection($this->upcomingEvents),
                [],
            ),
        ];
    }
}
