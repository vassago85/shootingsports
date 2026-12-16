<?php

use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    // The controller caches on file mtime; wipe between tests so a
    // stale entry from another run does not mask a regression here.
    Cache::flush();
});

it('serves the hosted integration guide at /partners/integration', function () {
    $response = $this->get(route('partners.integration'));

    $response->assertOk()
        // SEO wrapper
        ->assertSee('Partner integration — Shooting Sports', escape: false)
        // Content rendered from the markdown source
        ->assertSee('Partner payments')
        ->assertSee('POST /api/partner/v1/checkouts', escape: false)
        ->assertSee('customer_name');
});

it('renders markdown tables as real html tables with slugged heading anchors', function () {
    $html = $this->get(route('partners.integration'))->getContent();

    // GitHub-flavored markdown must produce <table>; if we silently
    // regress to vanilla commonmark the error reference below the
    // table pipe characters would come through as plain text.
    expect($html)->toContain('<table>')
        ->and($html)->toContain('<th>');

    // TOC anchors at the top of the markdown use GitHub-style slug
    // links, so headings in the rendered HTML must carry matching ids.
    expect($html)->toContain('<h2 id="how-it-works">');
});

it('is indexable so partners can find it from a web search', function () {
    $html = $this->get(route('partners.integration'))->getContent();

    // Pay-page view sets robots to noindex. This page must not, or
    // nobody will ever land on it from a search for "shooting sports
    // partner integration". Match the actual meta-tag shape rather
    // than the bare word so the docs can freely mention `noindex`
    // in prose (e.g. when documenting the embed robots header).
    expect($html)->not->toContain('content="noindex"');
});
