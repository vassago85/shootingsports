<?php

namespace App\Http\Controllers;

use App\Models\RevenueCatWebhookEvent;
use App\Models\User;
use App\Services\RevenueCat\ApplyRevenueCatEvent;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * RevenueCat → Laravel webhook. One POST per subscription event
 * (INITIAL_PURCHASE, RENEWAL, CANCELLATION, EXPIRATION …). Delivery
 * is at-least-once, so the controller:
 *
 *   1. Rejects anything without the shared secret in Authorization
 *      (RevenueCat → Dashboard → Project Settings → Integrations →
 *      Webhooks → Authorization header).
 *   2. Opens a DB transaction and inserts into revenuecat_webhook_events
 *      first. The unique index on event_id hard-stops replays before
 *      the applier runs.
 *   3. Looks up the local user by app_user_id (which the mobile app
 *      sets to User::id via Purchases.logIn()). If no user matches we
 *      store the event (so support can see it) and 200 the request so
 *      RevenueCat doesn't retry.
 *   4. Hands the event to ApplyRevenueCatEvent, which mutates
 *      users.plan + plan_expires_at + subscription_source.
 *
 * Returning 200 on an unknown app_user_id is deliberate — RC keeps
 * firing a 4xx/5xx event for days, and a random Apple sandbox event
 * with no matching user would hammer the endpoint forever. The row
 * in revenuecat_webhook_events tells us it happened.
 */
class RevenueCatWebhookController extends Controller
{
    public function __construct(private readonly ApplyRevenueCatEvent $applier) {}

    public function __invoke(Request $request): JsonResponse
    {
        if (! (bool) config('services.revenuecat.enabled')) {
            return response()->json(['ok' => false, 'reason' => 'disabled'], 503);
        }

        if (! $this->authorized($request)) {
            Log::warning('revenuecat.webhook.unauthorized', [
                'ip' => $request->ip(),
            ]);

            return response()->json(['ok' => false, 'reason' => 'unauthorized'], 401);
        }

        $event = (array) $request->input('event');
        $eventId = (string) ($event['id'] ?? '');
        $eventType = (string) ($event['type'] ?? '');

        if ($eventId === '' || $eventType === '') {
            return response()->json(['ok' => false, 'reason' => 'bad payload'], 422);
        }

        $appUserId = (string) ($event['app_user_id'] ?? '');
        $user = $this->resolveUser($appUserId, (array) ($event['aliases'] ?? []));

        return DB::transaction(function () use ($event, $eventId, $eventType, $appUserId, $user) {
            // Dedup on event_id. firstOrCreate is cheaper than catching
            // the unique-index exception and keeps the controller flow
            // simple.
            $alreadySeen = RevenueCatWebhookEvent::query()
                ->where('event_id', $eventId)
                ->exists();

            if ($alreadySeen) {
                return response()->json(['ok' => true, 'dedup' => true]);
            }

            RevenueCatWebhookEvent::query()->create([
                'event_id' => $eventId,
                'event_type' => $eventType,
                'app_user_id' => $appUserId !== '' ? $appUserId : null,
                'user_id' => $user?->id,
                'environment' => (string) ($event['environment'] ?? '') ?: null,
                'store' => (string) ($event['store'] ?? '') ?: null,
                'product_id' => (string) ($event['product_id'] ?? '') ?: null,
                'event_timestamp' => isset($event['event_timestamp_ms'])
                    ? CarbonImmutable::createFromTimestampMs((int) $event['event_timestamp_ms'])
                        ->setTimezone(config('app.timezone'))
                    : null,
                // Trim SubscriberAttributes to keep the row compact —
                // we never read it back and it bloats the table.
                'payload' => Arr::except($event, ['subscriber_attributes']),
            ]);

            if ($user === null) {
                Log::info('revenuecat.webhook.user-missing', [
                    'event_id' => $eventId,
                    'app_user_id' => $appUserId,
                    'event_type' => $eventType,
                ]);

                return response()->json(['ok' => true, 'dedup' => false, 'user' => 'missing']);
            }

            $this->applier->apply($user, $event);

            return response()->json(['ok' => true, 'dedup' => false, 'applied' => $eventType]);
        });
    }

    /**
     * RevenueCat signs outbound webhooks by setting whatever string
     * the dashboard tells it to as the `Authorization` header value.
     * Our check is a constant-time compare against the configured
     * secret; leaving the secret blank in config rejects every
     * request as a safety net.
     */
    private function authorized(Request $request): bool
    {
        $expected = (string) config('services.revenuecat.webhook_secret');

        if ($expected === '') {
            return false;
        }

        $received = (string) $request->header('Authorization', '');

        return hash_equals($expected, $received);
    }

    /**
     * app_user_id is set by the mobile SDK (Purchases.logIn(user.id)).
     * We also check the aliases array because RevenueCat merges the
     * anonymous ID the SDK auto-assigns with the real ID the first
     * time logIn is called.
     *
     * @param  list<string>  $aliases
     */
    private function resolveUser(string $appUserId, array $aliases): ?User
    {
        foreach (array_filter(array_merge([$appUserId], $aliases)) as $candidate) {
            $numeric = filter_var($candidate, FILTER_VALIDATE_INT);

            if ($numeric === false) {
                continue;
            }

            $user = User::query()->find((int) $numeric);

            if ($user instanceof User) {
                return $user;
            }
        }

        return null;
    }
}
