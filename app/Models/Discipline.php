<?php

namespace App\Models;

use App\Enums\DisciplineFamily;
use App\Enums\Division;
use App\Support\DivisionCatalog;
use App\Support\ThisWeekend;
use Database\Factories\DisciplineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'slug', 'name', 'keywords', 'family', 'parent_id', 'federation_organisation_id',
    'short_blurb', 'intro', 'image_path', 'body', 'typical_distances', 'equipment_rules',
    'sort_order', 'is_published',
])]
class Discipline extends Model
{
    /** @use HasFactory<DisciplineFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'family' => DisciplineFamily::class,
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function imageUrl(): ?string
    {
        if (! filled($this->image_path)) {
            return null;
        }

        return Storage::disk('media')->url($this->image_path);
    }

    /**
     * Picture on a sports-directory tile. Most sports share the
     * family photo. A few sports carry their own picture.
     */
    public function tilePhoto(): ?string
    {
        return match ($this->slug) {
            'nrl-hunter' => 'images/disciplines/nrl-hunter.png',
            'gong-shooting' => 'images/disciplines/gong-shooting.jpg',
            'multigun' => 'images/disciplines/multigun.jpg',
            'precision-rifle' => 'images/disciplines/precision-rifle.jpg',
            default => $this->family->cardPhoto(),
        };
    }

    public function tilePhotoIsMark(): bool
    {
        return $this->slug === 'nrl-hunter';
    }

    public function scopeWithoutLongerDescription(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(fn (Builder $query) => $query->whereNull('body')->orWhere('body', ''));
    }

    /**
     * Hide any `verify-%` slugs that leaked from a test fixture or
     * Playwright run. Mirrors `Event::scopeExcludingVerificationFixtures`
     * so admin dashboards and the public API agree on what counts
     * as real data.
     */
    public function scopeExcludingVerificationFixtures(Builder $query): Builder
    {
        return $query->where('slug', 'not like', 'verify-%');
    }

    /**
     * Match a slug, name or keyword after spaces and punctuation are removed,
     * so "gong skiet", "gong-skiet" and "gongskiet" find the same sport.
     */
    public function scopeMatchingTerm(Builder $query, string $term): Builder
    {
        $needle = self::foldTerm($term);

        if ($needle === '') {
            return $query->whereRaw('0 = 1');
        }

        return $query->where(function (Builder $inner) use ($term, $needle): void {
            $inner->where('slug', $term);

            foreach (['name', 'slug', 'keywords'] as $column) {
                $inner->orWhereRaw(
                    "replace(replace(replace(replace(lower(coalesce({$column}, '')), ' ', ''), '-', ''), '/', ''), ',', '') like ?",
                    ['%'.$needle.'%'],
                );
            }
        });
    }

    public static function foldTerm(string $term): string
    {
        return (string) preg_replace('/[^a-z0-9]+/u', '', mb_strtolower(trim($term)));
    }

    public function glossaryDescription(): ?string
    {
        $body = trim((string) $this->body);
        if ($body !== '') {
            return $body;
        }

        $blurb = trim((string) $this->short_blurb);

        return $blurb !== '' ? $blurb : null;
    }

    public function needsDescription(): bool
    {
        return trim((string) $this->body) === '' && trim((string) $this->short_blurb) === '';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Sports with a public page that have a match in the window the home
     * rail is showing: this weekend, or the next weekend when this one
     * has no matches. Alphabetical, so no sport stays pinned first.
     *
     * @return Collection<int, self>
     */
    public static function weekendHubs(): Collection
    {
        [$from, $to] = ThisWeekend::range();
        $events = self::eventsOverlapping($from, $to);

        if ($events->isEmpty()) {
            [$from, $to] = ThisWeekend::nextRange();
            $events = self::eventsOverlapping($from, $to);
        }

        return self::hubsOn($events);
    }

    /**
     * Published sports represented by these events. An unpublished child
     * such as the `prs` slug rolls up to its published parent, because
     * that child has no public page.
     *
     * @param  Collection<int, Event>  $events
     * @return Collection<int, self>
     */
    public static function hubsOn(Collection $events): Collection
    {
        if ($events->isEmpty()) {
            return new Collection;
        }

        $events->loadMissing('disciplines.parent');

        return $events
            ->flatMap(fn (Event $event) => $event->disciplines)
            ->map(fn (self $discipline): ?self => self::publishedHub($discipline))
            ->filter()
            ->unique(fn (self $discipline): int => (int) $discipline->getKey())
            ->sortBy(fn (self $discipline): string => mb_strtolower($discipline->name))
            ->values();
    }

    /**
     * @return Collection<int, Event>
     */
    private static function eventsOverlapping(Carbon $from, Carbon $to): Collection
    {
        return Event::query()
            ->upcoming()
            ->overlapping($from, $to)
            ->with('disciplines.parent')
            ->get();
    }

    private static function publishedHub(self $discipline): ?self
    {
        if ($discipline->is_published) {
            return $discipline;
        }

        $parent = $discipline->parent;

        return $parent !== null && $parent->is_published ? $parent : null;
    }

    /**
     * Human-facing name for cards, chips, filters and detail rows.
     *
     * Child disciplines (e.g. the "PRS" slug nested under "Precision
     * Rifle") display their parent's name so a shooter never sees two
     * labels for the same sport. The underlying slug stays stable for
     * data joins — only the display label is collapsed.
     *
     * Falls back to the discipline's own name when the parent relation
     * is not loaded, which keeps the method safe in contexts (seeders,
     * ad-hoc queries) that build Discipline instances without eager-
     * loading `parent`.
     */
    public function displayName(): string
    {
        if ($this->parent_id === null) {
            return $this->name;
        }

        $parent = $this->relationLoaded('parent') ? $this->parent : $this->parent()->first();

        return $parent?->name ?? $this->name;
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    public function federation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'federation_organisation_id');
    }

    public function divisionLinks(): HasMany
    {
        return $this->hasMany(DisciplineDivision::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(DisciplineVideo::class)->orderBy('sort_order');
    }

    /**
     * @return Collection<int, Division>
     */
    public function divisions(): Collection
    {
        $this->loadMissing('divisionLinks');

        return $this->divisionLinks
            ->map(fn (DisciplineDivision $link): ?Division => $link->division)
            ->filter()
            ->values();
    }

    /**
     * @param  list<Division>  $divisions
     */
    public function syncDivisions(array $divisions): void
    {
        $values = array_map(fn (Division $division): string => $division->value, $divisions);

        $this->divisionLinks()->whereNotIn('division', $values === [] ? [''] : $values)->delete();

        foreach ($values as $value) {
            $this->divisionLinks()->firstOrCreate(['division' => $value]);
        }

        if ($divisions !== []) {
            $this->forceFill([
                'family' => DivisionCatalog::familyFor($divisions),
            ])->saveQuietly();
        }
    }

    public function organisations(): MorphToMany
    {
        return $this->morphedByMany(Organisation::class, 'disciplinable')->withPivot('is_primary');
    }

    public function venues(): MorphToMany
    {
        return $this->morphedByMany(Venue::class, 'disciplinable')->withPivot('is_primary');
    }

    public function events(): MorphToMany
    {
        return $this->morphedByMany(Event::class, 'disciplinable')->withPivot('is_primary');
    }

    public function providers(): MorphToMany
    {
        return $this->morphedByMany(Provider::class, 'disciplinable')->withPivot('is_primary');
    }

    /**
     * @return list<int>
     */
    public function treeIds(): array
    {
        $ids = [$this->id];

        if ($this->parent_id === null) {
            $ids = array_merge($ids, $this->children()->pluck('id')->all());
        }

        return $ids;
    }

    /**
     * Upcoming event counts keyed by discipline id, including parent totals.
     *
     * @return array<int, int>
     */
    public static function upcomingCounts(): array
    {
        $counts = [];

        foreach (Event::query()->upcoming()->with('disciplines')->get() as $event) {
            // Build the set of discipline ids this event should
            // contribute to *before* incrementing, so an event tagged
            // with both a parent and a child (or two siblings) never
            // adds more than +1 to the parent tile.
            $countedIds = [];

            foreach ($event->disciplines as $discipline) {
                $countedIds[$discipline->id] = true;
                $rootId = $discipline->parent_id ?? $discipline->id;

                if ($rootId !== $discipline->id) {
                    $countedIds[$rootId] = true;
                }
            }

            foreach (array_keys($countedIds) as $id) {
                $counts[$id] = ($counts[$id] ?? 0) + 1;
            }
        }

        return $counts;
    }

    public function siblings()
    {
        $parentId = $this->parent_id ?? $this->id;

        return static::query()
            ->where(function ($query) use ($parentId): void {
                $query->where('parent_id', $parentId)
                    ->orWhere('id', $parentId);
            })
            ->where('id', '!=', $this->id)
            ->where('is_published', true)
            ->orderBy('sort_order');
    }
}
