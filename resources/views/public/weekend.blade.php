@php
    $title = $province
        ? 'Shooting this weekend in '.$province->getLabel()
        : 'Shooting this weekend';
    $metaPlace = $town ?: $province?->getLabel() ?? 'South Africa';
    $description = 'Shooting events in '.$metaPlace.' this weekend ('.$weekendLabel.'). Dates and venues from the national register.';
@endphp
<x-layouts.public
    :title="$title"
    :description="$description"
>
    <main id="main">
        <section class="page-hero">
            <div class="wrap" style="max-width:820px">
                <p class="label">This weekend · {{ $weekendLabel }}</p>
                <h1>{{ $title }}</h1>
                <p class="lede">
                    Pick a province to see what is on near you, or
                    <a href="{{ $calendarUrl }}">open the full calendar</a>.
                </p>

                <form method="get" action="{{ route('weekend') }}" class="weekend-picker" aria-label="Pick where you shoot">
                    <div class="weekend-picker-field">
                        <label for="weekend-province">Province</label>
                        <select id="weekend-province" name="province" onchange="this.form.submit()">
                            <option value="">Anywhere in South Africa</option>
                            @foreach ($provinces as $slug => $label)
                                <option value="{{ $slug }}" @selected($provinceSlug === $slug)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($province && ! empty($towns))
                        <div class="weekend-picker-field">
                            <label for="weekend-town">Town</label>
                            <select id="weekend-town" name="town" onchange="this.form.submit()">
                                <option value="">Any town in {{ $province->getLabel() }}</option>
                                @foreach ($towns as $townOption)
                                    <option value="{{ $townOption }}" @selected($town === $townOption)>{{ $townOption }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    {{-- Fallback submit for keyboard / no-JS users. --}}
                    <noscript>
                        <button type="submit" class="btn">Update</button>
                    </noscript>
                </form>
            </div>
        </section>

        <section class="block">
            <div class="wrap" style="max-width:820px">
                @forelse ($events as $event)
                    <x-match-row :event="$event" wire:key="weekend-event-{{ $event->id }}" />
                    @if ($loop->last)
                        <x-match-disclaimer />
                    @endif
                @empty
                    <div class="empty-state" role="status">
                        <p class="empty">
                            @if ($town)
                                No events this weekend in {{ $town }}.
                            @elseif ($province)
                                No events this weekend in {{ $province->getLabel() }}.
                            @else
                                No events this weekend.
                            @endif
                        </p>
                        <p class="empty-actions">
                            <a class="btn ghost" href="{{ $calendarUrl }}">Open the full calendar</a>
                        </p>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Existing sponsorship placement; hides itself when no slot
             is filled, so an unsold week never leaves a gap or a house
             pitch at the top of the list. --}}
        <section class="block" aria-label="Sponsored">
            <div class="wrap" style="max-width:820px">
                <x-ad-slot page="calendar" placement-slot="leaderboard" :limit="1" class="ss-partner--tight" hide-when-vacant />
            </div>
        </section>
    </main>
</x-layouts.public>
