<?php

namespace Database\Seeders;

use App\Enums\AdPage;
use App\Enums\PlacementSlot;
use App\Models\AdSlot;
use Illuminate\Database\Seeder;

class AdSlotSeeder extends Seeder
{
    public function run(): void
    {
        $slots = [
            [AdPage::Home, PlacementSlot::Leaderboard, 'Home leaderboard', 250000],
            [AdPage::Calendar, PlacementSlot::Leaderboard, 'Calendar leaderboard', 200000],
            [AdPage::Suppliers, PlacementSlot::InFeedNative, 'Suppliers in-feed', 150000],
            [AdPage::Ranges, PlacementSlot::InFeedNative, 'Ranges in-feed', 150000],
            // Discipline / division main page sponsor. Price matches
            // config/advertising.php `division_sponsor`.
            [AdPage::Disciplines, PlacementSlot::CategorySponsor, 'Discipline main page sponsor', 200000],
            [AdPage::Matches, PlacementSlot::InFeedNative, 'Match page native', 120000],
            // Cat B placement. Sits under the division sponsor on every
            // /disciplines/{slug} sport page. Price matches
            // config/advertising.php `cat_b`.
            [AdPage::Disciplines, PlacementSlot::CatB, 'Sport page under-fold (Cat B)', 75000],
        ];

        foreach ($slots as [$page, $slot, $name, $price]) {
            AdSlot::query()->updateOrCreate(
                [
                    'page' => $page,
                    'slot' => $slot,
                ],
                [
                    'name' => $name,
                    'price_cents' => $price,
                    'is_active' => true,
                    'notes' => 'Staff rate card — invoice off-site.',
                ],
            );
        }
    }
}
