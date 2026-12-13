<?php

use App\Support\VersionedAsset;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

it('changes a built-in photo URL when the file is replaced under the same name', function () {
    $path = 'images/versioned-asset-test.jpg';
    File::put(public_path($path), 'first photo');

    try {
        $first = VersionedAsset::url($path);
        File::put(public_path($path), 'replacement photo');
        $second = VersionedAsset::url($path);
    } finally {
        File::delete(public_path($path));
    }

    expect($first)->toStartWith(asset($path).'?v=')
        ->and($second)->toStartWith(asset($path).'?v=')
        ->and($second)->not->toBe($first);
});

it('versions a media-disk photo so a re-seeded copy is fetched again', function () {
    Storage::fake('media');
    Storage::disk('media')->put('discipline-images/gong-shooting.jpg', 'photo');

    expect(VersionedAsset::mediaUrl('discipline-images/gong-shooting.jpg'))
        ->toMatch('#/discipline-images/gong-shooting\.jpg\?v=\d+$#');
});
