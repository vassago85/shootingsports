<x-layouts.public
    title="South Africa's shooting calendar"
    description="Matches, clubs and ranges from trap to PRS, in one place. Free to list, free to use."
    :branded="false"
>
    <main id="main" class="ss-home">
        @php $homePhoto = \App\Support\PageHeroes::url('home'); @endphp
        <section @class(['ss-hero', 'has-photo' => filled($homePhoto)]) @if (filled($homePhoto)) style="--hero-image: url('{{ $homePhoto }}')" @endif>
            <div class="wrap ss-hero-grid">
                <div class="ss-hero-copy">
                    <h1>South Africa's shooting calendar</h1>
                    <p class="ss-hero-lede">Matches, clubs and ranges from trap to PRS, in one place. Free to list, free to use.</p>
                    <p class="ss-hero-jump"><a href="{{ route('calendar', ['weekend' => 1]) }}">This weekend</a></p>
                </div>
                <form class="ss-search" method="get" action="{{ route('search') }}" role="search">
                        <label class="ss-sr" for="home-q">Search</label>
                        <input id="home-q" type="search" name="q" placeholder="Club, range, match or discipline" maxlength="120">
                        <label class="ss-sr" for="home-prov">Province</label>
                        <select id="home-prov" name="province">
                            <option value="">All provinces</option>
                            @foreach (\App\Enums\Province::cases() as $province)
                                <option value="{{ $province->value }}">{{ $province->getLabel() }}</option>
                            @endforeach
                        </select>
                        <button class="btn lime" type="submit">Search</button>
                </form>
                <p class="ss-stats">
                    {{ $stats['matches'] }} matches, {{ $stats['ranges'] }} ranges and {{ $stats['directory'] }} clubs listed across {{ $stats['disciplines'] }} disciplines.
                    <span>Counts as of {{ now()->timezone('Africa/Johannesburg')->format('j F Y') }}</span>
                </p>
            </div>
        </section>

        <div class="wrap ss-home-body">
            @php
                $weekendNote = null;
                if ($rail->isNotEmpty()) {
                    $from = $rail->min('starts_at')?->timezone('Africa/Johannesburg');
                    $to = $rail->max('starts_at')?->timezone('Africa/Johannesburg');
                    if ($from && $to) {
                        $weekendNote = $from->isSameDay($to)
                            ? $from->format('j F')
                            : ($from->format('F') === $to->format('F')
                                ? $from->format('j').' to '.$to->format('j F')
                                : $from->format('j F').' to '.$to->format('j F'));
                    }
                }
            @endphp
            <div class="ss-home-split">
                <section>
                    <x-section-heading>
                        {{ $railLabel }}
                        <x-slot:aside>
                            @if ($weekendNote)
                                <a href="{{ route('calendar', ['weekend' => 1]) }}">{{ $weekendNote }}</a>
                            @endif
                        </x-slot:aside>
                    </x-section-heading>
                    <div class="ss-card ss-event-list">
                        @forelse ($rail as $event)
                            <x-event-row :event="$event" />
                        @empty
                            <p class="ss-empty">No upcoming matches listed yet.</p>
                        @endforelse
                    </div>
                </section>

                @php
                    $monthSports = $upcoming
                        ->map(fn ($event) => ($event->primaryDiscipline() ?? $event->disciplines->first())?->name)
                        ->filter()
                        ->unique()
                        ->sort()
                        ->values();
                @endphp
                <section @if ($monthSports->isNotEmpty()) x-data="{ sport: '' }" @endif>
                    <x-section-heading>
                        Next 30 days
                        <x-slot:aside>
                            <a href="{{ route('calendar') }}">Full calendar</a>
                        </x-slot:aside>
                    </x-section-heading>
                    <div class="ss-card">
                        @if ($monthSports->isNotEmpty())
                            <div class="ss-chips">
                                <button type="button" :class="{ 'is-on': sport === '' }" @click="sport = ''">All</button>
                                @foreach ($monthSports as $sportName)
                                    <button type="button" :class="{ 'is-on': sport === @js($sportName) }" @click="sport = @js($sportName)">{{ $sportName }}</button>
                                @endforeach
                            </div>
                        @endif
                        <div class="ss-table-head"><span>Date</span><span>Match</span><span>Discipline</span><span>Where</span></div>
                        @forelse ($upcoming as $event)
                            <x-event-row :event="$event" layout="table" :filterable="$monthSports->isNotEmpty()" />
                        @empty
                            <p class="ss-empty">No upcoming matches are listed yet.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <section>
                <x-section-heading>
                    Pick a discipline
                    <x-slot:aside>
                        <a href="{{ route('disciplines.index') }}">All {{ $stats['disciplines'] }} disciplines</a>
                    </x-slot:aside>
                </x-section-heading>
                <div class="ss-discipline-grid">
                    @foreach (\App\Enums\Division::publicCases() as $division)
                        @php $photo = $division->cardPhoto(); @endphp
                        <a @class(['ss-card', 'ss-discipline', 'has-photo' => filled($photo)]) href="{{ route('divisions.show', $division->value) }}" @if (filled($photo)) style="--hero-image: url('{{ \App\Support\VersionedAsset::url($photo) }}')" @endif>
                            @if (filled($photo))
                                <span class="ss-discipline-photo" role="img" aria-label="{{ $division->getLabel() }}"></span>
                            @else
                                <x-photo-slot :label="'Real match photo: '.strtolower($division->getLabel())" />
                            @endif
                            <span class="ss-discipline-copy">
                                <strong>{{ $division->getLabel() }}</strong>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>

            <div class="ss-home-cards">
                <a class="ss-card ss-link-card" href="{{ route('clubs.index') }}">
                    <strong>Clubs and associations</strong>
                    <p>{{ $stats['directory'] }} listed. Find people who shoot what you shoot.</p>
                </a>
                <a class="ss-card ss-link-card" href="{{ route('ranges.index') }}">
                    <strong>Ranges</strong>
                    <p>{{ $stats['ranges'] }} listed, with what each one caters for.</p>
                </a>
                <div class="ss-start">
                    <strong>Starting out</strong>
                    <p>Read how each sport works, find a club near you, then go and watch a match.</p>
                    <a href="{{ route('find') }}">Which sport fits me</a>
                </div>
            </div>

            @if ($articles->isNotEmpty())
                <section>
                    <x-section-heading>
                        From the range
                        <x-slot:aside>
                            <a href="{{ route('feed') }}">All articles</a>
                        </x-slot:aside>
                    </x-section-heading>
                    <div class="ss-card ss-articles">
                        @foreach ($articles as $article)
                            <article>
                                <h3>{{ $article->title }}</h3>
                                @if ($article->excerpt)
                                    <p>{{ $article->excerpt }}</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            <x-cta-band
                heading="Run a club or a match?"
                line="List it here at no cost. Shooters can add it to their calendar and enter online."
                :href="\App\Support\ListEventDestination::url(auth()->user())"
                label="List an event"
            />
        </div>
    </main>
</x-layouts.public>
