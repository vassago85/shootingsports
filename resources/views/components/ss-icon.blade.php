@props(['name', 'size' => 'card'])

{{--
    Presentation icon set. Monochrome heroicon-style strokes, sized
    for use in a feature card or an inline label. The colour comes
    from currentColor so a card on a forest slide picks up lime and
    a card on a page slide picks up the forest link colour, without
    any per-icon overrides.

    Sizes: card (default, 34px lead on a feature card), flow (32px
    node on the payment-flow diagram), inline (1.1em glyph in body
    text).

    Usage (no leading < so it does not render as a component):
        x-ss-icon name="globe"
        x-ss-icon name="arrow-down" size="flow"
--}}

@php
    $paths = [
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'users' => '<path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/><path d="M17 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/><path d="M3 21v-1a6 6 0 0 1 12 0v1"/><path d="M15 21v-1a5 5 0 0 1 7-4.6"/>',
        'calendar-check' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M9 15l2 2 4-4"/>',
        'credit-card' => '<rect x="2" y="6" width="20" height="12" rx="2"/><path d="M2 10h20M6 15h4"/>',
        'building-library' => '<path d="M12 3 21 7H3Z"/><path d="M5 8v9M9 8v9M15 8v9M19 8v9M3 20h18M3 17h18"/>',
        'trophy' => '<path d="M8 4h8v4a4 4 0 0 1-8 0V4Z"/><path d="M4 6h4v2a2 2 0 0 1-4 0V6ZM16 6h4v2a2 2 0 0 1-4 0V6Z"/><path d="M12 12v4M9 20h6"/>',
        'clipboard-check' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4v2h6V4M9 13l2 2 4-4"/>',
        'receipt' => '<path d="M5 3h14v18l-3-2-3 2-3-2-3 2-2-1V3Z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'chart-bar' => '<path d="M4 20V10M10 20V4M16 20V14M22 20V7M3 20h19"/>',
        'arrow-down' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
        'envelope' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'map-pin' => '<path d="M12 22s-7-7-7-12a7 7 0 0 1 14 0c0 5-7 12-7 12Z"/><circle cx="12" cy="10" r="2.5"/>',
        'shield-check' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
        'cursor-arrow-ripple' => '<path d="M15 15 9 21l-3-9 18-6-9 9Z"/><path d="M15 15 21 21"/>',
    ];

    $sizeClass = match ($size) {
        'flow' => 'ss-icon ss-icon--flow',
        'inline' => 'ss-icon ss-icon--inline',
        default => 'ss-icon ss-icon--card',
    };
@endphp

<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" {{ $attributes->merge(['class' => $sizeClass]) }}>
    {!! $paths[$name] ?? $paths['check-circle'] !!}
</svg>
