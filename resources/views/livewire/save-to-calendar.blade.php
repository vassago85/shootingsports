<button
    type="button"
    class="{{ $variant === 'button' ? 'btn ghost' : 'dope-save' }}"
    wire:click="toggle"
    aria-pressed="{{ $saved ? 'true' : 'false' }}"
>
    {{ $saved ? 'Saved to my account' : 'Save to my Shooting Sports account' }}
    @if ($atLimit)
        <x-pro-badge />
        <span class="sr-only">Free saved-match limit reached. Pro removes it.</span>
    @endif
</button>
