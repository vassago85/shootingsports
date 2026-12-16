{{--
    Recent results teaser for clubs/show + federations/show.

    Props:
      $recentResults  Collection<int, EventResult>  (already scoped + ordered)
      $moreUrl        string                        (href for "See all results")
--}}
@php
    /** @var \Illuminate\Support\Collection $recentResults */
@endphp

@if ($recentResults->isNotEmpty())
    <div class="sec-head" style="margin-top:36px">
        <p class="label">Recent results</p>
        <h2>Latest podiums &amp; finishes</h2>
    </div>
    <ul class="results-recent" style="list-style:none;padding:0;margin:0 0 16px;display:grid;gap:8px">
        @foreach ($recentResults as $row)
            @php
                $placing = $row->placing;
                $medal = match ($placing) {
                    1 => '🥇',
                    2 => '🥈',
                    3 => '🥉',
                    default => null,
                };
                $shooterLabel = $row->display_name ?: ($row->user?->name ?: 'Unknown shooter');
                $disciplineLabel = $row->discipline?->name;
                $divisionLabel = $row->division ?: 'Open';
            @endphp
            <li style="padding:10px 12px;border:1px solid var(--line);border-radius:6px;display:flex;flex-wrap:wrap;gap:10px;align-items:baseline;justify-content:space-between">
                <span style="display:inline-flex;gap:8px;align-items:baseline">
                    <span style="font-family:var(--f-mono);font-weight:600;min-width:28px">
                        @if ($medal)<span aria-hidden="true">{{ $medal }}</span> @endif{{ $placing !== null ? $placing : '—' }}
                    </span>
                    <span>
                        @if ($row->user?->calendar_slug)
                            <a href="{{ route('shooters.show', $row->user->calendar_slug) }}">{{ $shooterLabel }}</a>
                        @else
                            {{ $shooterLabel }}
                        @endif
                        <span style="color:var(--slate);font-family:var(--f-mono);font-size:12px">
                            · {{ $divisionLabel }}@if ($disciplineLabel) · {{ $disciplineLabel }}@endif
                        </span>
                    </span>
                </span>
                <span style="color:var(--slate);font-family:var(--f-mono);font-size:12px">
                    <a href="{{ route('events.results', $row->event->slug) }}">{{ $row->event->title }}</a>
                    · {{ \App\Support\EventDate::short($row->event->starts_at) }}
                </span>
            </li>
        @endforeach
    </ul>
    <p style="margin:0 0 28px">
        <a class="label" href="{{ $moreUrl }}" style="text-decoration:none;border-bottom:1px solid var(--brass)">See all results →</a>
    </p>
@endif
