<?php

namespace App\Support;

use App\Models\User;

/**
 * Single source of truth for the signed-in account menu.
 *
 * The avatar dropdown, the mobile drawer, the /more page, and the
 * x-me-subnav tab strip all render from items() so any relabel,
 * reorder, or route change ripples to every surface at once. Item
 * shape:
 *
 *   array{
 *       key: string,      // slug used by the subnav's `current` prop
 *       label: string,    // plain word in the shooter's vocabulary
 *       route: string,    // Laravel route name
 *       active: list<string>, // routeIs() patterns for the subnav
 *   }
 *
 * Order and labels match the standard set in the simplicity audit:
 * My home, Matches, Saved, Log, Settings. Manage only appears when
 * the signed-in user holds a club, shop, range, or media capability;
 * Admin only when they are platform staff. Both extras are kept out
 * of the inline nav strip so the common path stays five items.
 */
final class AccountNav
{
    /**
     * @return list<array{key:string, label:string, route:string, active:list<string>}>
     */
    public static function items(): array
    {
        return [
            [
                'key' => 'home',
                'label' => 'My home',
                'route' => 'me',
                'active' => ['me'],
            ],
            [
                'key' => 'matches',
                'label' => 'Matches',
                'route' => 'calendar',
                'active' => ['calendar', 'calendar.month', 'events.*', 'weekend', 'answers.*'],
            ],
            [
                'key' => 'saved',
                'label' => 'Saved',
                'route' => 'my-calendar',
                'active' => ['my-calendar', 'my-calendar.*', 'saved'],
            ],
            [
                'key' => 'log',
                'label' => 'Log',
                'route' => 'my-log',
                'active' => ['my-log', 'my-log.*'],
            ],
            [
                'key' => 'settings',
                'label' => 'Settings',
                'route' => 'me.settings',
                'active' => ['me.settings', 'settings.*', 'my-memberships', 'my-memberships.*', 'me.firearm-enquiries'],
            ],
        ];
    }

    /**
     * Extra links shown beneath the five core items on surfaces that
     * list everything (the avatar dropdown, the drawer, /more). The
     * subnav strip ignores these — Manage and Admin are cross-panel
     * jumps, not /me sibling tabs.
     *
     * @return list<array{key:string, label:string, url:string}>
     */
    public static function extrasFor(?User $user): array
    {
        if (! $user instanceof User) {
            return [];
        }

        $extras = [];

        // Staff open /desk to help the organisers they support, so
        // they get Manage too even without a listing of their own.
        if ($user->hasDeskAccess() || $user->is_staff) {
            $extras[] = [
                'key' => 'manage',
                'label' => 'Manage',
                'url' => url('/desk'),
            ];
        }

        if ($user->is_staff) {
            $extras[] = [
                'key' => 'admin',
                'label' => 'Admin',
                'url' => url('/admin'),
            ];
        }

        return $extras;
    }

    /**
     * @param  array{active:list<string>}  $item
     */
    public static function isActive(array $item): bool
    {
        $patterns = $item['active'] ?? [];

        return $patterns !== [] && request()->routeIs(...$patterns);
    }
}
