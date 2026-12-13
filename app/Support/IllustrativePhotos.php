<?php

namespace App\Support;

/**
 * Photos we generated with AI. Wherever one is shown it carries an
 * "Illustrative photo" label, as the Terms of Use promise. A staff
 * upload replacing one of these is a real photo and gets no label.
 */
final class IllustrativePhotos
{
    public const string LABEL = 'Illustrative photo';

    /**
     * Paths under public/.
     *
     * @var list<string>
     */
    private const array PUBLIC_FILES = [
        'images/disciplines/action-defensive.jpg',
        'images/disciplines/bisley.jpg',
        'images/disciplines/elr.jpg',
        'images/disciplines/gong-shooting.jpg',
        'images/disciplines/ipsc-practical.jpg',
        'images/disciplines/multigun.jpg',
        'images/disciplines/nrl-hunter.jpg',
        'images/disciplines/precision-rifle.jpg',
        'images/disciplines/steel-challenge.jpg',
        'images/divisions/bolt-action-rifle.jpg',
        'images/pages/home.jpg',
    ];

    /**
     * Sport header copies DisciplineSeeder publishes to the media disk
     * from the AI heroes in database/seeders/data.
     *
     * @var list<string>
     */
    private const array MEDIA_FILES = [
        'discipline-images/elr.jpg',
        'discipline-images/gong-shooting.jpg',
        'discipline-images/ipsc-practical.jpg',
        'discipline-images/multigun.jpg',
        'discipline-images/nrl-hunter.jpg',
        'discipline-images/precision-rifle.jpg',
        'discipline-images/steel-challenge.jpg',
    ];

    public static function isPublicFile(?string $path): bool
    {
        return $path !== null && in_array(ltrim($path, '/'), self::PUBLIC_FILES, true);
    }

    public static function isMediaFile(?string $path): bool
    {
        return $path !== null && in_array($path, self::MEDIA_FILES, true);
    }
}
