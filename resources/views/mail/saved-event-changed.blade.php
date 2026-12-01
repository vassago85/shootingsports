<x-mail::message>
# {{ $cancelled ? 'Cancelled' : 'Change to a saved match' }}: {{ $event->title }}

Hi {{ $user->name }},

@if ($cancelled)
A match you saved has been cancelled.
@else
Something changed on a match you saved. Here is what moved:
@endif

@foreach ($changes as $change)
- **{{ $change['label'] }}:** {{ $change['from'] }} → {{ $change['to'] }}
@endforeach

<x-mail::button :url="route('events.show', $event->slug)">
Open the match
</x-mail::button>

@include('mail.partials.footer-marketing', ['category' => 'saved-event change alerts'])
</x-mail::message>
