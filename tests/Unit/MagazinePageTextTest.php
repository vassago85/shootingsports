<?php

use App\Support\Magazines\MagazinePageText;

it('keeps a page that mixes utf-8 with a windows-1252 bullet', function () {
    $page = "The world\u{2019}s finest\n2026 \x95 ISSUE   shooters";

    expect(MagazinePageText::clean($page))->toBe("The world’s finest\n2026 • ISSUE shooters");
});

it('leaves valid utf-8 magazine copy unchanged apart from spacing', function () {
    expect(MagazinePageText::clean("  Proteas   on\ttarget  "))->toBe('Proteas on target');
});
