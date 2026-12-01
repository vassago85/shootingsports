<x-mail::message>
# Matches for you this week

Hi {{ $user->name }},

Here are the matches coming up in the next week for the clubs and sports you follow.

@foreach ($events as $event)
@php
    $when = $event->starts_at?->copy()->timezone('Africa/Johannesburg');
    $venueName = $event->venue?->name;
@endphp
**{{ $event->title }}**
{{ $when?->format('D j M') }}{{ $venueName ? ' · '.$venueName : '' }}
[{{ $event->title }}]({{ route('events.show', $event->slug) }})

@endforeach

<x-mail::button :url="route('calendar')">
Open the calendar
</x-mail::button>

@include('mail.partials.footer-marketing', ['category' => 'weekly digest'])
</x-mail::message>
