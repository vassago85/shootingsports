<x-layouts.public
    title="South Africa's shooting calendar"
    description="Matches, clubs and ranges from trap to PRS, in one place. Free to list, free to use."
    :branded="false"
>
    <main id="main" class="ss-home">
        @php
            $homePhoto = \App\Support\PageHeroes::url('home');
            $clubsPhoto = \App\Support\PageHeroes::url('clubs');
            $rangesPhoto = \App\Support\PageHeroes::url('ranges');
        @endphp
        <section @class(['ss-photo-hero', 'has-photo' => filled($homePhoto)]) @if (filled($homePhoto)) style="--hero-image: url('{{ $homePhoto }}')" @endif>
            <div class="wrap ss-hero-grid">
                <div class="ss-hero-copy">
                    <p class="ss-kicker">The SA register</p>
                    <h1>South Africa's <span>shooting calendar</span></h1>
                    <p class="ss-hero-lede">Matches, clubs and ranges from trap to PRS, in one place. Free to list, free to use.</p>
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
                </div>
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
                <aside class="ss-hero-panel">
                    <x-section-heading>
                        {{ $railLabel }}
                        <x-slot:aside>
                            @if ($weekendNote)
                                <a href="{{ route('calendar', ['weekend' => 1]) }}">{{ $weekendNote }}</a>
                            @else
                                <a href="{{ route('calendar', ['weekend' => 1]) }}">This weekend</a>
                            @endif
                            <a href="{{ route('calendar') }}">Full calendar</a>
                        </x-slot:aside>
                    </x-section-heading>
                    @forelse ($rail as $event)
                        <x-event-row :event="$event" />
                    @empty
                        <p class="ss-empty">No upcoming matches listed yet.</p>
                    @endforelse
                </aside>
            </div>
        </section>

        <section class="ss-stats-strip" aria-label="Register counts">
            <div class="wrap">
                <p><strong>{{ $stats['matches'] }}</strong><span>Matches</span></p>
                <p><strong>{{ $stats['ranges'] }}</strong><span>Ranges</span></p>
                <p><strong>{{ $stats['directory'] }}</strong><span>Clubs</span></p>
                <p><strong>{{ $stats['disciplines'] }}</strong><span>Disciplines</span></p>
                <p class="ss-stats-asof">As of {{ now()->timezone('Africa/Johannesburg')->format('j F Y') }}</p>
            </div>
        </section>

        <div class="wrap ss-home-body">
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
                <p class="ss-home-note">Most listings are in the Western Cape so far. Run a match elsewhere, <a href="{{ \App\Support\ListEventDestination::url(auth()->user()) }}">add it here</a>.</p>
            </section>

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
                        <a @class(['ss-photo-card', 'has-photo' => filled($photo)]) href="{{ route('divisions.show', $division->value) }}" @if (filled($photo)) style="--hero-image: url('{{ \App\Support\VersionedAsset::url($photo) }}')" @endif>
                            <span class="ss-photo-card-copy">
                                <strong>{{ $division->getLabel() }}</strong>
                                <span class="ss-see">See matches</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>

            <div class="ss-home-cards">
                <a @class(['ss-band-card', 'has-photo' => filled($clubsPhoto)]) href="{{ route('clubs.index') }}" @if (filled($clubsPhoto)) style="--hero-image: url('{{ $clubsPhoto }}')" @endif>
                    <span class="ss-kicker">{{ $stats['directory'] }} clubs listed</span>
                    <strong>Clubs and associations</strong>
                    <span>Find people who shoot what you shoot.</span>
                </a>
                <a @class(['ss-band-card', 'has-photo' => filled($rangesPhoto)]) href="{{ route('ranges.index') }}" @if (filled($rangesPhoto)) style="--hero-image: url('{{ $rangesPhoto }}')" @endif>
                    <span class="ss-kicker">{{ $stats['ranges'] }} listed</span>
                    <strong>Ranges</strong>
                    <span>What each one caters for.</span>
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
