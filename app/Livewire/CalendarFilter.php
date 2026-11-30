<?php

namespace App\Livewire;

use App\Enums\Division;
use App\Enums\EventKind;
use App\Enums\Province;
use App\Exceptions\PlanLimitExceeded;
use App\Livewire\Concerns\BuildsCalendarViewLinks;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\SavedSearch;
use App\Models\User;
use App\Queries\PublicEventQuery;
use App\Support\ThisWeekend;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

class CalendarFilter extends Component
{
    use BuildsCalendarViewLinks;

    #[Url]
    public string $family = 'all';

    #[Url]
    public bool $novice = false;

    #[Url]
    public bool $confirmed = false;

    #[Url]
    public bool $weekend = false;

    #[Url]
    public ?string $discipline = null;

    #[Url]
    public ?string $province = null;

    #[Url]
    public ?string $radius = null;

    #[Url]
    public ?string $near = null;

    #[Url]
    public ?string $lat = null;

    #[Url]
    public ?string $lng = null;

    #[Url]
    public ?string $kind = null;

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    #[Url]
    public ?string $fee_min = null;

    #[Url]
    public ?string $fee_max = null;

    public ?int $limit = null;

    public bool $showMore = false;

    /**
     * True when the URL carries a `province` token that does not
     * resolve to a known province. The view uses this to show an
     * invalid-filter notice and the query returns no events —
     * instead of silently broadening the result set.
     */
    public bool $provinceInvalid = false;

    public function mount(): void
    {
        $this->normaliseProvince();
    }

    public function updatedProvince(): void
    {
        $this->normaliseProvince();
    }

    /**
     * Resolve each token in the (comma-separated) province string to
     * its canonical url slug. `?province=Gauteng`, `?province=GP`, and
     * `?province=Western-Cape` all land on the enum. Unknown tokens
     * flip `$provinceInvalid` so the state is honest in the URL, the
     * chip, the select and the result list.
     */
    private function normaliseProvince(): void
    {
        $this->provinceInvalid = false;

        if (! filled($this->province)) {
            $this->province = null;

            return;
        }

        $tokens = preg_split('/\s*,\s*/', (string) $this->province) ?: [];
        $canonical = [];

        foreach ($tokens as $token) {
            if ($token === '') {
                continue;
            }

            $resolved = Province::resolve($token);

            if ($resolved === null) {
                $this->provinceInvalid = true;

                continue;
            }

            $canonical[] = $resolved->urlSlug();
        }

        $canonical = array_values(array_unique($canonical));

        $this->province = $canonical === [] ? null : implode(',', $canonical);
    }

    public function setFamily(string $family): void
    {
        $this->family = $family;
    }

    public function setKind(?string $kind): void
    {
        $this->kind = EventKind::tryFrom((string) $kind)?->value;
    }

    public function toggleNovice(): void
    {
        $this->novice = ! $this->novice;
    }

    public function toggleConfirmed(): void
    {
        $this->confirmed = ! $this->confirmed;
    }

    public function toggleWeekend(): void
    {
        $this->weekend = ! $this->weekend;

        if ($this->weekend) {
            // Explicit from/to would fight the weekend window — clear
            // them so the URL stays shareable as ?weekend=1.
            $this->from = null;
            $this->to = null;
        }
    }

    public function toggleProvince(string $slug): void
    {
        $selected = $this->selectedProvinceSlugs();

        if (in_array($slug, $selected, true)) {
            $selected = array_values(array_diff($selected, [$slug]));
        } else {
            $selected[] = $slug;
        }

        $this->province = $selected === [] ? null : implode(',', $selected);
    }

    public function clearProvinces(): void
    {
        $this->province = null;
    }

    /**
     * Replace the province filter with a single province (or clear it
     * when the value is empty). Used by the primary-bar province
     * select — the multi-select chip UI stays in More filters and
     * shares the same underlying `$province` string.
     */
    public function setProvinceOnly(?string $slug): void
    {
        $this->province = filled($slug) ? $slug : null;
    }

    public function clearFamily(): void
    {
        $this->family = 'all';
    }

    public function clearNovice(): void
    {
        $this->novice = false;
    }

    public function clearConfirmed(): void
    {
        $this->confirmed = false;
    }

    public function clearDiscipline(): void
    {
        $this->discipline = null;
    }

    public function clearDates(): void
    {
        $this->from = null;
        $this->to = null;
        $this->weekend = false;
    }

    public function clearWeekend(): void
    {
        $this->weekend = false;
    }

    public function clearDistance(): void
    {
        $this->near = null;
        $this->lat = null;
        $this->lng = null;
        $this->radius = null;
    }

    /*
     * "Clear filters" reset used by the result-count bar. Puts every
     * filter back to the default state, including toggles. `family`
     * goes back to `'all'` (not null) because the family row's "All"
     * chip binds against that exact string.
     */
    public function clearAll(): void
    {
        $this->family = 'all';
        $this->novice = false;
        $this->confirmed = false;
        $this->weekend = false;
        $this->discipline = null;
        $this->province = null;
        $this->radius = null;
        $this->near = null;
        $this->lat = null;
        $this->lng = null;
        $this->from = null;
        $this->to = null;
        $this->fee_min = null;
        $this->fee_max = null;
        // `kind` was previously not cleared, so the Training filter
        // survived a "Clear all" click. Reset it here so the button
        // does what it says on every filter without exception.
        $this->kind = null;
    }

    public function clearKind(): void
    {
        $this->kind = null;
    }

    public function clearFee(): void
    {
        $this->fee_min = null;
        $this->fee_max = null;
    }

    /**
     * True when any filter has been applied — used by the view to
     * decide whether to render the "Clear filters" button. Family
     * default is `'all'`, so we treat that as unfiltered.
     */
    public function hasActiveFilters(): bool
    {
        return $this->family !== 'all'
            || $this->novice
            || $this->confirmed
            || $this->weekend
            || filled($this->discipline)
            || filled($this->province)
            || filled($this->radius)
            || filled($this->near)
            || filled($this->lat)
            || filled($this->from)
            || filled($this->to)
            || filled($this->fee_min)
            || filled($this->fee_max)
            || filled($this->kind);
    }

    /**
     * Human-readable label for the currently-applied discipline, or
     * null when none is set. Falls back to the slug when we can't
     * resolve it (unpublished, deleted, etc.).
     */
    public function activeDisciplineLabel(): ?string
    {
        if (! filled($this->discipline)) {
            return null;
        }

        $name = Discipline::query()
            ->where('slug', $this->discipline)
            ->value('name');

        return $name ?: $this->discipline;
    }

    /**
     * Persist the current filter set as a SavedSearch for the authed
     * user. Anonymous users get bounced to login; free users over the
     * saved-search cap get the UpgradePrompt instead of a toast.
     */
    public function saveSearch(): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            $this->redirect(route('login'));

            return;
        }

        try {
            SavedSearch::create([
                'user_id' => $user->id,
                'name' => $this->searchName(),
                'params' => array_filter([
                    'family' => $this->family !== 'all' ? $this->family : null,
                    'novice' => $this->novice ?: null,
                    'confirmed' => $this->confirmed ?: null,
                    'weekend' => $this->weekend ?: null,
                    'discipline' => $this->discipline,
                    'province' => $this->province,
                    'radius' => $this->radius,
                    'near' => $this->near,
                    'lat' => $this->lat,
                    'lng' => $this->lng,
                    'from' => $this->from,
                    'to' => $this->to,
                    'fee_min' => $this->fee_min,
                    'fee_max' => $this->fee_max,
                ], static fn ($v): bool => $v !== null && $v !== false && $v !== ''),
            ]);

            $this->dispatch('search-saved');
        } catch (PlanLimitExceeded $e) {
            $this->dispatch('open-upgrade-prompt', trigger: $e->trigger);
        }
    }

    private function searchName(): string
    {
        $bits = array_filter([
            $this->weekend ? 'This weekend' : null,
            $this->family !== 'all' ? ucfirst($this->family) : null,
            $this->discipline,
            $this->province ? str_replace(',', ' + ', $this->province) : null,
        ]);

        return $bits === [] ? 'All matches' : implode(' · ', $bits);
    }

    /**
     * @return list<string>
     */
    public function selectedProvinceSlugs(): array
    {
        if (! filled($this->province)) {
            return [];
        }

        return collect(preg_split('/\s*,\s*/', $this->province) ?: [])
            ->filter()
            ->values()
            ->all();
    }

    public function render()
    {
        // Normalise on every render so URL navigation, Livewire action
        // calls, and the saved-search reload all land on canonical
        // province slugs before the query, the select and the chip
        // read the value.
        $this->normaliseProvince();

        $query = new PublicEventQuery(
            family: $this->family,
            disciplineSlug: $this->discipline,
            provinceSlug: $this->province,
            radiusKm: $this->radius ? (int) $this->radius : null,
            nearLat: filled($this->lat) ? (float) $this->lat : null,
            nearLng: filled($this->lng) ? (float) $this->lng : null,
            near: $this->near,
            from: $this->safeDate($this->from),
            to: $this->safeDate($this->to),
            weekend: $this->weekend,
            novice: $this->novice,
            confirmedOnly: $this->confirmed,
            kind: $this->kind,
            limit: $this->limit,
            feeMinCents: PublicEventQuery::randToCents($this->fee_min),
            feeMaxCents: PublicEventQuery::randToCents($this->fee_max),
        );

        // When every province token was invalid we would otherwise
        // return the full upcoming list, which is the "silent
        // broadening" failure mode the audit flagged. Return no
        // events and let the view show the invalid-filter notice.
        if ($this->provinceInvalid && ! filled($this->province)) {
            $events = new Collection;
        } else {
            $events = $query->get();
        }

        return view('livewire.calendar-filter', [
            'events' => $events,
            'grouped' => $this->groupByTime($events),
            'families' => Division::publicCases(),
            'provinces' => Province::cases(),
            'selectedProvinces' => $this->selectedProvinceSlugs(),
            'activeDisciplineLabel' => $this->activeDisciplineLabel(),
            'hasActiveFilters' => $this->hasActiveFilters() || $this->provinceInvalid,
            'provinceInvalid' => $this->provinceInvalid,
            'resultCount' => $events->count(),
            'unpinnedSkipped' => $query->unpinnedSkipped,
            'radii' => [50, 100, 150, 250, 400],
            'weekendLabel' => ThisWeekend::label(),
        ]);
    }

    /**
     * Group events into "This weekend", "Next weekend", and month buckets.
     * Weekend sections sit immediately before the rest of the month they
     * fall in, so next weekend is not buried under earlier dates in that
     * month. Event order inside a section follows starts_at.
     *
     * @param  Collection<int, Event>  $events
     * @return list<array{label: string, events: Collection<int, Event>}>
     */
    private function groupByTime(Collection $events): array
    {
        if ($events->isEmpty()) {
            return [];
        }

        $tz = config('app.timezone');
        [$weekendStart, $weekendEnd] = ThisWeekend::range();
        [$nextWeekendStart, $nextWeekendEnd] = ThisWeekend::nextRange();

        $thisWeekend = collect();
        $nextWeekend = collect();
        /** @var array<string, array{label: string, events: Collection<int, Event>}> $months */
        $months = [];

        foreach ($events as $event) {
            $startsAt = $event->starts_at->timezone($tz);
            $endsAt = ($event->ends_at ?? $event->starts_at)->timezone($tz);
            $overlaps = fn (Carbon $windowStart, Carbon $windowEnd): bool => $startsAt->lte($windowEnd) && $endsAt->gte($windowStart);

            if ($overlaps($weekendStart, $weekendEnd)) {
                $thisWeekend->push($event);
            } elseif ($overlaps($nextWeekendStart, $nextWeekendEnd)) {
                $nextWeekend->push($event);
            } else {
                $key = $startsAt->format('Y-m');
                $months[$key] ??= [
                    'label' => $startsAt->format('F Y'),
                    'events' => collect(),
                ];
                $months[$key]['events']->push($event);
            }
        }

        /** @var array<string, list<array{label: string, events: Collection<int, Event>}>> $highlights */
        $highlights = [];

        if ($thisWeekend->isNotEmpty()) {
            $highlights[$weekendStart->format('Y-m')][] = [
                'label' => 'This weekend · '.ThisWeekend::label(),
                'events' => $thisWeekend,
            ];
        }

        if ($nextWeekend->isNotEmpty()) {
            $highlights[$nextWeekendStart->format('Y-m')][] = [
                'label' => 'Next weekend · '.ThisWeekend::nextLabel(),
                'events' => $nextWeekend,
            ];
        }

        $keys = array_values(array_unique([
            ...array_keys($months),
            ...array_keys($highlights),
        ]));
        sort($keys);

        $sections = [];

        foreach ($keys as $key) {
            foreach ($highlights[$key] ?? [] as $section) {
                $sections[] = $section;
            }

            if (isset($months[$key])) {
                $sections[] = $months[$key];
            }
        }

        return $sections;
    }

    private function safeDate(?string $value): ?Carbon
    {
        if (! filled($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
