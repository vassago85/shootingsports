<?php

namespace App\Support;

/**
 * Normalises a free-form search query into a short list of lowercased
 * tokens suitable for AND-matching with SQL LIKE.
 *
 * Rules:
 *  - trim, cap the raw query at 120 characters,
 *  - split on any whitespace,
 *  - lowercase every token,
 *  - drop tokens shorter than 2 characters,
 *  - dedupe while preserving first-seen order,
 *  - cap at 6 tokens so one query cannot explode into dozens of LIKEs.
 */
final class SearchTokens
{
    private const int MAX_QUERY_LENGTH = 120;

    private const int MIN_TOKEN_LENGTH = 2;

    private const int MAX_TOKENS = 6;

    /**
     * @return list<string>
     */
    public static function from(?string $query): array
    {
        if ($query === null) {
            return [];
        }

        $trimmed = trim($query);

        if ($trimmed === '') {
            return [];
        }

        $trimmed = mb_substr($trimmed, 0, self::MAX_QUERY_LENGTH);

        $pieces = preg_split('/\s+/u', mb_strtolower($trimmed)) ?: [];

        $tokens = [];

        foreach ($pieces as $piece) {
            if (mb_strlen($piece) < self::MIN_TOKEN_LENGTH) {
                continue;
            }

            if (in_array($piece, $tokens, true)) {
                continue;
            }

            $tokens[] = $piece;

            if (count($tokens) >= self::MAX_TOKENS) {
                break;
            }
        }

        return $tokens;
    }

    /**
     * Escape SQL LIKE wildcards so a user searching for "50%" or "a_b"
     * cannot smuggle a wildcard into the query.
     */
    public static function likePattern(string $token): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $token).'%';
    }
}
