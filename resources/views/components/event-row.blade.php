@props(['event', 'layout' => 'stack', 'filterable' => false])
@php
    $when = $event->starts_at?->timezone('Africa/Johannesburg');
    $discipline = ($event->primaryDiscipline() ?? $event->disciplines->first())?->name;
    $venue = $event->venue;
    $town = $venue?->town ?: $venue?->name;
    $province = $venue?->province;
    $fullPlace = collect([$town, $province?->getLabel()])->filter()->implode(', ');
    $shortPlace = collect([$town, $province?->code()])->filter()->implode(', ');
    if ($fullPlace === '') {
        $fullPlace = 'Venue TBC';
        $shortPlace = 'Venue TBC';
    }
    $fullLine = $discipline ? $discipline.' at '.$fullPlace : $fullPlace;
    $shortLine = $discipline ? $discipline.' at '.$shortPlace : $shortPlace;
@endphp
<a
    class="ss-event ss-event-{{ $layout }}"
    href="{{ route('events.show', $event->slug) }}"
    @if ($filterable) x-show="sport === '' || sport === @js($discipline ?? '')" @endif
>
    @if ($layout === 'table')
        <span class="ss-event-when">{{ $when?->format('D j M') }}</span>
        <span class="ss-event-title">{{ $event->title }}</span>
        <span>@if ($discipline)<x-discipline-tag :label="$discipline" />@endif</span>
        <span class="ss-event-where"><span class="ss-where-full">{{ $fullPlace }}</span><span class="ss-where-short">{{ $shortPlace }}</span></span>
    @else
        <span class="ss-date-block">
            <span>{{ $when?->format('D') }}</span>
            <b>{{ $when?->format('j') }}</b>
        </span>
        <span class="ss-event-copy">
            <span class="ss-event-title">{{ $event->title }}</span>
            <span class="ss-event-meta"><span class="ss-where-full">{{ $fullLine }}</span><span class="ss-where-short">{{ $shortLine }}</span></span>
        </span>
    @endif
</a>
