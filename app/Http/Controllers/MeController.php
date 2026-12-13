<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DeskCapabilities;
use App\Support\ProFeatures;
use Illuminate\View\View;

/**
 * The shooter's home on the public site. Every account is a shooter
 * first; the Manage block only appears when the user has stacked a
 * club, shop, range, or media capability on top. Heavy desk work
 * (members, invoices, magazine, billing) stays behind the website
 * links on each capability card.
 */
class MeController extends Controller
{
    public function show(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);
        $user->ensureCalendarSlug();

        $capabilityCards = DeskCapabilities::for($user);

        $logLimit = $user->limit('attended_events_slots');
        $followLimit = $user->limit('follows');

        // Next saved matches for the Saved matches column. Eager-loads
        // venue so we can show the location without a per-row query.
        $nextSavedEvents = $user->savedEvents()
            ->with('venue:id,name,town')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        // The My calendar card is forward-looking — showing total saves
        // (which counts past matches) misleads a shooter who last
        // saved something months ago. "0 upcoming" is honest and
        // nudges them to open the calendar.
        $upcomingSavedCount = $user->savedEvents()
            ->where('starts_at', '>=', now())
            ->count();

        // One count for the My library card. The unique (user_id,
        // magazine_issue_id) index finds this reader's rows; published()
        // then drops issues that have been taken down.
        $savedMagazineCount = $user->savedMagazineIssues()->published()->count();

        return view('public.me.index', [
            'user' => $user,
            'planPill' => $user->planPillLabel(),
            'planIsPro' => $user->isPro(),
            'onTrial' => $user->isOnTrial(),
            'capabilityCards' => $capabilityCards,
            'logCount' => $user->attendedEvents()->count(),
            'logLimit' => $logLimit,
            'followCount' => $user->follows()->count(),
            'followLimit' => $followLimit,
            'upcomingSavedCount' => $upcomingSavedCount,
            'nextSavedEvents' => $nextSavedEvents,
            'savedMagazineCount' => $savedMagazineCount,
            'proSalesOpen' => (bool) config('plans.pro_enabled'),
            'proFeatures' => ProFeatures::for($user),
        ]);
    }
}
