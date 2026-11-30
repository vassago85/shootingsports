<?php

namespace App\Observers;

use App\Http\Controllers\ProviderSpecialsController;
use App\Jobs\SendPushNotification;
use App\Mail\NewSupplierSpecial;
use App\Models\Follow;
use App\Models\ProviderSpecial;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Keep the public carousel cache fresh and fan a Pro-only alert out
 * to followers whenever a special is first published.
 *
 * - Create of a published special: invalidate cache + fan out.
 * - Update that flips published_at from null to a value: same.
 * - Delete / unpublish / expire: cache invalidation only.
 */
class ProviderSpecialObserver
{
    public function created(ProviderSpecial $special): void
    {
        ProviderSpecialsController::forgetCarouselCache();

        if ($special->published_at !== null && ! $special->published_at->isFuture()) {
            $this->fanOut($special);
        }
    }

    public function updated(ProviderSpecial $special): void
    {
        ProviderSpecialsController::forgetCarouselCache();

        // Publish transition — was draft, now has a published_at in
        // the past or present. A re-publish of an already-published
        // special does not re-notify.
        if (
            $special->wasChanged('published_at')
            && $special->getOriginal('published_at') === null
            && $special->published_at !== null
            && ! $special->published_at->isFuture()
        ) {
            $this->fanOut($special);
        }
    }

    public function deleted(ProviderSpecial $special): void
    {
        ProviderSpecialsController::forgetCarouselCache();
    }

    private function fanOut(ProviderSpecial $special): void
    {
        $provider = $special->provider;

        if ($provider === null || ! $provider->canPublishSpecials()) {
            return;
        }

        $followerIds = Follow::query()
            ->where('followable_type', 'provider')
            ->where('followable_id', $provider->id)
            ->pluck('user_id')
            ->all();

        if ($followerIds === []) {
            return;
        }

        User::query()->whereIn('id', $followerIds)->chunkById(500, function ($users) use ($special, $provider): void {
            foreach ($users as $user) {
                if (! $user->isPro()) {
                    continue;
                }

                SendPushNotification::dispatch(
                    userId: $user->id,
                    title: $provider->name,
                    body: $special->title,
                    data: [
                        'type' => 'provider.special_published',
                        'provider_id' => $provider->id,
                        'special_id' => $special->id,
                    ],
                );

                Mail::to($user)->queue(new NewSupplierSpecial($user, $special));
            }
        });
    }
}
