<?php

namespace App\Support\Magazines;

/**
 * Normalises one page of magazine copy for storage and search.
 * Designed PDFs mix UTF-8 with leftover Windows-1252 bytes. One
 * illegal byte makes a Unicode pattern discard the whole page.
 */
final class MagazinePageText
{
    public static function clean(string $text): string
    {
        $text = self::toUtf8($text);
        $normalised = preg_replace("/[ \t\x{00A0}]+/u", ' ', $text);

        if (! is_string($normalised)) {
            $normalised = $text;
        }

        $normalised = preg_replace("/\r\n|\r/", "\n", $normalised);
        $normalised = preg_replace("/\n{3,}/", "\n\n", $normalised);

        return trim((string) $normalised);
    }

    private static function toUtf8(string $text): string
    {
        if (mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }

        $output = '';
        $length = strlen($text);
        $index = 0;

        while ($index < $length) {
            $byte = ord($text[$index]);

            if ($byte < 0x80) {
                $output .= $text[$index];
                $index++;

                continue;
            }

            $width = match (true) {
                ($byte & 0xE0) === 0xC0 => 2,
                ($byte & 0xF0) === 0xE0 => 3,
                ($byte & 0xF8) === 0xF0 => 4,
                default => 0,
            };

            if ($width > 1 && $index + $width <= $length) {
                $sequence = substr($text, $index, $width);

                if (self::isUtf8Sequence($sequence)) {
                    $output .= $sequence;
                    $index += $width;

                    continue;
                }
            }

            $output .= self::windows1252($text[$index]);
            $index++;
        }

        return $output;
    }

    private static function isUtf8Sequence(string $sequence): bool
    {
        $width = strlen($sequence);

        for ($offset = 1; $offset < $width; $offset++) {
            if ((ord($sequence[$offset]) & 0xC0) !== 0x80) {
                return false;
            }
        }

        return mb_check_encoding($sequence, 'UTF-8');
    }

    private static function windows1252(string $byte): string
    {
        $converted = mb_convert_encoding($byte, 'UTF-8', 'Windows-1252');

        if (! is_string($converted) || ! mb_check_encoding($converted, 'UTF-8')) {
            return "\u{FFFD}";
        }

        return $converted;
    }
}
