@props(['heading', 'line', 'href', 'label'])
<section class="ss-cta">
    <div>
        <h2>{{ $heading }}</h2>
        <p>{{ $line }}</p>
    </div>
    <a class="btn lime" href="{{ $href }}">{{ $label }}</a>
</section>
