<?php

namespace App\Support;

use App\Models\Enquiry;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Provider;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Where a listing enquiry should be delivered.
 * The listing receives a copy when it has a contact address.
 * Shooting Sports staff always receive their own copy.
 */
final class EnquiryListingContact
{
    /**
     * Every contact address on the listing. Ranges can carry a comma-
     * separated list (one range hosted by several clubs), so this is
     * always a list, even for the single-email listing types.
     *
     * @return list<string>
     */
    public static function addresses(Enquiry $enquiry): array
    {
        $about = $enquiry->about;

        $raw = match (true) {
            $about instanceof Organisation => $about->email,
            $about instanceof Provider => $about->email,
            $about instanceof Venue => $about->email,
            $about instanceof Event => $about->organiserEmail(),
            default => null,
        };

        if (! is_string($raw)) {
            return [];
        }

        $seen = [];
        $addresses = [];

        foreach (preg_split('/[\s,;]+/', $raw) ?: [] as $piece) {
            $email = trim($piece);

            if ($email === '') {
                continue;
            }

            $key = strtolower($email);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $addresses[] = $email;
        }

        return $addresses;
    }

    /**
     * Send the listing copy to every contact address, and always send
     * the staff copy so the enquiry stays with Shooting Sports.
     */
    public static function deliver(Enquiry $enquiry, Mailable $listingMail, Mailable $staffMail): void
    {
        $listingEmails = self::addresses($enquiry);

        foreach ($listingEmails as $email) {
            Mail::to($email)->queue(clone $listingMail);
        }

        $listingKeys = array_map('strtolower', $listingEmails);

        $staffEmails = User::query()
            ->where('is_staff', true)
            ->whereNotNull('email')
            ->pluck('email');

        foreach ($staffEmails as $email) {
            if (! is_string($email) || trim($email) === '') {
                continue;
            }

            if (in_array(strtolower($email), $listingKeys, true)) {
                continue;
            }

            Mail::to($email)->queue(clone $staffMail);
        }
    }
}
