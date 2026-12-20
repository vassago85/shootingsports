<x-mail::message>
@if ($kind === 'entered')
# New entry: {{ $event->title }}

{{ $who }} entered this match.
@elseif ($kind === 'withdrawn')
# Entry withdrawn: {{ $event->title }}

{{ $who }} withdrew from this match.
@else
# Team entry: {{ $event->title }}

{{ $who }} sent a team entry.
@endif

Hi {{ $director->name }},

You asked to hear when someone signs up for a match at a club you run.

<x-mail::button :url="route('events.show', $event->slug)">
Open the match
</x-mail::button>

@include('mail.partials.footer-transactional')
</x-mail::message>
