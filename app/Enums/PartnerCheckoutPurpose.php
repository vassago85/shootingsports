<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What a partner checkout pays for. Mirrors the values that come back
 * out on the webhook body so the partner (PPRC today) can route the
 * notification to its own membership / match-entry / shop subsystem
 * without decoding Paystack metadata.
 */
enum PartnerCheckoutPurpose: string implements HasLabel
{
    case Membership = 'membership';
    case MatchEntry = 'match_entry';
    case ShopOrder = 'shop_order';

    public function getLabel(): string
    {
        return match ($this) {
            self::Membership => 'Membership',
            self::MatchEntry => 'Match entry',
            self::ShopOrder => 'Shop order',
        };
    }
}
