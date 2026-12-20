<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ShooterLogController;
use App\Http\Resources\Api\V1\AttendedEventResource;
use App\Models\AttendedEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only attendance log for the signed-in shooter — the mobile
 * mirror of the web `/me/log` page. Supports an optional `year`
 * filter and returns the list of years in which the shooter logged
 * at least one match (current year always included) so the mobile
 * client can render the year chip strip.
 *
 * Exports (CSV, SAPS-dedicated print) stay on the website for now;
 * they are Pro-gated and session-authed, which the bearer-token
 * API shape does not wrap yet.
 */
class MeLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $year = (int) $request->query('year', 0);

        $query = AttendedEvent::query()
            ->with(['event:id,slug'])
            ->where('user_id', $user->id);

        if ($year > 0) {
            $query->whereYear('event_date', $year);
        }

        $entries = $query
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get();

        return AttendedEventResource::collection($entries)
            ->additional([
                'meta' => [
                    'years' => $this->availableYears($user->id),
                    'current_year' => (int) now()->year,
                    'count' => AttendedEvent::query()->where('user_id', $user->id)->count(),
                ],
            ])
            ->response();
    }

    /**
     * Descending list of distinct years the shooter has logged at
     * least one match in, with the current year appended so the chip
     * strip always offers "this year" even on a brand-new account.
     *
     * DB-agnostic: pluck the dates and dedupe in PHP so SQLite and
     * Postgres both behave the same way. Mirrors the equivalent
     * helper on {@see ShooterLogController}.
     *
     * @return list<int>
     */
    private function availableYears(int $userId): array
    {
        return AttendedEvent::query()
            ->where('user_id', $userId)
            ->pluck('event_date')
            ->map(fn ($d): int => (int) $d->format('Y'))
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }
}
