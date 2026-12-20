<?php

namespace Database\Seeders;

use App\Enums\DigestFrequency;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DisciplineSeeder::class,
            FlagSeeder::class,
            AdSlotSeeder::class,
            // Staff account for the Filament admin (paul@charsley.co.za).
            // Idempotent, runs in every environment so production also gets a
            // first-login account after `php artisan migrate --seed`.
            AdminUserSeeder::class,
            SendItElr2026Seeder::class,
            SendItElr2027Seeder::class,
            RoyalFlushSteelChallenge2026Seeder::class,
            WildmanOpenDay2026Seeder::class,
            PprcDecember2026Seeder::class,
            SaprfEventsSeeder::class,
            BenchrestFederationsSeeder::class,
            XsssaEventsSeeder::class,
            CtsasaEventsSeeder::class,
            NrlHunterEventsSeeder::class,
            WpbaProgramme2027Seeder::class,
            CommunityListingsSeeder::class,
            OnTargetAfricaSeeder::class,
            SpringbokvlakteGongskietSeeder::class,
            SahrsaEventsSeeder::class,
            SatraAndSanssuSeeder::class,
            KathuListingsSeeder::class,
            MuletechRidgeRangeSeeder::class,
            FreeCivilianShootersSeeder::class,
            AgriBoKammanassieSeeder::class,
            SahuntersDuikerSeeder::class,
            NgGemeenteDelmasSeeder::class,
            SahuntersVaaldriehoekSeeder::class,
            SajwvImpalaSeeder::class,
            DwarskloofNightShootSeeder::class,
            PmpscCombinedShootSeeder::class,
            StagShootingClubSeeder::class,
            FalseBaySportsShootingClubSeeder::class,
            PortElizabethRiflePistolClubSeeder::class,
            TridentSadpaTier2Seeder::class,
            SaaraAndSaftaaSeeder::class,
            PretoriaEastAirgunClubSeeder::class,
            NorthcliffAirRifleSeeder::class,
            RichardsBaySportShootingClubSeeder::class,
            FalconFirearmAcademySeeder::class,
            PrecisionBenchrestSeeder::class,
        ]);

        if (! app()->environment('local')) {
            return;
        }

        // Extra convenience account for local dev only.
        User::query()->updateOrCreate(
            ['email' => 'admin@shootingsports.test'],
            [
                'name' => 'Staff',
                'password' => 'password',
                'is_staff' => true,
                'digest_frequency' => DigestFrequency::None,
                'email_verified_at' => now(),
            ],
        );

        // One paid club with members across every lifecycle state,
        // so the Desk screens have representative data for local
        // demos, UI tours and deck screenshots. See the seeder for
        // the full account list and naming convention.
        $this->call(DeskShowcaseSeeder::class);
    }
}
