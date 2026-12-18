@props(['aside' => null])
<div class="ss-section-head">
    <h2>{{ $slot }}</h2>
    @if ($aside instanceof \Illuminate\View\ComponentSlot && ! $aside->isEmpty())
        <div class="ss-section-aside">{{ $aside }}</div>
    @elseif (is_string($aside) && $aside !== '')
        <span class="ss-section-aside">{{ $aside }}</span>
    @endif
</div>
