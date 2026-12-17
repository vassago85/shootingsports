<div class="foot-news">
    @if ($joined)
        <p class="foot-news-done" role="status">You're on the list.</p>
    @else
        <form wire:submit="subscribe">
            <label for="newsletter-email">Newsletter</label>
            <div class="hp" aria-hidden="true">
                <label for="newsletter-company">Company website</label>
                <input type="text" id="newsletter-company" wire:model="company_website" tabindex="-1" autocomplete="off">
            </div>
            <div class="foot-news-row">
                <input
                    id="newsletter-email"
                    type="email"
                    wire:model="email"
                    placeholder="Email address"
                    autocomplete="email"
                    required
                    maxlength="255"
                >
                <button type="submit" wire:loading.attr="disabled" wire:target="subscribe">
                    <span wire:loading.remove wire:target="subscribe">Subscribe</span>
                    <span wire:loading wire:target="subscribe">Subscribing</span>
                </button>
            </div>
            @error('email')
                <p class="foot-news-error">{{ $message }}</p>
            @enderror
        </form>
    @endif
</div>
