<x-layouts.public
    title="Shooting Sports in South Africa"
    description="Shooting sports in South Africa. Find your sport, your club and your event. Clubs, ranges and every match on one calendar."
    :branded="false"
>
    <main id="main">
        <x-page-photo page="home" class="hero home-hero" style="padding:0">
            <div class="hero-in">
                <div>
                    <p class="label">Shooting Sports</p>
                    <h1>Find your <em>sport</em>.<br>Find your <em>club</em>.<br>Find your <em>event</em>.</h1>
                    <p class="lede">Shooting events in South Africa. Every discipline, every province, one calendar.</p>
                    <p class="hero-weekend">
                        <a class="btn lime" href="{{ route('calendar', ['weekend' => 1]) }}">What's shooting this weekend?</a>
                    </p>
                    @if ($weekendDisciplines->isNotEmpty())
                        <p class="hero-hubs">
                            @foreach ($weekendDisciplines as $hub)
                                <a href="{{ route('disciplines.show', $hub->slug) }}">{{ $hub->name }} matches</a>
                            @endforeach
                        </p>
                    @endif
                </div>
                <div class="hero-rail">
                    <div class="rail-head">
                        <h2>{{ $railLabel }}</h2>
                        <a class="label" href="{{ route('calendar') }}">Full calendar</a>
                    </div>
                    @forelse ($rail as $event)
                        <a class="rail-item" href="{{ route('events.show', $event->slug) }}">
                            <div class="rail-date">
                                <span class="mo">{{ \App\Support\EventDate::monthWithYear($event->starts_at, $event->ends_at) }}</span>
                                <b>{{ \App\Support\EventDate::dayOfMonth($event->starts_at, $event->ends_at) }}</b>
                            </div>
                            <div class="rail-body">
                                <div class="t">{{ $event->title }}</div>
                                @php
                                    $railMeta = collect([
                                        $event->listedLocation(),
                                        $event->primaryDiscipline()?->name ?? $event->disciplines->first()?->name,
                                    ])->filter();
                                @endphp
                                @if ($railMeta->isNotEmpty())
                                    <div class="m">{{ $railMeta->implode(' · ') }}</div>
                                @endif
                            </div>
                        </a>
                    @empty
                        <p class="empty">No upcoming matches listed yet.</p>
                    @endforelse
                </div>
            </div>
        </x-page-photo>

        <div class="strip home-stats">
            <div class="strip-in">
                {{-- Same published club, association and series scope as /clubs. --}}
                <div><span>Matches</span><b>{{ $stats['matches'] }}</b></div>
                <div><span>Ranges</span><b>{{ $stats['ranges'] }}</b></div>
                <div><span>Disciplines</span><b>{{ $stats['disciplines'] }}</b></div>
                <div><span>Clubs</span><b>{{ $stats['directory'] }}</b></div>
            </div>
        </div>

        <section class="block home-follow">
            <div class="wrap">
                <div class="sec-head">
                    <h2>Find a club or range</h2>
                </div>
                @php
                    $clubsPhoto = \App\Support\PageHeroes::url('clubs');
                    $rangesPhoto = \App\Support\PageHeroes::url('ranges');
                @endphp
                <div class="home-choices">
                    <a @class(['has-photo' => filled($clubsPhoto)]) href="{{ route('clubs.index') }}" @if (filled($clubsPhoto)) style="--hero-image: url('{{ $clubsPhoto }}')" @endif>
                        <span class="label">Clubs and series</span>
                        <strong>Find people shooting the same sports.</strong>
                    </a>
                    <a @class(['has-photo' => filled($rangesPhoto)]) href="{{ route('ranges.index') }}" @if (filled($rangesPhoto)) style="--hero-image: url('{{ $rangesPhoto }}')" @endif>
                        <span class="label">Ranges</span>
                        <strong>Find a range near you.</strong>
                    </a>
                </div>
            </div>
        </section>

        <section class="block home-divisions" id="divisions" style="padding-top:36px">
            <div class="wrap">
                <div class="home-headrow">
                    <div class="sec-head">
                        <p class="label">Start here</p>
                        <h2>What are you interested in?</h2>
                        <p><a href="{{ route('find') }}">Not sure? Find your discipline</a></p>
                    </div>
                    <a href="{{ route('disciplines.index') }}">Explore all sports</a>
                </div>
                <div class="division-choices">
                    @foreach (\App\Enums\Division::publicCases() as $division)
                        <a @class(['division-choice', 'has-photo' => filled($division->cardPhoto())]) href="{{ route('divisions.show', $division->value) }}" @if (filled($division->cardPhoto())) style="--hero-image: url('{{ \App\Support\VersionedAsset::url($division->cardPhoto()) }}')" @endif>
                            @if (\App\Support\IllustrativePhotos::isPublicFile($division->cardPhoto()))
                                <x-photo-note class="is-top" />
                            @endif
                            <span class="kicker">Division</span>
                            <span class="nm">{{ $division->getLabel() }}</span>
                            <span class="go">Open {{ strtolower($division->getLabel()) }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($articles->isNotEmpty())
            <section class="block" id="activity">
                <div class="wrap">
                    <div class="home-headrow">
                        <div class="sec-head">
                            <p class="label">Activity</p>
                            <h2>From the range</h2>
                        </div>
                        <a href="{{ route('feed') }}">All articles</a>
                    </div>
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

        @if ($upcoming->isNotEmpty())
        <section class="block home-follow">
            <div class="wrap">
                <div class="home-headrow">
                    <div class="sec-head">
                        <p class="label">Next 30 days</p>
                        <h2>Coming up</h2>
                    </div>
                    <a href="{{ route('calendar') }}">All shooting events</a>
                </div>
                <div class="dir-list">
                    @forelse ($upcoming as $event)
                        <a class="dir-match" href="{{ route('events.show', $event->slug) }}">
                            <span class="dir-date">
                                <b>{{ \App\Support\EventDate::dayOfMonth($event->starts_at, $event->ends_at) }}</b>
                                <span>{{ \App\Support\EventDate::monthWithYear($event->starts_at, $event->ends_at) }}</span>
                            </span>
                            <span class="dir-main">
                                <strong>{{ $event->title }}</strong>
                                @php
                                    $upcomingMeta = collect([
                                        $event->listedLocation(),
                                        ($event->primaryDiscipline() ?? $event->disciplines->first())?->name,
                                    ])->filter();
                                @endphp
                                @if ($upcomingMeta->isNotEmpty())
                                    <span>{{ $upcomingMeta->implode(' · ') }}</span>
                                @endif
                            </span>
                            <span class="dir-chev" aria-hidden="true">›</span>
                        </a>
                    @empty
                        <p class="empty">No upcoming matches are listed yet.</p>
                    @endforelse
                </div>
            </div>
        </section>
        @endif

        <section class="block home-follow">
            <div class="wrap">
                @php $sportsPhoto = \App\Support\PageHeroes::url('sports'); @endphp
                <div @class(['dir-note', 'starter-note', 'has-photo' => filled($sportsPhoto)])>
                    <div>
                        <h2>New to shooting?</h2>
                        <p>Not sure where to start? Learn about the different shooting disciplines and how to get involved.</p>
                        <a class="btn dir-line" href="{{ route('disciplines.index') }}">Explore shooting sports</a>
                    </div>
                    @if (filled($sportsPhoto))
                        <div class="starter-photo" style="--hero-image: url('{{ $sportsPhoto }}')" role="img" aria-label=""></div>
                    @endif
                </div>
            </div>
        </section>
    </main>
</x-layouts.public>
