<!DOCTYPE html>
<html lang="en-ZA" @if ($theme->theme) data-theme="{{ $theme->theme }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="alternate" type="application/json+oembed" href="{{ $oembedUrl }}" title="Shooting Sports oEmbed">
    <title>{{ $listingName }} results · Shooting Sports</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16.png') }}">
    @if ($theme->googleFontsHref())
        <link rel="stylesheet" href="{{ $theme->googleFontsHref() }}">
    @endif
    @vite(['resources/css/app.css'])
    <style>
        :root { {{ $theme->cssVariables() }} }
        html, body { background: var(--base); }
        .embed-shell { padding: 16px; }
    </style>
</head>
<body>
    <main id="main" class="embed-shell">
        <p class="label">
            @if ($mode === 'event')
                Results · {{ \App\Support\EventDate::short($event->starts_at) }}
            @else
                {{ $listingName }} · recent results
            @endif
        </p>
        <h1 style="margin:0 0 16px;font:700 20px/1.2 var(--f-head)">{{ $listingName }}</h1>

        @if ($mode === 'event')
            @include('public.partials.results-grouped', ['grouped' => $eventResults])
        @else
            @if ($results->isEmpty())
                <p class="empty">No recent results have been published.</p>
            @else
                <ul style="list-style:none;padding:0;margin:0;display:grid;gap:8px">
                    @foreach ($results as $row)
                        @php
                            $medal = match ($row->placing) {
                                1 => '🥇',
                                2 => '🥈',
                                3 => '🥉',
                                default => null,
                            };
                            $shooter = $row->display_name ?: ($row->user?->name ?: 'Unknown shooter');
                            $division = $row->division ?: 'Open';
                        @endphp
                        <li style="padding:10px 12px;border:1px solid var(--line);border-radius:6px;display:flex;flex-wrap:wrap;gap:10px;align-items:baseline;justify-content:space-between">
                            <span style="display:inline-flex;gap:8px;align-items:baseline">
                                <span style="font-family:var(--f-mono);font-weight:600;min-width:28px">
                                    @if ($medal)<span aria-hidden="true">{{ $medal }}</span> @endif{{ $row->placing !== null ? $row->placing : '—' }}
                                </span>
                                <span>
                                    {{ $shooter }}
                                    <span style="color:var(--slate);font-family:var(--f-mono);font-size:12px">
                                        · {{ $division }}@if ($row->discipline) · {{ $row->discipline->name }}@endif
                                    </span>
                                </span>
                            </span>
                            <span style="color:var(--slate);font-family:var(--f-mono);font-size:12px">
                                <a href="{{ route('events.results', $row->event->slug) }}" target="_blank" rel="noopener">{{ $row->event->title }}</a>
                                · {{ \App\Support\EventDate::short($row->event->starts_at) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif

        <p style="margin-top:16px">
            <a class="label" href="{{ $creditUrl }}" target="_blank" rel="noopener" style="border-bottom:1px solid var(--brass);text-decoration:none">
                @if ($mode === 'event')
                    Open full results →
                @else
                    See all results →
                @endif
            </a>
        </p>
        <p><a href="{{ $creditUrl }}" target="_blank" rel="noopener">Results by ShootingSports</a></p>
    </main>
</body>
</html>
