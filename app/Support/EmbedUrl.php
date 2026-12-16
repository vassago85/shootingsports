<?php

namespace App\Support;

class EmbedUrl
{
    public const KIND_CALENDAR = 'calendar';

    public const KIND_RESULTS = 'results';

    /**
     * @var list<string>
     */
    public const QUERY_KEYS = [
        'club',
        'organisation',
        'venue',
        'shooter',
        'discipline',
        'province',
        'event',
        'accent',
        'color',
        'bg',
        'ink',
        'font',
        'theme',
        'height',
    ];

    /**
     * Paths this helper recognises, keyed by their `kind`. Each path
     * defines the shape of a valid embed URL — oEmbed requests for
     * anything else 404 instead of looking up a listing.
     *
     * @var array<string, string>
     */
    private const KIND_PATHS = [
        self::KIND_CALENDAR => '/embed/calendar',
        self::KIND_RESULTS => '/embed/results',
    ];

    /**
     * @param  array<string, string>  $query
     */
    public function __construct(
        public string $url,
        public array $query,
        public int $height,
        public string $kind = self::KIND_CALENDAR,
    ) {}

    /**
     * Backward-compatible alias — the first embed (calendar) referred
     * to this as `calendarUrl`; keeping the property name works for
     * every caller that still reads it.
     */
    public function __get(string $name): ?string
    {
        if ($name === 'calendarUrl') {
            return $this->url;
        }

        return null;
    }

    public static function fromString(string $url): ?self
    {
        $parts = parse_url(trim($url));

        if ($parts === false) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');

        if ($host === '' || ! in_array($host, self::allowedHosts(), true)) {
            return null;
        }

        $path = rtrim($parts['path'] ?? '', '/') ?: '/';
        $kind = array_search($path, self::KIND_PATHS, true);

        if ($kind === false) {
            return null;
        }

        parse_str($parts['query'] ?? '', $raw);

        $query = [];

        foreach (self::QUERY_KEYS as $key) {
            if (! array_key_exists($key, $raw)) {
                continue;
            }

            $value = $raw[$key];

            if (! is_string($value) && ! is_numeric($value)) {
                continue;
            }

            $value = trim((string) $value);

            if ($value === '') {
                continue;
            }

            $clean = self::sanitizeQueryValue($key, $value);

            if ($clean === null) {
                continue;
            }

            $query[$key] = $clean;
        }

        $height = isset($query['height']) ? (int) $query['height'] : 520;
        $height = max(320, min(1600, $height));

        $canonical = url(self::KIND_PATHS[$kind]);

        if ($query !== []) {
            $canonical .= '?'.http_build_query($query);
        }

        return new self($canonical, $query, $height, (string) $kind);
    }

    /**
     * @return list<string>
     */
    private static function allowedHosts(): array
    {
        $hosts = [];

        foreach ([config('app.url'), request()->getSchemeAndHttpHost()] as $base) {
            $host = strtolower((string) parse_url((string) $base, PHP_URL_HOST));

            if ($host === '') {
                continue;
            }

            $hosts[] = $host;
            $hosts[] = str_starts_with($host, 'www.') ? substr($host, 4) : 'www.'.$host;
        }

        return array_values(array_unique($hosts));
    }

    private static function sanitizeQueryValue(string $key, string $value): ?string
    {
        if (in_array($key, ['accent', 'color', 'bg', 'ink'], true)) {
            return EmbedTheme::hex($value);
        }

        if ($key === 'font') {
            $font = strtolower($value);

            return array_key_exists($font, EmbedTheme::FONTS) ? $font : null;
        }

        if ($key === 'theme') {
            $theme = strtolower($value);

            return in_array($theme, ['light', 'dark'], true) ? $theme : null;
        }

        if ($key === 'height') {
            return (string) max(320, min(1600, (int) $value));
        }

        return $value;
    }
}
