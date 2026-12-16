<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Renders `docs/partner-integration.md` at `/partners/integration` so
 * non-GitHub partners can read the engineer-facing integration guide
 * on the public site. One source of truth — the markdown file in the
 * repo — rendered with league/commonmark's GitHub-Flavored variant
 * (bundled via {@see Str::markdown()}) so the tables, fenced code,
 * and relative heading anchors in the TOC all work.
 *
 * Cache is keyed on the file's mtime, so a deploy that changes the
 * markdown invalidates the HTML without any manual bust.
 */
class PartnerIntegrationDocsController extends Controller
{
    private const string DocsPath = 'docs/partner-integration.md';

    public function __invoke(): Response
    {
        $path = base_path(self::DocsPath);

        abort_unless(File::exists($path), 404);

        $mtime = File::lastModified($path);

        $html = Cache::rememberForever(
            'partners.integration.html:'.$mtime,
            fn (): string => $this->render($path),
        );

        return response()->view('public.partners.integration', [
            'bodyHtml' => $html,
        ]);
    }

    /**
     * Read the markdown, convert to HTML, then add slug IDs to h2/h3
     * so the in-document `[Section](#section)` TOC links work. The
     * TOC is at the top of the file and references the same slugs
     * that `Str::slug()` produces.
     */
    private function render(string $path): string
    {
        $markdown = File::get($path);

        // Strip the intro-only H1 title because the Blade view already
        // renders its own page-hero heading; keeping both is a WCAG
        // "multiple h1" smell and reads as a duplicate.
        $markdown = preg_replace('/^#\s+.+$\n/m', '', $markdown, 1) ?? $markdown;

        $html = Str::markdown($markdown);

        return preg_replace_callback(
            '/<(h2|h3)>([^<]+)<\/\1>/',
            static function (array $match): string {
                [$_, $tag, $text] = $match;
                $slug = Str::slug(trim($text));

                return sprintf('<%1$s id="%2$s">%3$s</%1$s>', $tag, $slug, $text);
            },
            $html,
        ) ?? $html;
    }
}
