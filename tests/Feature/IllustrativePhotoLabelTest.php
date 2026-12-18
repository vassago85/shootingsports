<?php

use App\Enums\DisciplineFamily;
use App\Models\Discipline;
use App\Support\PageHeroes;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
});

it('knows which sport photos are our AI photos', function (string $slug, DisciplineFamily $family, ?string $imagePath, bool $illustrative) {
    $sport = Discipline::factory()->create(['slug' => $slug, 'family' => $family, 'image_path' => $imagePath]);

    expect($sport->heroPhotoIsIllustrative())->toBe($illustrative);
})->with([
    'own AI tile' => ['ipsc-practical', DisciplineFamily::Handgun, null, true],
    'seeder copy of an AI header' => ['ipsc-practical', DisciplineFamily::Handgun, 'discipline-images/ipsc-practical.jpg', true],
    'staff upload replaces the AI photo' => ['ipsc-practical', DisciplineFamily::Handgun, 'discipline-images/01HXUPLOAD.jpg', false],
    'rifle family photo is a real range photo' => ['benchrest', DisciplineFamily::Rifle, null, false],
    'shotgun family photo is not' => ['trap', DisciplineFamily::Shotgun, null, false],
    'real Bisley range header' => ['bisley', DisciplineFamily::Rifle, 'discipline-images/bisley.jpg', false],
]);

it('labels AI photos on the sports directory and sport page, and leaves real photos alone', function () {
    $ipsc = Discipline::factory()->create(['slug' => 'ipsc-practical', 'name' => 'IPSC', 'family' => DisciplineFamily::Handgun, 'is_published' => true, 'image_path' => null]);
    $trap = Discipline::factory()->create(['slug' => 'trap', 'name' => 'Trap', 'family' => DisciplineFamily::Shotgun, 'is_published' => true, 'image_path' => null]);

    $this->get(route('disciplines.index'))
        ->assertOk()
        ->assertDontSee('Illustrative photo');

    $this->get(route('disciplines.show', $ipsc->slug))
        ->assertOk()
        ->assertDontSee('Illustrative photo');

    $this->get(route('disciplines.show', $trap->slug))
        ->assertOk()
        ->assertDontSee('Illustrative photo');
});

it('labels the built-in home header until staff upload their own', function () {
    Storage::fake('media');

    expect($this->get(route('home'))->assertOk()->getContent())->not->toContain('Illustrative photo');

    Storage::disk('media')->put('page-heroes/home.jpg', 'jpeg');
    PageHeroes::save('home', 'page-heroes/home.jpg');

    expect(PageHeroes::isIllustrative('home'))->toBeFalse()
        ->and($this->get(route('home'))->getContent())->not->toContain('Illustrative photo');
});

it('labels the AI bolt-action rifle division photo and leaves the real division photos alone', function () {
    $home = $this->get(route('home'))->assertOk()->getContent();

    expect($home)
        ->toContain('images/divisions/bolt-action-rifle.jpg')
        ->toContain('images/divisions/handgun.jpg')
        ->not->toContain('Illustrative photo');

    $this->get(route('divisions.show', 'bolt-action-rifle'))
        ->assertOk()
        ->assertDontSee('Illustrative photo');

    $this->get(route('divisions.show', 'handgun'))
        ->assertOk()
        ->assertDontSee('Illustrative photo');
});

function homeHeroHtml(string $html): string
{
    preg_match('/<section[^>]*home-hero[^>]*>.*?<\/section>/s', $html, $matches);

    return $matches[0] ?? '';
}

it('tells the app which sport photos are illustrative', function () {
    Discipline::factory()->create(['slug' => 'ipsc-practical', 'family' => DisciplineFamily::Handgun, 'is_published' => true, 'image_path' => null]);

    $this->getJson('/api/v1/disciplines')
        ->assertOk()
        ->assertJsonFragment(['slug' => 'ipsc-practical', 'photo_is_illustrative' => true]);
});

it('says in the Terms of Use that some photos are AI-generated', function () {
    $this->get(route('terms'))
        ->assertOk()
        ->assertSee('Some photographs on the site and in the app are illustrative and were created with AI.');
});
