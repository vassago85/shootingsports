<?php

namespace App\Support;

use App\Models\User;

/**
 * Where "List your business" sends someone.
 *
 * A guest goes to signup with the supplier box ready. A signed-in
 * shooter who has no listing goes to the onboarding start route.
 * Someone who already has a listing uses "My business" in the
 * account menu instead, so this returns null for them.
 */
final class ListBusinessDestination
{
    public static function url(?User $user): ?string
    {
        if ($user?->isSupplier()) {
            return null;
        }

        if ($user === null) {
            return route('register', ['supplier' => 1]);
        }

        return route('suppliers.start');
    }
}
