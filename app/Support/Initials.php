<?php

namespace App\Support;

class Initials
{
    /**
     * Up to two capital letters for a placeholder mark. Punctuation and
     * one-letter joiners ("Lock 'n Load", "Guns & Ammo") are skipped.
     */
    public static function from(string $name): string
    {
        $words = collect(preg_split('/\s+/u', trim($name)) ?: [])
            ->map(fn (string $word): string => (string) preg_replace('/[^\p{L}\p{N}]/u', '', $word))
            ->filter(fn (string $word): bool => $word !== '');

        $meaningful = $words->filter(fn (string $word): bool => mb_strlen($word) > 1);

        return ($meaningful->isNotEmpty() ? $meaningful : $words)
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }
}
