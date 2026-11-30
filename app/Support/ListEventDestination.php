<?php

namespace App\Support;

use App\Models\User;

/**
 * Shared "List an event" destination rule used by the desktop header
 * and the mobile drawer. Keeping the three branches in one place is
 * what stops the two surfaces drifting apart again:
 *
 *   - Guest: /events/list — a short explainer that offers both the
 *     director signup and a sign-in link for someone who already has
 *     an organiser account. The intended return URL is preserved so
 *     the login / signup flow drops them on /events/submit.
 *   - Signed-in user who is not staff and not a match director:
 *     /events/submit — the submission wizard. The route is behind
 *     auth + verified; this helper does not relax that gate.
 *   - Staff or match director: /desk/events/create — the full Desk
 *     form, same as before.
 */
final class ListEventDestination
{
    public static function url(?User $user): string
    {
        if ($user === null) {
            return route('events.list');
        }

        if ($user->is_staff || $user->is_match_director) {
            return url('/desk/events/create');
        }

        return route('events.submit');
    }
}
