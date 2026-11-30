@php
    $moreFiltersOpen = filled($near ?? null) || filled($lat ?? null) || filled($radius ?? null) || filled($from ?? null) || filled($to ?? null) || filled($province ?? null) || $confirmed || filled($fee_min ?? null) || filled($fee_max ?? null);
@endphp

<div x-data="{ moreOpen: {{ $moreFiltersOpen ? 'true' : 'false' }} }">
    <div class="mb-toolbar">
        <div class="mb-toolbar-in">
            <p class="sr-only" role="status" aria-live="polite" aria-atomic="true">{{ $resultCount }} {{ $resultCount === 1 ? 'match' : 'matches' }} shown</p>
            <p class="sr-only" wire:loading role="status">Updating matches…</p>
            <h2 class="mb-toolbar-title">
                Matches
                <small>
                    {{ $resultCount }} upcoming {{ $resultCount === 1 ? 'match' : 'matches' }} this month
                    @if ($hasActiveFilters)
                        <span class="result-count-suffix">· filtered</span>
                    @endif
                </small>
            </h2>
            <div class="view-toggle" role="group" aria-label="Matches view">
                <a href="{{ $this->listUrl() }}" aria-pressed="false">List</a>
                <a href="{{ $this->monthUrl() }}" aria-pressed="true">Month</a>
                <a href="{{ $this->mapUrl() }}" aria-pressed="false">Map</a>
            </div>

            <div class="mb-toolbar-chips filters" role="group" aria-label="Primary match filters">
                <span class="mb-chip-field">
                    <span class="mb-chip-label" id="month-when-label">When</span>
                    <button type="button" class="mb-chip" wire:click="toggleWeekend" aria-pressed="{{ $weekend ? 'true' : 'false' }}" aria-describedby="month-when-label">This weekend</button>
                </span>

                <span class="mb-chip-field">
                    <span class="mb-chip-label" id="month-sport-label">Sport</span>
                    <label class="mb-chip-select">
                        <span class="sr-only">Sport family</span>
                        <select wire:model.live="family" aria-labelledby="month-sport-label">
                            <option value="all">All sports</option>
                            @foreach ($families as $item)
                                <option value="{{ $item->value }}">{{ $item->getLabel() }}</option>
                            @endforeach
                        </select>
                    </label>
                </span>

                <span class="mb-chip-field">
                    <span class="mb-chip-label" id="month-where-label">Where</span>
                    <label class="mb-chip-select">
                        <span class="sr-only">Province</span>
                        <select
                            aria-labelledby="month-where-label"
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
                    aria-controls="mb-month-more-panel"
                >More filters</button>
            </div>
        </div>

        @if ($hasActiveFilters)
            <div class="mb-active active-filters" role="group" aria-label="Active filters">
                <span class="mb-active-label active-filters-label">Filtered:</span>
                @if ($family !== 'all')
                    <button type="button" class="chip-active" wire:click="clearFamily">
                        <span>{{ \App\Enums\Division::tryFrom($family)?->getLabel() ?? \App\Enums\DisciplineFamily::tryFrom($family)?->getLabel() ?? ucfirst($family) }}</span>
                        <span aria-hidden="true">×</span>
                    </button>
                @endif
                @if ($novice)
                    <button type="button" class="chip-active" wire:click="clearNovice">
                        <span>New shooter</span>
                        <span aria-hidden="true">×</span>
                    </button>
                @endif
                @if ($confirmed)
                    <button type="button" class="chip-active" wire:click="clearConfirmed">
                        <span>Confirmed only</span>
                        <span aria-hidden="true">×</span>
                    </button>
                @endif
                @if ($weekend)
                    <button type="button" class="chip-active" wire:click="clearWeekend">
                        <span>This weekend{{ $weekendLabel ? ' · '.$weekendLabel : '' }}</span>
                        <span aria-hidden="true">×</span>
                        <span class="sr-only">Clear this weekend filter</span>
                    </button>
                @endif
                @if (filled($activeDisciplineLabel))
                    <button type="button" class="chip-active" wire:click="clearDiscipline">
                        <span>{{ $activeDisciplineLabel }}</span>
                        <span aria-hidden="true">×</span>
                    </button>
                @endif
                @foreach ($selectedProvinces as $slug)
                    @php $provinceLabel = \App\Enums\Province::fromUrlSlug($slug)?->getLabel() ?? $slug; @endphp
                    <button type="button" class="chip-active" wire:click="toggleProvince('{{ $slug }}')">
                        <span>{{ $provinceLabel }}</span>
                        <span aria-hidden="true">×</span>
                    </button>
                @endforeach
                @if (filled($from) || filled($to))
                    <button type="button" class="chip-active" wire:click="clearDates">
                        <span>{{ $from ?: '…' }} → {{ $to ?: '…' }}</span>
                        <span aria-hidden="true">×</span>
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
                    </button>
                @endif
            </div>
        @endif
        @if ($hasActiveFilters)
            <button type="button" class="btn-clear-filters mb-toolbar-clear" wire:click="clearAll">Clear all</button>
        @endif
    </div>

    <div
        id="mb-month-more-panel"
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
            <button type="button" wire:click="toggleNovice" aria-pressed="{{ $novice ? 'true' : 'false' }}">New-shooter friendly</button>
        </div>

    </div>

    <div class="month-nav">
        <h2 class="month-nav-label">{{ $monthLabel }}</h2>
        <div class="month-nav-actions">
            <button type="button" class="btn ghost" wire:click="previousMonth" aria-label="Previous month">←</button>
            <button type="button" class="btn ghost" wire:click="goToday">Today</button>
            <button type="button" class="btn ghost" wire:click="nextMonth" aria-label="Next month">→</button>
        </div>
    </div>

    <div class="month-cal" role="grid" aria-label="{{ $monthLabel }} match calendar">
        <div class="month-cal-head" role="row">
            @foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $dow)
                <div role="columnheader">{{ $dow }}</div>
            @endforeach
        </div>
        <div class="month-cal-body">
            @foreach ($days as $day)
                <div
                    class="month-cal-day {{ $day['inMonth'] ? '' : 'is-outside' }} {{ $day['isToday'] ? 'is-today' : '' }}"
                    role="gridcell"
                    aria-label="{{ $day['date']->format('j F Y') }}"
                    wire:key="month-day-{{ $day['key'] }}"
                >
                    <span class="month-cal-num">{{ $day['date']->format('j') }}</span>
                    @php
                        $dayEvents = $day['events'];
                        $shown = $dayEvents->take(3);
                        $more = $dayEvents->count() - $shown->count();
                        $dayCount = $dayEvents->count();
                    @endphp
                    @if ($day['inMonth'] && $dayCount > 0)
                        <a class="month-cal-agenda" href="{{ route('calendar', array_filter(['from' => $day['key'], 'to' => $day['key'], 'province' => $province, 'discipline' => $discipline, 'weekend' => $weekend ? '1' : null])) }}">{{ $dayCount }} {{ $dayCount === 1 ? 'event' : 'events' }}</a>
                    @endif
                    <ul class="month-cal-chips">
                        @foreach ($shown as $event)
                            <li wire:key="month-{{ $day['key'] }}-{{ $event->id }}">
                                <a href="{{ route('events.show', $event->slug) }}" title="{{ $event->title }}">
                                    <span class="chip-title">{{ \Illuminate\Support\Str::limit($event->title, 28) }}</span>
                                    @if ($event->venue?->town)
                                        <span class="chip-town">{{ $event->venue->town }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                        @if ($more > 0)
                            <li class="month-cal-more">
                                <a href="{{ route('calendar', ['from' => $day['key'], 'to' => $day['key']]) }}">+{{ $more }} more</a>
                            </li>
                        @endif
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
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
