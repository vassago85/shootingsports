<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Organisation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Detail payload for the mobile Club screen. Extends the directory
 * row shape ({@see OrganisationResource}) with the long copy and
 * contact fields the native screen renders as action buttons (Call,
 * WhatsApp, Email, Website, Facebook, Instagram).
 *
 * @mixin Organisation
 */
class OrganisationDetailResource extends JsonResource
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
            'short_name' => $this->short_name,
            'type' => $this->type?->value,
            'type_label' => $this->type?->getLabel(),
            'province' => $this->province?->getLabel(),
            'province_slug' => $this->province?->urlSlug(),
            'town' => $this->town,
            'address' => $this->address,
            'logo_url' => $this->logoUrl(),
            'url' => route('clubs.show', $this->slug),
            'group' => $this->isNationalBody() ? 'national' : 'regional',
            'description' => $this->description,

            // Visitor policy: null = not asked yet; boolean when known.
            // The mobile screen renders a "Visitors welcome" badge when
            // literally true, and nothing when null or false — never
            // "visitors not welcome" copy, which would be unfair to a
            // club that simply hasn't filled the toggle in.
            'visitors_welcome' => $this->visitors_welcome === null
                ? null
                : (bool) $this->visitors_welcome,

            // Contact actions. Respect private_contact: when the club
            // flagged its contacts as private, the mobile screen falls
            // back to the enquiry form on the website instead of
            // exposing a direct phone / email.
            'phone' => $this->private_contact ? null : $this->phone,
            'email' => $this->private_contact ? null : $this->email,
            'private_contact' => (bool) $this->private_contact,

            'website_url' => $this->website_url,
            'facebook_url' => $this->facebook_url,
            'instagram_url' => $this->instagram_url,
            'whatsapp_url' => $this->whatsapp_url,

            'parent' => $this->whenLoaded('parent', function () {
                $parent = $this->parent;
                if ($parent === null) {
                    return null;
                }

                return [
                    'slug' => $parent->slug,
                    'name' => $parent->name,
                    'short_name' => $parent->short_name,
                ];
            }),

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
