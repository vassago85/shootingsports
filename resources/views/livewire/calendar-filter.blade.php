@php
    $isTeaser = (bool) $showMore;
    $moreFiltersOpen = filled($near ?? null) || filled($lat ?? null) || filled($radius ?? null) || filled($from ?? null) || filled($to ?? null) || filled($fee_min ?? null) || filled($fee_max ?? null);
@endphp

<div
    class="match-board {{ $isTeaser ? 'is-teaser' : '' }}"
    x-data="{ moreOpen: {{ $moreFiltersOpen ? 'true' : 'false' }} }"
>
    @unless ($isTeaser)
        {{--
            Compact sticky toolbar: title / count on the left, primary chips
            underneath, view toggle on the right. Advanced filters live in the
            #mb-more panel toggled by the More filters chip. Every filter still
            binds to the same #[Url] Livewire properties, so URLs, bookmarks and
            the existing test surface are unchanged.
        --}}
        <div class="mb-toolbar">
            <div class="mb-toolbar-in">
                <p class="sr-only" role="status" aria-live="polite" aria-atomic="true">{{ $resultCount }} {{ $resultCount === 1 ? 'match' : 'matches' }} shown</p>
                <p class="sr-only" wire:loading role="status">Updating matches…</p>
                <h2 class="mb-toolbar-title">
                    Matches
                    <small>
                        {{ $resultCount }} {{ $resultCount === 1 ? 'match' : 'matches' }}
                        @if ($hasActiveFilters)
                            <span class="result-count-suffix">· filtered</span>
                        @endif
                    </small>
                </h2>
                <div class="view-toggle" role="group" aria-label="Matches view">
                    <a href="{{ $this->listUrl() }}" aria-pressed="true">List</a>
                    <a href="{{ $this->monthUrl() }}" aria-pressed="false">Month</a>
                    <a href="{{ $this->mapUrl() }}" aria-pressed="false">Map</a>
                </div>

                {{--
                    Primary bar reads left-to-right as When / Sport /
                    Location / More filters — the four questions a
                    shooter actually asks when scanning the calendar.
                    Training, New shooter, Confirmed only, radius and
                    custom dates now live inside the More panel so the
                    default view stays legible on a phone.
                --}}
                <div class="mb-toolbar-chips filters" role="group" aria-label="Primary match filters">
                    <span class="mb-chip-field">
                        <span class="mb-chip-label" id="list-when-label">When</span>
                        <button type="button" class="mb-chip" wire:click="toggleWeekend" aria-pressed="{{ $weekend ? 'true' : 'false' }}" aria-describedby="list-when-label">This weekend</button>
                    </span>

                    <span class="mb-chip-field">
                        <span class="mb-chip-label" id="list-sport-label">Sport</span>
                        <label class="mb-chip-select">
                            <span class="sr-only">Sport family</span>
                            <select wire:model.live="family" aria-labelledby="list-sport-label">
                                <option value="all">All sports</option>
                                @foreach ($families as $item)
                                    <option value="{{ $item->value }}">{{ $item->getLabel() }}</option>
                                @endforeach
                            </select>
                        </label>
                    </span>

                    <span class="mb-chip-field">
                        <span class="mb-chip-label" id="list-where-label">Where</span>
                        <label class="mb-chip-select">
                            <span class="sr-only">Filter matches by province</span>
                            <select
                                aria-labelledby="list-where-label"
                                wire:change="setProvinceOnly($event.target.value)"
                            >
                            <option value="">Any province</option>
                            @foreach ($provinces as $item)
                                <option value="{{ $item->urlSlug() }}" @if (in_array($item->urlSlug(), $selectedProvinces, true)) selected @endif>{{ $item->getLabel() }}</option>
                            @endforeach
                        </select>
                    </label>
                    </span>

                    <button
                        type="button"
                        class="mb-chip"
                        @click="moreOpen = ! moreOpen"
                        :aria-expanded="moreOpen ? 'true' : 'false'"
                        aria-controls="mb-more-panel"
                    >More filters</button>
                </div>
            </div>

            {{--
                Active chips for every applied filter — including ones that live
                behind More filters (province, confirmed, distance, dates).
                Sticky with the toolbar so a filter is always one × away from gone.
            --}}
            @if ($hasActiveFilters)
                <div class="mb-active active-filters" role="group" aria-label="Active filters">
                    <span class="mb-active-label active-filters-label">Filtered:</span>
                    @if ($weekend)
                        <button type="button" class="chip-active" wire:click="clearWeekend">
                            <span>This weekend</span>
                            <span aria-hidden="true">×</span>
                            <span class="sr-only">. Clear this weekend filter</span>
                        </button>
                    @endif
                    @if ($family !== 'all')
                        <button type="button" class="chip-active" wire:click="clearFamily">
                            <span>{{ \App\Enums\Division::tryFrom($family)?->getLabel() ?? \App\Enums\DisciplineFamily::tryFrom($family)?->getLabel() ?? ucfirst($family) }}</span>
                            <span aria-hidden="true">×</span>
                            <span class="sr-only">. Clear discipline family filter</span>
                        </button>
                    @endif
                    @if ($novice)
                        <button type="button" class="chip-active" wire:click="clearNovice">
                            <span>New shooter</span>
                            <span aria-hidden="true">×</span>
                            <span class="sr-only">. Clear new shooter filter</span>
                        </button>
                    @endif
                    @if (filled($kind))
                        <button type="button" class="chip-active" wire:click="clearKind">
                            <span>{{ $kind === 'training' ? 'Training only' : ucfirst($kind) }}</span>
                            <span aria-hidden="true">×</span>
                            <span class="sr-only">. Clear event type filter</span>
                        </button>
                    @endif
                    @if ($confirmed)
                        <button type="button" class="chip-active" wire:click="clearConfirmed">
                            <span>Confirmed only</span>
                            <span aria-hidden="true">×</span>
                            <span class="sr-only">. Clear confirmed dates filter</span>
                        </button>
                    @endif
                    @if (filled($activeDisciplineLabel))
                        <button type="button" class="chip-active" wire:click="clearDiscipline">
                            <span>{{ $activeDisciplineLabel }}</span>
                            <span aria-hidden="true">×</span>
                            <span class="sr-only">. Clear discipline filter</span>
                        </button>
                    @endif
                    @foreach ($selectedProvinces as $slug)
                        @php $provinceLabel = \App\Enums\Province::fromUrlSlug($slug)?->getLabel() ?? $slug; @endphp
                        <button type="button" class="chip-active" wire:click="toggleProvince('{{ $slug }}')">
                            <span>{{ $provinceLabel }}</span>
                            <span aria-hidden="true">×</span>
                            <span class="sr-only">. Clear {{ $provinceLabel }} filter</span>
                        </button>
                    @endforeach
                    @if ((! $weekend) && (filled($from) || filled($to)))
                        <button type="button" class="chip-active" wire:click="clearDates">
                            <span>{{ $from ?: '…' }} → {{ $to ?: '…' }}</span>
                            <span aria-hidden="true">×</span>
                            <span class="sr-only">. Clear date range filter</span>
                        </button>
                    @endif
                    @if (filled($fee_min) || filled($fee_max))
                        <button type="button" class="chip-active" wire:click="clearFee">
                            <span>
                                @if (filled($fee_min) && filled($fee_max))
                                    R{{ $fee_min }}–R{{ $fee_max }}
                                @elseif (filled($fee_max))
                                    Up to R{{ $fee_max }}
                                @else
                                    From R{{ $fee_min }}
                                @endif
                            </span>
                            <span aria-hidden="true">×</span>
                            <span class="sr-only">. Clear entry fee filter</span>
                        </button>
                    @endif
                    @if (filled($near) || filled($lat) || filled($radius))
                        <button type="button" class="chip-active" wire:click="clearDistance">
                            <span>
                                @if (filled($near))
                                    Within {{ $radius ?: '…' }} km of {{ $near }}
                                @elseif (filled($lat))
                                    Within {{ $radius ?: '…' }} km of my location
                                @else
                                    Within {{ $radius }} km
                                @endif
                            </span>
                            <span aria-hidden="true">×</span>
                            <span class="sr-only">. Clear distance filter</span>
                        </button>
                    @endif
            </div>
        @endif
        @if ($hasActiveFilters)
            <button type="button" class="btn-clear-filters mb-toolbar-clear" wire:click="clearAll">Clear all</button>
        @endif
    </div>

        {{-- Advanced filters panel (progressive disclosure).
             Every control here still writes to the same Livewire property. --}}
        <div
            id="mb-more-panel"
            class="mb-more"
            x-show="moreOpen"
            x-cloak
            role="group"
            aria-label="Advanced filters"
        >
            <label class="field">
                <span>Near town</span>
                <input type="text" wire:model.live.debounce.400ms="near" placeholder="e.g. Centurion" autocomplete="address-level2">
            </label>
            <label class="field">
                <span>Within</span>
                <select wire:model.live="radius">
                    <option value="">Any distance</option>
                    @foreach ($radii as $km)
                        <option value="{{ $km }}">{{ $km }} km</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                <span>From</span>
                <input type="date" wire:model.live="from">
            </label>
            <label class="field">
                <span>To</span>
                <input type="date" wire:model.live="to">
            </label>
            <label class="field">
                <span>Entry fee from (R)</span>
                <input type="number" min="0" step="1" inputmode="numeric" wire:model.live.debounce.400ms="fee_min" placeholder="Any">
            </label>
            <label class="field">
                <span>Entry fee up to (R)</span>
                <input type="number" min="0" step="1" inputmode="numeric" wire:model.live.debounce.400ms="fee_max" placeholder="Any">
            </label>
            <p>Matches with no fee listed stay hidden while a fee is set.</p>

            <div class="mb-more-toggles" x-data="calendarNearGeo()">
                <button type="button" @click="locate" :disabled="locating">
                    <span x-text="locating ? 'Locating…' : 'Use my location'"></span>
                </button>
                <button type="button" wire:click="toggleConfirmed" aria-pressed="{{ $confirmed ? 'true' : 'false' }}">Confirmed dates only</button>
                <button type="button" wire:click="setKind('training')" aria-pressed="{{ $kind === 'training' ? 'true' : 'false' }}">Training only</button>
                <button type="button" class="is-choice" wire:click="clearKind" aria-pressed="{{ $kind === null || $kind === '' ? 'true' : 'false' }}">All event types</button>
                <button type="button" wire:click="toggleNovice" aria-pressed="{{ $novice ? 'true' : 'false' }}">New-shooter friendly</button>
                @auth
                    <button
                        type="button"
                        class="btn ghost"
                        wire:click="saveSearch"
                        x-data="{ saved: false }"
                        x-on:search-saved.window="saved = true; setTimeout(() => saved = false, 3000)"
                        x-text="saved ? 'Saved' : 'Save this search'"
                    >Save this search</button>
                @endauth
            </div>

        </div>

        @if (($unpinnedSkipped ?? 0) > 0)
            <p class="mb-count">
                <b>{{ $resultCount }}</b> {{ $resultCount === 1 ? 'match' : 'matches' }}
                <span class="result-count-suffix">· {{ $unpinnedSkipped }} without a map pin yet</span>
            </p>
        @endif
    @endunless

    {{--
        The match board itself. Grouped into "This weekend" / "Next weekend"
        / month buckets so the calendar reads like a national programme
        instead of a flat product grid. Empty state is dark board styling
        with recovery CTAs — same wording as the previous implementation so
        the ThisWeekendFilterTest strings remain stable.
    --}}
    @if ($events->isEmpty())
        <div class="mb-empty">
            <h3>No matches found</h3>
            @if ($provinceInvalid)
                <p class="empty">That province filter did not match a South African province. Clear the filter or pick one of the nine provinces.</p>
            @elseif ($weekend)
                <p class="empty">Nothing listed for this weekend ({{ $weekendLabel }}). Planned dates still appear when clubs publish them. Try next month or clear the filter.</p>
            @else
                <p class="empty">No matches in this window. Planned dates still appear on the calendar. They render as provisional.</p>
            @endif
            @if ($hasActiveFilters && ($weekend || filled($from) || filled($to)))
                <div class="mb-empty-actions empty-actions">
                    @if ($weekend)
                        <button type="button" class="btn ghost" wire:click="toggleWeekend">Show all upcoming</button>
                    @elseif (filled($from) || filled($to))
                        <button type="button" class="btn ghost" wire:click="clearDates">Widen the date range</button>
                    @endif
                </div>
            @endif
        </div>
    @else
        @foreach ($grouped as $group)
            <section class="mb-section" aria-labelledby="mb-section-{{ $loop->index }}">
                <div class="mb-section-head">
                    <h3 id="mb-section-{{ $loop->index }}">{{ $group['label'] }}</h3>
                    <span class="mb-section-count">{{ $group['events']->count() }} {{ $group['events']->count() === 1 ? 'match' : 'matches' }}</span>
                </div>
                <div class="mb-list">
                    @foreach ($group['events'] as $event)
                        <x-match-row :event="$event" wire:key="calendar-event-{{ $event->id }}" />
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif

    @if ($showMore)
        <a class="mb-more-link" href="{{ route('calendar') }}">All matches →</a>
    @endif
</div>

<script>
    function calendarNearGeo() {
        return {
            locating: false,
            locate() {
                if (! navigator.geolocation) return;
                this.locating = true;
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.locating = false;
                        @this.set('lat', String(pos.coords.latitude));
                        @this.set('lng', String(pos.coords.longitude));
                        @this.set('near', '');
                        if (! @this.get('radius')) {
                            @this.set('radius', '150');
                        }
                    },
                    () => { this.locating = false; },
                    { enableHighAccuracy: false, timeout: 10000 }
                );
            }
        };
    }
</script>
