<?php

namespace App\Support;

use App\Enums\EnquiryStatus;
use App\Enums\EnquiryType;
use App\Models\Enquiry;
use App\Models\User;

/**
 * Pro waitlist sign-ups, stored as pro_waitlist enquiries so the
 * pro:notify-waitlist command can email everyone once sales open.
 * One row per (user, trigger); a repeat sign-up only merges a new
 * free-text answer.
 */
class ProWaitlist
{
    public static function join(User $user, string $trigger, ?string $answer = null): void
    {
        $enquiry = Enquiry::query()
            ->where('type', EnquiryType::ProWaitlist->value)
            ->where('user_id', $user->id)
            ->whereJsonContains('context->trigger', $trigger)
            ->first();

        if ($enquiry !== null) {
            $context = $enquiry->context ?? [];

            if (filled($answer)) {
                $context['answer'] = $answer;
            }

            $context['trigger'] = $trigger;
            $enquiry->forceFill(['context' => $context])->save();

            return;
        }

        $context = ['trigger' => $trigger];

        if (filled($answer)) {
            $context['answer'] = $answer;
        }

        Enquiry::create([
            'type' => EnquiryType::ProWaitlist,
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'subject' => 'Pro waitlist: '.$trigger,
            'body' => 'Signed up from the '.$trigger.' upgrade prompt.',
            'context' => $context,
            'status' => EnquiryStatus::New,
            'ip_address' => request()->ip(),
            'user_agent' => (string) request()->userAgent(),
        ]);
    }

    public static function includes(User $user): bool
    {
        return Enquiry::query()
            ->where('type', EnquiryType::ProWaitlist->value)
            ->where('user_id', $user->id)
            ->exists();
    }
}
