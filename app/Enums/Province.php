<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Province: string implements HasLabel
{
    case EasternCape = 'eastern_cape';
    case FreeState = 'free_state';
    case Gauteng = 'gauteng';
    case KwaZuluNatal = 'kwazulu_natal';
    case Limpopo = 'limpopo';
    case Mpumalanga = 'mpumalanga';
    case NorthernCape = 'northern_cape';
    case NorthWest = 'north_west';
    case WesternCape = 'western_cape';

    public function getLabel(): string
    {
        return match ($this) {
            self::EasternCape => 'Eastern Cape',
            self::FreeState => 'Free State',
            self::Gauteng => 'Gauteng',
            self::KwaZuluNatal => 'KwaZulu-Natal',
            self::Limpopo => 'Limpopo',
            self::Mpumalanga => 'Mpumalanga',
            self::NorthernCape => 'Northern Cape',
            self::NorthWest => 'North West',
            self::WesternCape => 'Western Cape',
        };
    }

    public function urlSlug(): string
    {
        return str_replace('_', '-', $this->value);
    }

    public static function fromUrlSlug(string $slug): ?self
    {
        return self::tryFrom(str_replace('-', '_', $slug));
    }

    /**
     * Accept any shape a public URL or imported row might carry: the
     * canonical url slug (`gauteng`), the enum value (`north_west`),
     * the label (`KwaZulu-Natal`, `Western Cape`), or the two-letter
     * code (`GP`, `WC`), all case-insensitive. Punctuation differences
     * (spaces, hyphens, underscores) are normalised.
     *
     * Returns null when the string points at no real province. Callers
     * should treat that as an invalid filter, not as "no filter".
     */
    public static function resolve(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        $normalised = mb_strtolower($trimmed);
        $compact = preg_replace('/[\s\-_]+/u', '_', $normalised) ?? '';

        $byValue = self::tryFrom($compact);

        if ($byValue instanceof self) {
            return $byValue;
        }

        foreach (self::cases() as $province) {
            $labelNormalised = preg_replace('/[\s\-_]+/u', '_', mb_strtolower($province->getLabel())) ?? '';

            if ($labelNormalised === $compact) {
                return $province;
            }
        }

        return self::fromCode($trimmed);
    }

    public function code(): string
    {
        return match ($this) {
            self::EasternCape => 'EC',
            self::FreeState => 'FS',
            self::Gauteng => 'GP',
            self::KwaZuluNatal => 'KZN',
            self::Limpopo => 'LP',
            self::Mpumalanga => 'MP',
            self::NorthernCape => 'NC',
            self::NorthWest => 'NW',
            self::WesternCape => 'WC',
        };
    }

    public static function fromCode(string $code): ?self
    {
        $needle = strtoupper(trim($code));

        foreach (self::cases() as $province) {
            if ($province->code() === $needle) {
                return $province;
            }
        }

        return null;
    }
}
