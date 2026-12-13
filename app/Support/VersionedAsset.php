<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * URLs for pictures that get replaced under the same file name. The
 * query string changes with the file, so browsers and proxies that
 * cached the old picture fetch the new one.
 */
class VersionedAsset
{
    public static function url(string $path): string
    {
        $path = ltrim($path, '/');
        $file = public_path($path);

        if (! is_file($file)) {
            return asset($path);
        }

        return asset($path).'?v='.substr((string) hash_file('xxh3', $file), 0, 8);
    }

    public static function mediaUrl(string $path): string
    {
        $disk = Storage::disk('media');
        $url = $disk->url($path);

        if (! $disk->exists($path)) {
            return $url;
        }

        return $url.'?v='.$disk->lastModified($path);
    }
}
