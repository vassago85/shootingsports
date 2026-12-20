<?php

namespace Database\Seeders;

use App\Enums\DisciplineFamily;
use App\Models\Discipline;
use App\Support\DivisionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DisciplineSeeder extends Seeder
{
    public function run(): void
    {
        $sort = 0;

        $precisionRifle = $this->upsert([
            'slug' => 'precision-rifle',
            'name' => 'Precision Rifle',
            'family' => DisciplineFamily::Rifle,
            'short_blurb' => 'Field shooting against steel at unknown and known distances, off barricades, tank traps and natural terrain, under a time limit.',
            'body' => "A match is a series of stages, each under a time limit of roughly 90 to 120 seconds, in which you engage steel targets from an improvised position — off a barricade, a roof prop, a tyre, a rock, or your pack on uneven ground. Distances are called or ranged, and often unknown until you walk up to the stage.\n\nThe rifle is rarely the limiting factor. Reading wind, building a stable position quickly and getting your data right matter more than the last quarter-MOA of mechanical accuracy. Matches are squadded and shot in rotation, with your squad spotting and scoring for each other — which is why it is unusually easy to walk into as a newcomer.\n\nCenterfire is open on chambering: anything up to .308 calibre, under 3 200 fps. In practice that covers 22 Creedmoor, .243, 6 Dasher, 6mm and 6.5 Creedmoor and plenty else — the limits exist to protect the steel, not to prescribe a cartridge.\n\nRimfire is the same game at a tenth of the ammunition cost, and the wind reading is harder rather than easier, which is why most centerfire shooters practise there.",
            'typical_distances' => '50–1 200 m',
            'is_published' => true,
            'sort_order' => $sort += 10,
        ]);

        $this->upsert([
            'slug' => 'prs',
            'name' => 'PRS',
            'family' => DisciplineFamily::Rifle,
            'parent_id' => $precisionRifle->id,
            'short_blurb' => 'Centerfire precision rifle on unknown-distance steel.',
            'typical_distances' => '300–1 000 m',
            'is_published' => false,
            'sort_order' => $sort += 10,
        ]);

        $this->upsert([
            'slug' => 'pr22-rimfire',
            'name' => 'PR22 Rimfire',
            'family' => DisciplineFamily::Rifle,
            'parent_id' => $precisionRifle->id,
            'short_blurb' => 'Rimfire precision rifle — the same game at a tenth of the ammunition cost.',
            'typical_distances' => '50–300 m',
            'is_published' => true,
            'sort_order' => $sort += 10,
        ]);

        $elr = $this->upsert([
            'slug' => 'elr',
            'name' => 'ELR',
            'family' => DisciplineFamily::Rifle,
            'short_blurb' => 'Extreme long range — known-distance steel past a mile, often to two miles.',
            'typical_distances' => '1 000–3 200 m',
            'is_published' => true,
            'sort_order' => $sort += 10,
        ]);

        $this->upsert([
            'slug' => '22lr-elr',
            'name' => '.22 LR ELR',
            'family' => DisciplineFamily::Rifle,
            'parent_id' => $elr->id,
            'short_blurb' => '.22 LR extreme long range.',
            'typical_distances' => '50–500 m',
            'is_published' => false,
            'sort_order' => $sort += 10,
        ]);

        // Bisley is the umbrella competition format shot on the day —
        // F-Class, Target Rifle and F-Sporting are classes within it,
        // all run together on the same range with different target
        // sizes. The three classes are children so one Bisley meeting
        // can be tagged once and still surface on every class page.
        // The previous `bisley-fullbore` slug is renamed to `bisley` in
        // place so the row keeps its primary key, hero image and any
        // existing event/organisation pivots untouched.
        Discipline::query()
            ->where('slug', 'bisley-fullbore')
            ->update(['slug' => 'bisley']);

        $bisley = $this->upsert([
            'slug' => 'bisley',
            'name' => 'Bisley',
            'family' => DisciplineFamily::Rifle,
            'short_blurb' => 'Classic fullbore target rifle in the Bisley tradition. F-Class, Target Rifle and F-Sporting are shot together on the same range, with different target sizes for each class.',
            'typical_distances' => '300–900 m',
            'is_published' => true,
            'sort_order' => $sort += 10,
        ]);

        foreach ([
            ['f-class', 'F-Class', 'Scope-and-rest class shot alongside Target Rifle at Bisley meetings. Supported-rifle target shooting at known distance.', '300–1 000 yd'],
            ['target-rifle', 'Target Rifle', 'Sling-supported iron-sight class shot at Bisley meetings, also called Full Bore or TR.', '300–1 000 yd'],
            ['f-sporting', 'F-Sporting', 'Newer sporting-rifle class shot alongside F-Class and Target Rifle at Bisley meetings.', '300–900 m'],
        ] as [$slug, $name, $blurb, $distance]) {
            $this->upsert([
                'slug' => $slug,
                'name' => $name,
                'family' => DisciplineFamily::Rifle,
                'parent_id' => $bisley->id,
                'short_blurb' => $blurb,
                'typical_distances' => $distance,
                'is_published' => true,
                'sort_order' => $sort += 10,
            ]);
        }

        foreach ([
            ['benchrest', 'Benchrest', 'Precision from the bench, group or score.', '100–300 m'],
            ['rimfire-benchrest', 'Rimfire Benchrest', 'Rimfire .22 from the bench at 50 m — the SAPSSF International Sporter, Light Varmint and Heavy Varmint classes shot to WRABF rules.', '50 m'],
            ['service-rifle', 'Service Rifle', 'Issue-pattern or service-style rifle courses.', '100–600 m'],
            ['combat-rifle', 'Combat Rifle', 'Practical rifle on timed stages.', '25–300 m'],
            ['hunting-rifle', 'Hunting Rifle', 'Field-position hunting rifle matches.', '100–400 m'],
            ['nrl-hunter', 'NRL Hunter', 'Hunting-position precision rifle on unknown-distance steel.', '200–800 m'],
            ['gong-shooting', 'Gong shoot / gong skiet', 'Steel gong shoots, known in Afrikaans as gong skiet, are relaxed, social rifle events usually hosted on farms and at local clubs.', 'up to about 800 m'],
            ['metallic-silhouette', 'Metallic Silhouette', 'Knock-down animal silhouettes at known distance.', '200–500 m'],
        ] as [$slug, $name, $blurb, $distance]) {
            $this->upsert([
                'slug' => $slug,
                'name' => $name,
                'family' => DisciplineFamily::Rifle,
                'short_blurb' => $blurb,
                'typical_distances' => $distance,
                'is_published' => true,
                'sort_order' => $sort += 10,
            ]);
        }

        foreach ([
            ['ipsc-practical', 'IPSC Practical', 'Practical pistol on stages against the clock.', null],
            ['steel-challenge', 'Steel Challenge', 'Timed steel plates from a box.', null],
            ['sport-pistol', 'Sport Pistol', 'Precision sport pistol on paper.', '25 m'],
            ['target-pistol', 'Target Pistol', 'Bullseye and ISSF-style target pistol.', '25–50 m'],
            ['pin-shooting', 'Pin Shooting', 'Bowling pins off a table against the clock.', null],
            ['action-defensive', 'Action / Defensive', 'Defensive pistol courses of fire.', null],
        ] as [$slug, $name, $blurb, $distance]) {
            $this->upsert([
                'slug' => $slug,
                'name' => $name,
                'family' => DisciplineFamily::Handgun,
                'short_blurb' => $blurb,
                'typical_distances' => $distance,
                'is_published' => true,
                'sort_order' => $sort += 10,
            ]);
        }

        foreach ([
            ['trap', 'Trap', 'Rising clay targets going away from the line.', null],
            ['skeet', 'Skeet', 'Crossing clays from high and low houses.', null],
            ['sporting-clays', 'Sporting Clays', 'Simulated hunting birds on a course of stands.', null],
            ['compak-five-stand', 'Compak / Five-Stand', 'Compact sporting from a line of stands.', null],
            ['wingshooting', 'Wingshooting', 'Live-bird and field shotgun sport.', null],
        ] as [$slug, $name, $blurb, $distance]) {
            $this->upsert([
                'slug' => $slug,
                'name' => $name,
                'family' => DisciplineFamily::Shotgun,
                'short_blurb' => $blurb,
                'typical_distances' => $distance,
                'is_published' => true,
                'sort_order' => $sort += 10,
            ]);
        }

        foreach ([
            ['10m-air-rifle', '10m Air Rifle', 'ISSF 10-metre air rifle.', '10 m'],
            ['field-target', 'Field Target', 'Outdoor air rifle on knockdown targets.', '8–50 m'],
            ['hunter-field-target', 'Hunter Field Target', 'Hunting-position air rifle field course.', '8–45 m'],
            ['benchrest-airgun', 'Benchrest Airgun', 'Air rifle from the bench.', '25–50 m'],
        ] as [$slug, $name, $blurb, $distance]) {
            $this->upsert([
                'slug' => $slug,
                'name' => $name,
                'family' => DisciplineFamily::Airgun,
                'short_blurb' => $blurb,
                'typical_distances' => $distance,
                'is_published' => true,
                'sort_order' => $sort += 10,
            ]);
        }

        foreach ([
            ['3-gun', '3-Gun', 'Rifle, pistol and shotgun on the same course.', null],
            ['multigun', 'Multigun', 'Mixed-firearm practical stages.', null],
        ] as [$slug, $name, $blurb, $distance]) {
            $this->upsert([
                'slug' => $slug,
                'name' => $name,
                'family' => DisciplineFamily::Multi,
                'short_blurb' => $blurb,
                'typical_distances' => $distance,
                'is_published' => true,
                'sort_order' => $sort += 10,
            ]);
        }

        DivisionCatalog::apply();

        $gong = 'Steel gong shoots, known in Afrikaans as gong skiet, are relaxed, social rifle events usually hosted on farms and at local clubs. Distances typically run out to around 800 m, which keeps them achievable for most licensed firearm owners and less intimidating than long range or precision series events. They are a good first step into organised shooting and a strong part of local and rural shooting communities.';

        Discipline::query()->where('slug', 'gong-shooting')->update([
            'body' => $gong,
            'intro' => $gong,
            'keywords' => 'gong shoot, gong skiet, gongskiet',
        ]);

        $this->storeHeroImages();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsert(array $attributes): Discipline
    {
        return Discipline::query()->updateOrCreate(
            ['slug' => $attributes['slug']],
            $attributes,
        );
    }

    /**
     * Copy curated hero photos onto the media disk and point the
     * discipline at them. A discipline already carrying an image_path
     * from a staff upload in Filament is left alone — the seeder
     * never clobbers a human-curated image.
     *
     * Sources live in database/seeders/data/ keyed by the hero
     * filename; the published path on the media disk is keyed by the
     * discipline slug so a re-seed with a new image replaces the file
     * in place without orphaning the old one. Long-range rifle sports
     * share one valley photograph until a sport has its own. A sport
     * that leaves that shared file takes its own path on the next seed.
     */
    private function storeHeroImages(): void
    {
        $heroes = [
            'bisley' => 'bisley-fullbore-hero.jpg',
            'action-defensive' => 'action-defensive-hero.jpg',
            'gong-shooting' => 'gong-shooting-hero.jpg',
            'multigun' => 'multigun-hero.jpg',
            'precision-rifle' => 'precision-rifle-hero.jpg',
            'ipsc-practical' => 'ipsc-practical-hero.jpg',
            'steel-challenge' => 'steel-challenge-hero.jpg',
            'elr' => 'elr-hero.jpg',
            'nrl-hunter' => 'nrl-hunter-hero.jpg',
        ];

        foreach ($heroes as $slug => $filename) {
            $this->publishHero($slug, $filename, 'discipline-images/'.$slug.'.jpg');
        }

        foreach ([
            '22lr-elr',
            'f-class',
            'target-rifle',
            'pr22-rimfire',
        ] as $slug) {
            $this->publishHero($slug, 'long-range-hero.jpg', 'discipline-images/long-range.jpg');
        }
    }

    private function publishHero(string $slug, string $filename, string $path): void
    {
        $source = database_path('seeders/data/'.$filename);

        if (! is_file($source)) {
            return;
        }

        $discipline = Discipline::query()->where('slug', $slug)->first();

        if ($discipline === null) {
            return;
        }

        Storage::disk('media')->put($path, file_get_contents($source));

        $current = $discipline->image_path;
        $shared = 'discipline-images/long-range.jpg';

        // Seeder-planted paths this method has previously set. If the
        // row still carries one of these, replace it with the new path
        // so a slug rename (bisley-fullbore -> bisley) doesn't leave a
        // row pointing at the stale file on an already-seeded database.
        // A staff-curated path (anything else) is left alone.
        $legacy = ['discipline-images/bisley-fullbore.jpg'];

        if (! filled($current)
            || ($current === $shared && $path !== $shared)
            || in_array($current, $legacy, true)) {
            $discipline->forceFill(['image_path' => $path])->save();
        }
    }
}
