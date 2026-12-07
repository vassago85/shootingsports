<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Detail payload for the mobile Supplier screen. Extends
 * {@see ProviderResource} (the directory-row shape) with the fields
 * needed to render contact actions (Call, WhatsApp, Email, Website,
 * Directions) and the long copy that lives on the website Supplier
 * page. Distributor-only listings never reach this resource — the
 * controller returns 404 before we get here.
 *
 * @mixin Provider
 */
class ProviderDetailResource extends JsonResource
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
            'initials' => $this->initials(),
            'category' => $this->category?->value,
            'category_label' => $this->category?->getLabel(),
            'town' => $this->town,
            'province' => $this->province?->getLabel(),
            'province_slug' => $this->province?->urlSlug(),
            'metro' => $this->metro?->value,
            'tagline' => $this->tagline,
            'description' => $this->description,
            'logo_url' => $this->logoUrl(),
            'tier' => $this->tier?->value,
            'url' => route('suppliers.show', $this->slug),

            // Contact actions. Any of these may be null; the mobile
            // screen only renders the button when the value is filled.
            'phone' => $this->phone,
            'email' => $this->email,
            'website_url' => $this->website_url,

            // Map pin / Directions button. `null` disables the button.
            'lat' => $this->lat !== null ? (float) $this->lat : null,
            'lng' => $this->lng !== null ? (float) $this->lng : null,

            // Every Primary role, then every Secondary service. Both
            // render as pill chips below the tagline.
            'primary_categories' => $this->primaryCategories()
                ->map(fn ($c) => ['slug' => $c->value, 'label' => $c->getLabel()])
                ->values()
                ->all(),
            'service_categories' => $this->serviceCategories()
                ->map(fn ($c) => ['slug' => $c->value, 'label' => $c->getLabel()])
                ->values()
                ->all(),

            'disciplines' => $this->whenLoaded(
                'disciplines',
                fn () => $this->disciplines
                    ->map(fn ($d) => ['slug' => $d->slug, 'name' => $d->displayName()])
                    ->unique('name')
                    ->values()
                    ->all(),
                [],
            ),
        ];
    }
}
