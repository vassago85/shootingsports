<?php

namespace App\Console\Commands;

use App\Enums\EmailCategory;
use App\Mail\WeeklyDigest;
use App\Models\User;
use App\Services\Alerts\FollowedWeek;
use App\Support\EmailPreferences;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * Monday digest of the coming week's matches for shooters who opted in.
 *
 * Idempotent within the Monday-Sunday week: a user who was already
 * mailed this week is skipped, including a same-day re-run. A week
 * with nothing to show does not stamp the user, so a later run can
 * still send if a match appears.
 */
class SendWeeklyDigest extends Command
{
    protected $signature = 'alerts:weekly-digest';

    protected $description = 'Email the Monday digest of matches coming up for clubs and sports a shooter follows.';

    public function handle(FollowedWeek $week): int
    {
        $today = Carbon::today();
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $from = $today->copy()->startOfDay();
        $to = $today->copy()->addDays(6)->endOfDay();
        $sent = 0;

        User::query()
            ->where('emails_weekly_digest_enabled', true)
            ->where('emails_marketing_enabled', true)
            ->orderBy('id')
            ->chunkById(200, function ($users) use ($week, $weekStart, $from, $to, $today, &$sent): void {
                /** @var Collection<int, User> $users */
                foreach ($users as $user) {
                    if ($user->last_weekly_digest_on !== null && $user->last_weekly_digest_on->greaterThanOrEqualTo($weekStart)) {
                        continue;
                    }

                    if (! EmailPreferences::canSend($user, EmailCategory::WeeklyDigest)) {
                        continue;
                    }

                    $events = $week->forUser($user, $from, $to);

                    if ($events->isEmpty()) {
                        continue;
                    }

                    Mail::to($user)->queue(new WeeklyDigest($user, $events->pluck('id')->all()));
                    $user->forceFill(['last_weekly_digest_on' => $today->toDateString()])->save();
                    $sent++;
                }
            });

        $this->info("Queued {$sent} weekly digest ".($sent === 1 ? 'email' : 'emails').'.');

        return self::SUCCESS;
    }
}
