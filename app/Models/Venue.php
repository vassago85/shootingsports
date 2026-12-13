<?php

namespace App\Models;

use App\Enums\GautengMetro;
use App\Enums\GeocodeSource;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\MembershipStatus;
use App\Enums\ProviderTier;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Enums\VerificationState;
use App\Models\Concerns\HasDisciplines;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasVerification;
use App\Observers\IndexNowObserver;
use App\Support\Geo;
use App\Support\Indexability;
use App\Support\Initials;
use App\Support\VenueNames;
use Database\Factories\VenueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[ObservedBy([IndexNowObserver::class])]
#[Fillable([
    'slug', 'name', 'province', 'town', 'metro', 'lat', 'lng', 'address',
    'geocode_source', 'geocoded_at',
    'max_distance_m', 'bay_count', 'access', 'day_fee_cents', 'facilities',
    'description', 'website_url', 'email', 'notes', 'image_paths', 'logo_path', 'tier', 'status', 'verification_state', 'last_verified_at',
    'verification_token', 'claimed_by', 'source',
])]
class Venue extends Model
{
    /** @use HasFactory<VenueFactory> */
    use HasDisciplines, HasFactory, HasSlug, HasVerification, SoftDeletes;

    protected function casts(): array
    {
        return [
            'province' => Province::class,
            'metro' => GautengMetro::class,
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'geocode_source' => GeocodeSource::class,
            'geocoded_at' => 'immutable_datetime',
            'max_distance_m' => 'integer',
            'bay_count' => 'integer',
            'access' => VenueAccess::class,
            'day_fee_cents' => 'integer',
            'facilities' => 'array',
            'image_paths' => 'array',
            'tier' => ProviderTier::class,
            'status' => ListingStatus::class,
            'verification_state' => VerificationState::class,
            'last_verified_at' => 'immutable_datetime',
            'source' => ListingSource::class,
        ];
    }

    /**
     * @return list<string>
     */
    public function imageUrls(): array
    {
        return collect($this->image_paths)
            ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
            ->map(fn (string $path): string => Storage::disk('media')->url($path))
            ->values()
            ->all();
    }

    public function logoUrl(): ?string
    {
        if (! filled($this->logo_path)) {
            return null;
        }

        return Storage::disk('media')->url($this->logo_path);
    }

    /**
     * Short label for a gallery photo, taken from a known filename.
     */
    public function photoCaption(string $url): ?string
    {
        $path = strtolower($url);

        return match (true) {
            str_contains($path, 'restaurant') => 'Restaurant',
            str_contains($path, 'shotgun') => 'Shotgun shooting',
            str_contains($path, 'rifle-range') => 'Rifle range',
            default => null,
        };
    }

    public function photoAlt(string $url): string
    {
        $caption = $this->photoCaption($url);

        return $caption === null ? $this->name : $caption.' at '.$this->name;
    }

    public function initials(): string
    {
        return Initials::from((string) $this->name);
    }

    /**
     * One line for the ranges list. The first paragraph of the public description.
     */
    public function cardSummary(): ?string
    {
        $description = trim((string) $this->description);

        if ($description === '') {
            return null;
        }

        $first = preg_split("/\n{2,}/", $description)[0] ?? $description;
        $collapsed = preg_replace('/\s+/', ' ', trim(is_string($first) ? $first : $description));

        return Str::limit(is_string($collapsed) ? $collapsed : $description, 140);
    }

    public function hasCoordinates(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }

    public function isStaffPinned(): bool
    {
        return $this->geocode_source === GeocodeSource::Staff;
    }

    public function claimedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }

    /**
     * Every user-level pivot row (pending, approved, rejected). The
     * approved-only subset lives on {@see managers()} and is what the
     * desk + API should scope by.
     *
     * @return HasMany<VenueMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(VenueMembership::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'venue_user')
            ->withPivot(['role', 'status', 'requested_at', 'approved_at'])
            ->withTimestamps();
    }

    /**
     * Approved managers (range owners / editors) only — the people the
     * Desk's ranges surface should scope to.
     *
     * @return BelongsToMany<User, $this>
     */
    public function managers(): BelongsToMany
    {
        return $this->users()
            ->wherePivot('status', MembershipStatus::Approved->value);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(VenueAlias::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', ListingStatus::Published);
    }

    /**
     * Hide timetable strings that were imported as if they were ranges.
     * One extra id/name read; the public directory is small and cached
     * on the pages that count it.
     *
     * @param  Builder<Venue>  $query
     * @return Builder<Venue>
     */
    public function scopeOmitScheduleFragments(Builder $query): Builder
    {
        $ids = static::query()
            ->pluck('name', 'id')
            ->filter(fn (string $name): bool => VenueNames::isScheduleFragment($name))
            ->keys();

        if ($ids->isEmpty()) {
            return $query;
        }

        return $query->whereNotIn($query->getModel()->getQualifiedKeyName(), $ids->all());
    }

    public function scopeMissingGps($query)
    {
        return $query->published()->where(function ($query): void {
            $query->whereNull('lat')->orWhereNull('lng');
        });
    }

    public function scopeIndexable($query)
    {
        return Indexability::venues($query);
    }

    public function scopeOrderByTier($query)
    {
        return $query
            ->orderByRaw("case tier when 'featured' then 0 when 'verified' then 1 else 2 end")
            ->orderBy('name');
    }

    /**
     * Google Maps directions URL when we have usable coordinates,
     * otherwise a search fallback on the venue name + town.
     */
    public function directionsUrl(): string
    {
        if ($this->lat !== null && $this->lng !== null
            && Geo::isInsideSouthAfrica((float) $this->lat, (float) $this->lng)) {
            return 'https://www.google.com/maps/dir/?api=1&destination='
                .urlencode((float) $this->lat.','.(float) $this->lng);
        }

        $query = collect([$this->name, $this->town, $this->province?->getLabel(), 'South Africa'])
            ->filter()
            ->implode(', ');

        return 'https://www.google.com/maps/search/?api=1&query='.urlencode($query);
    }

    /**
     * Keyless Google Maps embed for the venue pin. Null when the
     * coordinates are missing or fall outside South Africa.
     */
    public function mapEmbedUrl(): ?string
    {
        if ($this->lat === null || $this->lng === null
            || ! Geo::isInsideSouthAfrica((float) $this->lat, (float) $this->lng)) {
            return null;
        }

        return 'https://maps.google.com/maps?q='.rawurlencode((float) $this->lat.','.(float) $this->lng).'&z=14&output=embed';
    }

    public function schemaId(): string
    {
        return route('ranges.show', $this->slug).'#range';
    }
}
