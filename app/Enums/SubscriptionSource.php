<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabelFromValue;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a Pro entitlement is currently billed. Stored on
 * users.subscription_source (nullable: null = never Pro). The column
 * is a plain string so new app stores (Huawei AppGallery, Samsung
 * Galaxy Store) can be added without a migration — add a case here
 * and the DB is already shaped for it.
 */
enum SubscriptionSource: string implements HasLabel
{
    use HasLabelFromValue;

    case Paystack = 'paystack';
    case Ios = 'ios';
    case Android = 'android';
    case Manual = 'manual';

    /**
     * True when the entitlement is managed by an app store, so
     * refund / cancellation flow through the store's native UI
     * instead of our own cancel button.
     */
    public function isAppStore(): bool
    {
        return in_array($this, [self::Ios, self::Android], true);
    }

    /**
     * Deep-link the user can follow to manage (or cancel) their
     * subscription. Returns null for sources we don't drive with a
     * deep link (Paystack lives on our own settings page, Manual
     * can't be cancelled by the user).
     */
    public function manageSubscriptionUrl(): ?string
    {
        return match ($this) {
            self::Ios => 'https://apps.apple.com/account/subscriptions',
            self::Android => 'https://play.google.com/store/account/subscriptions',
            self::Paystack, self::Manual => null,
        };
    }
}
