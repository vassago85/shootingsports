{{--
    Shared results renderer.

    Props:
      $grouped  Collection<string, Collection<string, Collection<int, EventResult>>>
                shaped by EventResultsController::group().
      $showEvent (optional, default false) — prefix each discipline block with the
                event title + date (used on club/federation roll-ups where several
                matches show on one page).
--}}
@php
    /** @var \Illuminate\Support\Collection $grouped */
    $showEvent = $showEvent ?? false;
@endphp

@if ($grouped->isEmpty())
    <p class="empty">No results have been published yet.</p>
@else
    @foreach ($grouped as $discipline => $divisions)
        <div class="sec-head" style="margin-top:28px">
            <p class="label">Discipline</p>
            <h2>{{ $discipline }}</h2>
        </div>
        @foreach ($divisions as $division => $rows)
            @php
                $first = $rows->first();
                $hasFieldSize = (bool) $first?->field_size;
                $hasScore = $rows->contains(fn ($row) => filled($row->score));
            @endphp
            <div style="margin:18px 0 10px">
                <p class="label" style="margin:0 0 6px">Division</p>
                <h3 style="margin:0;font:600 18px/1.2 var(--f-head)">{{ $division }}</h3>
                @if ($hasFieldSize)
                    <p class="meta" style="font-family:var(--f-mono);font-size:12px;color:var(--slate);margin:4px 0 0">
                        Field: {{ $first->field_size }} shooter{{ $first->field_size === 1 ? '' : 's' }}
                    </p>
                @endif
            </div>
            <div class="results-table" role="region" aria-label="{{ $discipline }} {{ $division }} results" tabindex="0" style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;font-size:14px">
                    <thead>
                        <tr style="text-align:left;border-bottom:1px solid var(--line)">
                            <th scope="col" style="padding:8px 10px;font-family:var(--f-mono);font-size:12px;color:var(--slate);width:60px">#</th>
                            <th scope="col" style="padding:8px 10px;font-family:var(--f-mono);font-size:12px;color:var(--slate)">Shooter</th>
                            @if ($hasScore)
                                <th scope="col" style="padding:8px 10px;font-family:var(--f-mono);font-size:12px;color:var(--slate);text-align:right">Score</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $placing = $row->placing;
                                $isPodium = $placing !== null && $placing >= 1 && $placing <= 3;
                                $placeLabel = $placing !== null ? (string) $placing : '—';
                                $medal = match ($placing) {
                                    1 => '🥇',
                                    2 => '🥈',
                                    3 => '🥉',
                                    default => null,
                                };
                            @endphp
                            <tr style="border-bottom:1px solid var(--line){{ $isPodium ? ';background:rgba(201,163,78,0.08)' : '' }}">
                                <th scope="row" style="padding:10px;font-family:var(--f-mono);font-weight:600{{ $isPodium ? ';color:var(--brass)' : '' }}">
                                    @if ($medal)<span aria-hidden="true" style="margin-right:4px">{{ $medal }}</span>@endif{{ $placeLabel }}
                                </th>
                                <td style="padding:10px">
                                    @if ($row->user?->calendar_slug)
                                        <a href="{{ route('shooters.show', $row->user->calendar_slug) }}">{{ $row->display_name ?: $row->user->name }}</a>
                                    @else
                                        {{ $row->display_name ?: ($row->user?->name ?: 'Unknown shooter') }}
                                    @endif
                                </td>
                                @if ($hasScore)
                                    <td style="padding:10px;text-align:right;font-family:var(--f-mono)">{{ $row->score ?? '—' }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @endforeach
@endif
