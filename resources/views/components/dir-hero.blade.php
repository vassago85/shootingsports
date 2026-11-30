@props(['page', 'kicker', 'title', 'alt' => '', 'position' => null])

@php
    $url = \App\Support\PageHeroes::url($page);
    $image = filled($url) ? "--hero-image: url('".str_replace(['\\', "'"], ['/', ''], $url)."')" : null;

    if ($image !== null && filled($position)) {
        $image .= '; background-position: '.$position;
    }
@endphp

<header {{ $attributes->class('dir-hero') }}>
    <div class="dir-hero-copy">
        <p class="label">{{ $kicker }}</p>
        <h1>{{ $title }}</h1>
        @if (trim($slot) !== '')
            <div class="lede">{{ $slot }}</div>
        @endif
    </div>
    <div class="dir-hero-art" @if ($image) style="{{ $image }}" @endif @if (filled($url)) role="img" @if (filled($alt)) aria-label="{{ $alt }}" @else aria-hidden="true" @endif @endif></div>
</header>
