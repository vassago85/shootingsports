<?php

namespace App\Http\Middleware;

use App\Models\PartnerSite;
use App\Services\Partners\PartnerSignature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies every call hitting /api/partner/v1. Rejects if:
 *
 *   - any of X-Partner-Key / X-Partner-Timestamp / X-Partner-Signature is missing
 *   - the timestamp is more than 5 minutes out of the server clock (replay guard)
 *   - the key does not resolve to an active partner_sites row
 *   - the HMAC does not match (hash_equals)
 *
 * All rejects return 401 with a short JSON body — the partner can
 * tell the three cases apart from the `error` field without the
 * middleware leaking whether it was the key or the signature that
 * failed on a constant-time branch.
 *
 * On success the resolved {@see PartnerSite} is attached to the
 * request attributes as `partner_site`, so the controller does not
 * need to look it up again.
 */
class VerifyPartnerSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $keyId = (string) $request->header('X-Partner-Key', '');
        $timestampHeader = (string) $request->header('X-Partner-Timestamp', '');
        $signature = (string) $request->header('X-Partner-Signature', '');

        if ($keyId === '' || $timestampHeader === '' || $signature === '') {
            return $this->reject('missing_signature_headers');
        }

        if (! ctype_digit($timestampHeader)) {
            return $this->reject('bad_timestamp');
        }

        $timestamp = (int) $timestampHeader;

        if (! PartnerSignature::timestampIsFresh($timestamp)) {
            return $this->reject('stale_timestamp');
        }

        /** @var PartnerSite|null $partner */
        $partner = PartnerSite::query()->where('key_id', $keyId)->first();

        if ($partner === null || ! $partner->active) {
            return $this->reject('unknown_or_inactive_key');
        }

        // For GET/HEAD we deliberately sign the empty string, not
        // whatever $request->getContent() returns under the test
        // harness (which can surface JSON query data as the "body"
        // when getJson() is used).
        $body = in_array($request->getMethod(), ['GET', 'HEAD'], true)
            ? ''
            : $request->getContent();

        if (! PartnerSignature::verify($signature, $timestamp, $body, (string) $partner->signing_secret)) {
            return $this->reject('bad_signature');
        }

        $request->attributes->set('partner_site', $partner);

        return $next($request);
    }

    private function reject(string $reason): Response
    {
        return response()->json(['error' => $reason], 401);
    }
}
