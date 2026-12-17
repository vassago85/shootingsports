<?php

namespace App\Support;

use App\Models\MagazineIssue;

/**
 * Single source of truth for the public site navigation.
 *
 * Both the desktop bar and the mobile drawer render from the same
 * items() array so any label / route / active-pattern change ripples
 * to both surfaces automatically. Item shape:
 *
 *   array{
 *       label: string,
 *       route: ?string,
 *       active: list<string>,
 *       children?: list<array{label:string, route:string, active:list<string>}>,
 *   }
 */
final class PublicNav
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function items(): array
    {
        $items = [
            [
                'label' => 'Find',
                // One discovery menu. Events and Sports sit here with
                // clubs, ranges and the discipline wizard so the bar
                // is Find, Suppliers, Magazine.
                'route' => null,
                'active' => ['calendar', 'calendar.month', 'map', 'events.*', 'disciplines.*', 'divisions.*', 'clubs.*', 'federations.*', 'ranges.*', 'find', 'glossary'],
                'children' => [
                    [
                        'label' => 'Events',
                        'route' => 'calendar',
                        'active' => ['calendar', 'calendar.month', 'events.*'],
                    ],
                    [
                        'label' => 'Sports',
                        'route' => 'disciplines.index',
                        'active' => ['disciplines.*', 'divisions.*'],
                    ],
                    [
                        'label' => 'Clubs & associations',
                        'route' => 'clubs.index',
                        'active' => ['clubs.*', 'federations.*'],
                    ],
                    [
                        'label' => 'Ranges',
                        'route' => 'ranges.index',
                        'active' => ['ranges.*'],
                    ],
                    [
                        'label' => 'Events near me',
                        'route' => 'map',
                        'active' => ['map'],
                    ],
                    [
                        'label' => 'Which sport fits me',
                        'route' => 'find',
                        'active' => ['find'],
                    ],
                    [
                        'label' => 'Glossary',
                        'route' => 'glossary',
                        'active' => ['glossary'],
                    ],
                ],
            ],
            [
                'label' => 'Suppliers',
                'route' => 'suppliers.index',
                'active' => ['suppliers.*'],
            ],
        ];

        // Magazine stays hidden during the private pilot. The nav item
        // only shows once at least one issue has gone public, so draft
        // uploads and signed-preview reviews do not leak the surface
        // to every visitor.
        if (MagazineIssue::query()->published()->exists()) {
            $items[] = [
                'label' => 'Magazine',
                'route' => 'magazines.index',
                'active' => ['magazines.*'],
            ];
        }

        return $items;
    }

    /**
     * Whether the current request matches any of the item's active patterns.
     *
     * @param  array<string, mixed>  $item
     */
    public static function isActive(array $item): bool
    {
        $patterns = $item['active'] ?? [];

        return $patterns !== [] && request()->routeIs(...$patterns);
    }
}
