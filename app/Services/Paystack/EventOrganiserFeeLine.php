<?php

namespace App\Services\Paystack;

/**
 * One line on the organiser's event checkout. Amounts are cents.
 */
final readonly class EventOrganiserFeeLine
{
    public function __construct(
        public string $code,
        public string $label,
        public int $amountCents,
    ) {}
}
