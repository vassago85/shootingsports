<?php

namespace App\Support;

use App\Enums\Plan;
use App\Models\User;

/**
 * The Free-versus-Pro comparison every signed-in surface shows: the
 * /me upsell, the settings plan card, the upgrade page and the mobile
 * Me tab (via UserResource). Values come straight from config/plans.php,
 * so the list can never advertise a limit the app does not enforce.
 */
final class ProFeatures
{
    /**
     * Capped features that have a per-user usage count.
     *
     * @var array<string, string>
     */
    private const COUNTED = [
        'saved_events' => 'Saved matches',
        'attended_events_slots' => 'Shooting log entries',
        'follows' => 'Follows',
        'saved_searches' => 'Saved searches',
    ];

    /**
     * Features a plan either includes or does not.
     *
     * @var array<string, string>
     */
    private const INCLUDED = [
        'export' => 'Log export (PDF and CSV)',
        'dedicated_tracker' => 'Dedicated-status tracker',
    ];

    /**
     * Ungated on every plan. Listed so Free users see the whole offer;
     * left out of the "Your Pro features" checklist.
     *
     * @var array<string, string>
     */
    private const EVERY_PLAN = [
        'own_calendar' => 'Your own calendar of saved matches',
        'calendar_sync' => 'Sync to Google, Apple or Outlook calendar',
        'calendar_embed' => 'Embed your calendar on your own site',
        'shooter_page' => 'Public shooter page (optional)',
    ];

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     pro_summary: string,
     *     free: string,
     *     pro: string,
     *     used: int|null,
     *     limit: int|null,
     *     at_limit: bool,
     *     every_plan: bool,
     * }>
     */
    public static function for(User $user): array
    {
        $usage = [
            'saved_events' => $user->savedEvents()->count(),
            'attended_events_slots' => $user->attendedEvents()->count(),
            'follows' => $user->follows()->count(),
            'saved_searches' => $user->savedSearches()->count(),
        ];

        $features = [];

        foreach (self::COUNTED as $key => $label) {
            $proCap = self::cap(Plan::Pro, $key);
            $limit = $user->limit($key);

            $features[] = [
                'key' => $key,
                'label' => $label,
                'pro_summary' => $proCap === null ? 'Unlimited '.lcfirst($label) : 'Up to '.$proCap.' '.lcfirst($label),
                'free' => self::capText(self::cap(Plan::Free, $key)),
                'pro' => self::capText($proCap),
                'used' => $usage[$key],
                'limit' => $limit,
                'at_limit' => $limit !== null && $usage[$key] >= $limit,
                'every_plan' => false,
            ];
        }

        $proMonths = self::cap(Plan::Pro, 'history_months');

        $features[] = [
            'key' => 'history_months',
            'label' => 'Calendar and log history',
            'pro_summary' => $proMonths === null ? 'Full calendar and log history' : $proMonths.' months of calendar and log history',
            'free' => self::monthsText(self::cap(Plan::Free, 'history_months')),
            'pro' => self::monthsText($proMonths),
            'used' => null,
            'limit' => $user->limit('history_months'),
            'at_limit' => false,
            'every_plan' => false,
        ];

        foreach (self::INCLUDED as $key => $label) {
            $features[] = [
                'key' => $key,
                'label' => $label,
                'pro_summary' => $label,
                'free' => config('plans.'.Plan::Free->value.'.'.$key) ? 'Included' : 'Not included',
                'pro' => config('plans.'.Plan::Pro->value.'.'.$key) ? 'Included' : 'Not included',
                'used' => null,
                'limit' => null,
                'at_limit' => false,
                'every_plan' => false,
            ];
        }

        foreach (self::EVERY_PLAN as $key => $label) {
            $features[] = [
                'key' => $key,
                'label' => $label,
                'pro_summary' => $label,
                'free' => 'Included',
                'pro' => 'Included',
                'used' => null,
                'limit' => null,
                'at_limit' => false,
                'every_plan' => true,
            ];
        }

        return $features;
    }

    private static function cap(Plan $plan, string $key): ?int
    {
        $value = config('plans.'.$plan->value.'.'.$key);

        return is_int($value) ? $value : null;
    }

    private static function capText(?int $cap): string
    {
        return $cap === null ? 'Unlimited' : (string) $cap;
    }

    private static function monthsText(?int $months): string
    {
        return $months === null ? 'Full history' : $months.' months';
    }
}
