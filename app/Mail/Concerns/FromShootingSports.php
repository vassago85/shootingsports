<?php

namespace App\Mail\Concerns;

use App\Models\Enquiry;
use Illuminate\Mail\Mailables\Address;

trait FromShootingSports
{
    protected function shootingSportsFrom(): Address
    {
        return new Address(
            (string) config('mail.from.address'),
            (string) (config('mail.from.name') ?: 'Shooting Sports'),
        );
    }

    /**
     * Reply-To for an enquiry notification so staff or the organiser
     * hits the enquirer when they press Reply. Returns an empty array
     * when the enquiry has no usable address, which drops the header
     * and lets the From address take over.
     *
     * @return array<int, Address>
     */
    protected function enquirerReplyTo(Enquiry $enquiry): array
    {
        $email = trim((string) $enquiry->email);

        if ($email === '') {
            return [];
        }

        return [new Address($email, (string) $enquiry->name)];
    }
}
