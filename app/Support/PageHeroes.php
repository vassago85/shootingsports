<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PageHeroes
{
    /**
     * Public pages whose hero picture staff can replace from the desk.
     *
     * @return array<string, string>
     */
    public static function pages(): array
    {
        return [
            'home' => 'Homepage',
            'matches' => 'Matches',
            'calendar' => 'Calendar',
            'clubs' => 'Clubs',
            'ranges' => 'Ranges',
            'sports' => 'Sports',
            'industry' => 'Suppliers',
            'search' => 'Search',
        ];
    }

    public static function path(string $page): ?string
    {
        if (! self::isPage($page)) {
            return null;
        }

        $stored = Setting::get(self::key($page));

        return filled($stored) ? $stored : null;
    }

    public static function url(string $page): ?string
    {
        if (! self::isPage($page)) {
            return null;
        }

        return Cache::remember(self::cacheKey($page), 3600, function () use ($page): ?string {
            $path = self::path($page);

            if ($path !== null && self::isStoredPhoto($path) && Storage::disk('media')->exists($path)) {
                return Storage::disk('media')->url($path);
            }

            return self::fallbackUrl($page);
        });
    }

    public static function save(string $page, ?string $path): void
    {
        if (! self::isPage($page)) {
            return;
        }

        $next = filled($path) ? $path : null;

        if ($next !== null && ! self::isStoredPhoto($next)) {
            return;
        }

        $previous = self::path($page);

        if ($previous !== null && $previous !== $next && self::isStoredPhoto($previous)) {
            Storage::disk('media')->delete($previous);
        }

        Setting::put(self::key($page), $next);
        Cache::forget(self::cacheKey($page));
    }

    public static function fallbackUrl(string $page): ?string
    {
        $file = self::fallbackFile($page);

        if ($file === null || ! is_file(public_path($file))) {
            return null;
        }

        return VersionedAsset::url($file);
    }

    /**
     * True when the page shows its built-in picture and that picture is
     * one of our AI photos. A staff upload is never illustrative.
     */
    public static function isIllustrative(string $page): bool
    {
        $url = self::url($page);

        return $url !== null
            && $url === self::fallbackUrl($page)
            && IllustrativePhotos::isPublicFile(self::fallbackFile($page));
    }

    private static function fallbackFile(string $page): ?string
    {
        return match ($page) {
            'home' => 'images/pages/home.jpg',
            'ranges' => 'images/pages/ranges.jpg',
            'clubs' => 'images/pages/clubs.jpg',
            'matches' => 'images/pages/sports.jpg',
            'calendar' => 'images/pages/open-range.jpg',
            'sports' => 'images/pages/gun-wall.jpg',
            'industry' => 'images/pages/industry.jpg',
            'search' => 'images/pages/search.jpg',
            default => null,
        };
    }

    public static function isStoredPhoto(string $path): bool
    {
        return str_starts_with($path, 'page-heroes/') && ! str_contains($path, '..');
    }

    private static function isPage(string $page): bool
    {
        return array_key_exists($page, self::pages());
    }

    private static function key(string $page): string
    {
        return 'page.hero.'.$page;
    }

    private static function cacheKey(string $page): string
    {
        return 'page.hero.url.'.$page;
    }
}
