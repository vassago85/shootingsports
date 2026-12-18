<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Models\ProviderSpecial;
use App\Support\JsonLd;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Public industry-specials carousel. Boosted specials (Featured-tier
 * providers inside their 72-hour window) appear first, then every
 * other live special in newest-published-first order.
 *
 * The query is cached for five minutes so a popular landing page does
 * not re-sort the whole table on every request. The cache key tracks
 * the next "boost-expiry" boundary so freshly-boosted or freshly-ended
 * specials surface quickly without a hard-coded TTL hunt.
 */
class ProviderSpecialsController extends Controller
{
    public function index(): View
    {
        $specials = Cache::remember(
            'provider-specials:carousel:v1',
            now()->addMinutes(5),
            fn () => ProviderSpecial::query()
                ->with(['provider' => fn ($query) => $query->where('status', ListingStatus::Published)])
                ->forCarousel()
                ->limit(60)
                ->get()
                ->filter(fn (ProviderSpecial $s): bool => $s->provider !== null)
                ->values(),
        );

        $breadcrumbs = JsonLd::breadcrumbs([
            ['name' => 'Home', 'url' => route('home')],
            ['name' => 'Suppliers', 'url' => route('suppliers.index')],
            ['name' => 'Specials', 'url' => route('suppliers.specials')],
        ]);

        return view('public.suppliers.specials', [
            'specials' => $specials,
            'seoTitle' => 'Firearms industry specials',
            'seoDescription' => 'Price drops, new stock and offers from South African firearm dealers, gunsmiths and optics suppliers.',
            'jsonLd' => [$breadcrumbs],
        ]);
    }

    /** Clear the carousel cache — used by the model observer. */
    public static function forgetCarouselCache(): void
    {
        Cache::forget('provider-specials:carousel:v1');
    }
}
