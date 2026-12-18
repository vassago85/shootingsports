<x-layouts.public :title="$seoTitle" :description="$seoDescription" :json-ld="$jsonLd">
    <main id="main">
        <div class="wrap">
            <header class="dir-hero">
                <div class="dir-hero-copy">
                    <p class="label">Suppliers</p>
                    <h1>Specials</h1>
                    <div class="lede">
                        <p>
                            Price drops, new stock, and time-bound offers from South African
                            dealers, gunsmiths and optics suppliers. Boosted specials appear first.
                        </p>
                    </div>
                </div>
            </header>
        </div>

        <section class="block" style="padding-top:0">
            <div class="wrap">
                @if ($specials->isEmpty())
                    <div class="empty">
                        <p>No live specials right now. Check back soon.</p>
                        <p style="margin-top:10px">
                            <a class="btn ghost" href="{{ route('suppliers.index') }}">Browse industry listings</a>
                        </p>
                    </div>
                @else
                    <ul class="specials-carousel">
                        @foreach ($specials as $special)
                            <li @class(['special-card', 'special-card-boosted' => $special->isBoosted()])>
                                @if ($special->isBoosted())
                                    <span class="special-boost-badge" aria-label="Boosted">★ Boosted</span>
                                @endif
                                @if ($special->imageUrl())
                                    <img src="{{ $special->imageUrl() }}" alt="" loading="lazy" class="special-image">
                                @endif
                                <div class="special-meta">
                                    <a href="{{ route('suppliers.show', $special->provider->slug) }}" class="special-provider">
                                        @if ($special->provider->logoUrl())
                                            <img src="{{ $special->provider->logoUrl() }}" alt="" class="special-provider-logo">
                                        @endif
                                        <span>{{ $special->provider->name }}</span>
                                    </a>
                                    <h2 class="special-title">{{ $special->title }}</h2>
                                    <p class="special-body">{{ $special->body }}</p>
                                    @if ($special->external_url)
                                        <a class="btn" href="{{ $special->external_url }}" rel="noopener nofollow">View offer</a>
                                    @endif
                                    <p class="special-published">
                                        Posted {{ $special->published_at?->timezone('Africa/Johannesburg')->diffForHumans() }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </main>
</x-layouts.public>
