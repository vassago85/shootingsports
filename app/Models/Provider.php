<?php

namespace App\Models;

use App\Enums\GautengMetro;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\MembershipStatus;
use App\Enums\ProviderCategory;
use App\Enums\ProviderTier;
use App\Enums\Province;
use App\Enums\VerificationState;
use App\Models\Concerns\HasDisciplines;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasVerification;
use App\Observers\IndexNowObserver;
use App\Support\Indexability;
use Database\Factories\ProviderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[ObservedBy([IndexNowObserver::class])]
#[Fillable([
    'slug', 'name', 'category', 'primary_services', 'services', 'province', 'town', 'metro', 'lat', 'lng',
    'email', 'phone', 'website_url', 'logo_path', 'tagline', 'description', 'tier', 'status',
    'verification_state', 'last_verified_at', 'verification_token',
    'claimed_by', 'source',
])]
class Provider extends Model
{
    /** @use HasFactory<ProviderFactory> */
    use HasDisciplines, HasFactory, HasSlug, HasVerification, SoftDeletes;

    protected function casts(): array
    {
        return [
            'category' => ProviderCategory::class,
            'primary_services' => 'array',
            'services' => 'array',
            'province' => Province::class,
            'metro' => GautengMetro::class,
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'tier' => ProviderTier::class,
            'status' => ListingStatus::class,
            'verification_state' => VerificationState::class,
            'last_verified_at' => 'immutable_datetime',
            'source' => ListingSource::class,
        ];
    }

    /**
     * Every Primary role this supplier fills.
     *
     * The scalar `category` is the canonical headline (slug, SEO
     * title, breadcrumb), and `primary_services` is an optional JSON
     * list of other categories the business also considers Primary.
     * Both render as Primary on the category pages.
     *
     * @return Collection<int, ProviderCategory>
     */
    public function primaryCategories(): Collection
    {
        $values = collect((array) $this->primary_services)
            ->map(fn ($value): ?ProviderCategory => is_string($value) ? ProviderCategory::tryFrom($value) : null)
            ->filter()
            ->unique();

        if ($this->category !== null) {
            $values = $values->reject(fn (ProviderCategory $c): bool => $c === $this->category);
            $values = collect([$this->category])->merge($values);
        }

        return $values->unique()->values();
    }

    /**
     * Extra services this supplier offers beyond its Primary roles.
     *
     * Returns a de-duplicated collection of ProviderCategory enums,
     * excluding every Primary role so callers can render the Primary
     * roles separately (as headlines) without repeating them in the
     * Secondary services list. Unknown / stale enum values in the DB
     * are silently dropped.
     *
     * @return Collection<int, ProviderCategory>
     */
    public function serviceCategories(): Collection
    {
        $primary = $this->primaryCategories();

        return collect((array) $this->services)
            ->map(fn ($value): ?ProviderCategory => is_string($value) ? ProviderCategory::tryFrom($value) : null)
            ->filter()
            ->unique()
            ->reject(fn (ProviderCategory $c): bool => $primary->contains(fn (ProviderCategory $p): bool => $p === $c))
            ->values();
    }

    /**
     * Whether this listing should appear on a category page: as a
     * Primary role or as a Secondary service.
     */
    public function offers(ProviderCategory $category): bool
    {
        if ($this->primaryCategories()->contains(fn (ProviderCategory $c): bool => $c === $category)) {
            return true;
        }

        return $this->serviceCategories()->contains(
            fn (ProviderCategory $service): bool => $service === $category,
        );
    }

    /**
     * Whether `$category` is one of this supplier's Primary roles.
     */
    public function isPrimary(ProviderCategory $category): bool
    {
        return $this->primaryCategories()->contains(fn (ProviderCategory $c): bool => $c === $category);
    }

    /**
     * Published listings whose primary category, extra primary roles,
     * or secondary services match.
     */
    public function scopeOffering($query, ProviderCategory $category)
    {
        return $query->where(function ($query) use ($category): void {
            $query->where('category', $category)
                ->orWhereJsonContains('primary_services', $category->value)
                ->orWhereJsonContains('services', $category->value);
        });
    }

    /**
     * Every listed supplier can show a logo on the public directory
     * (the plan treats logo + address + email + phone as the baseline
     * free-tier contact set). Shop photos and specials stay on the
     * Featured tier — see canPublishSpecials().
     */
    public function allowsPublicLogo(): bool
    {
        return true;
    }

    /**
     * Public URL of the uploaded logo, or null when no file is set.
     * Files live on the "media" disk, same as organisation logos.
     */
    public function logoUrl(): ?string
    {
        if (! filled($this->logo_path)) {
            return null;
        }

        return Storage::disk('media')->url($this->logo_path);
    }

    /**
     * Store a replacement logo and drop the previous file.
     */
    public function attachLogo(UploadedFile $logo): bool
    {
        $stored = $logo->store('provider-logos', 'media');

        if (! is_string($stored) || $stored === '') {
            return false;
        }

        if (filled($this->logo_path) && $this->logo_path !== $stored) {
            Storage::disk('media')->delete($this->logo_path);
        }

        $this->logo_path = $stored;

        return true;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }

    /**
     * One line for directory rows. The tagline wins; otherwise a clip of the longer description.
     */
    public function cardSummary(): ?string
    {
        if (filled($this->tagline)) {
            return $this->tagline;
        }

        $description = trim((string) $this->description);

        if ($description === '') {
            return null;
        }

        $collapsed = preg_replace('/\s+/', ' ', $description);

        return Str::limit(is_string($collapsed) ? $collapsed : $description, 140);
    }

    /**
     * Primary category, then any extra services, for the public profile grid.
     *
     * @return Collection<int, ProviderCategory>
     */
    public function offeredCategories(): Collection
    {
        return $this->primaryCategories()
            ->merge($this->serviceCategories())
            ->unique()
            ->values();
    }

    public function claimedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }

    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    /**
     * Industry specials this listing has published (or drafted).
     * Public pages should scope with ProviderSpecial::scopeForCarousel.
     *
     * @return HasMany<ProviderSpecial, $this>
     */
    public function specials(): HasMany
    {
        return $this->hasMany(ProviderSpecial::class);
    }

    /**
     * Shop photos for the Featured-tier gallery. Free listings keep
     * just the single `logo_path`.
     *
     * @return HasMany<ProviderPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ProviderPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /** True when this listing is allowed to publish specials. */
    public function canPublishSpecials(): bool
    {
        return $this->tier === ProviderTier::Featured;
    }

    /** True when this listing is allowed a shop-photo gallery. */
    public function canShowShopPhotos(): bool
    {
        return $this->tier === ProviderTier::Featured;
    }

    public function sponsoredEvents(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_provider')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('event_provider.sort_order');
    }

    /**
     * Phase B — every user-level pivot row (pending, approved,
     * rejected). Approved-only subset lives on {@see managers()}.
     *
     * @return HasMany<ProviderMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(ProviderMembership::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'provider_user')
            ->withPivot(['role', 'status', 'requested_at', 'approved_at'])
            ->withTimestamps();
    }

    /**
     * Approved advertisers only — the people the Desk's industry
     * surface should scope to.
     *
     * @return BelongsToMany<User, $this>
     */
    public function managers(): BelongsToMany
    {
        return $this->users()
            ->wherePivot('status', MembershipStatus::Approved->value);
    }

    public function scopePublished($query)
    {
        return $query->where('status', ListingStatus::Published);
    }

    /**
     * Public directory. A distributor account exists so the business can
     * advertise. It is not a listing visitors can open.
     */
    public function scopeListed($query)
    {
        return $query->where(function ($query): void {
            $query->whereNull('category')
                ->orWhereNot('category', ProviderCategory::Distributor);
        });
    }

    public function scopeIndexable($query)
    {
        return Indexability::providers($query);
    }

    public function scopeOrderByTier($query)
    {
        return $query
            ->orderByRaw("case tier when 'featured' then 0 when 'verified' then 1 else 2 end")
            ->orderBy('name');
    }

    /**
     * UX audit #12 — Directory-populated gate.
     *
     * Returns true when the public Industry directory has enough real
     * listings to be worth showing. An empty "10 categories, 0 listed"
     * grid is a worse ad for a paid listing product than no directory
     * at all, so nav / homepage sections / hero stats all check this
     * before rendering.
     *
     * The threshold is deliberately conservative (5) — bump it once
     * we have more real listings if the grid still reads thin. Cached
     * because it's called from the layout on every request.
     */
    public static function isDirectoryPopulated(int $threshold = 5): bool
    {
        return Cache::remember(
            'provider.directory-populated.'.$threshold,
            300,
            fn (): bool => static::query()->published()->listed()->count() >= $threshold,
        );
    }
}
