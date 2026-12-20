<?php

namespace Database\Seeders;

use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\ProviderCategory;
use App\Enums\ProviderTier;
use App\Enums\Province;
use App\Enums\VerificationState;
use App\Models\Provider;
use Illuminate\Database\Seeder;

/**
 * Falcon Firearm Academy, Port Elizabeth, from
 * https://falconacademy.co.za/ and the Armify listing at
 * https://armify.co.za/find/training/falcon-firearm-academy/,
 * checked on 20 December 2026. Listed as a Provider because
 * the business is a commercial firearm training academy and
 * gun shop with its own range (same pattern as Dave Sheer Guns
 * and Wildman shops that own ranges), not a sport club. The
 * Primary role is Instructor / academy, with Dealer and
 * Ammunition as additional services the shop sells.
 */
class FalconFirearmAcademySeeder extends Seeder
{
    public function run(): void
    {
        $provider = Provider::withTrashed()->updateOrCreate(
            ['slug' => 'falcon-firearm-academy'],
            [
                'name' => 'Falcon Firearm Academy',
                'category' => ProviderCategory::Instructor,
                'primary_services' => [ProviderCategory::Dealer->value],
                'services' => [
                    ProviderCategory::Ammunition->value,
                ],
                'province' => Province::EasternCape,
                'town' => 'Port Elizabeth',
                'email' => 'info@falconacademy.co.za',
                'phone' => '041 367 2632',
                'website_url' => 'https://falconacademy.co.za/',
                'tier' => ProviderTier::Free,
                'tagline' => 'Accredited firearm training, shooting range and gun shop in Port Elizabeth.',
                'description' => 'Firearm training academy at 2 Cactus Road, Fairview, Port Elizabeth (Gqeberha), accredited to the highest level by the Professional Firearms Training Council (PFTC). Offers competency training for handgun, shotgun, self-loading rifle and manually operated rifle for private and business use, plus tactical training, instructor and range-officer unit standards, and a firearm defence clinic. On-site shooting range open 24 hours to members, and a gun shop selling firearms, ammunition and accessories. Business hours Monday to Thursday 08:00–16:30, Friday 08:00–16:00, Saturday 09:00–12:00, closed on Sunday.',
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
                'logo_path' => null,
            ],
        );

        if ($provider->trashed()) {
            $provider->restore();
        }
    }
}
