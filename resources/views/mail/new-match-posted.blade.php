<x-mail::message>
# New match: {{ $event->title }}

Hi {{ $user->name }},

A match was just posted that matches a club, range, or sport you follow, or a search you saved.

@php
    $when = $event->starts_at?->copy()->timezone('Africa/Johannesburg');
    $venueName = $event->venue?->name;
    $venueTown = $event->venue?->town;
@endphp

- **When:** {{ $when?->format('l, j F Y')
    .($event->all_day ? '' : ' · '.$when?->format('H:i')) }}
@if ($venueName)
- **Where:** {{ $venueName }}{{ $venueTown ? ' · '.$venueTown : '' }}
@endif

<x-mail::button :url="route('events.show', $event->slug)">
Open the match
</x-mail::button>

@include('mail.partials.footer-marketing', ['category' => 'match alert'])
</x-mail::message>
