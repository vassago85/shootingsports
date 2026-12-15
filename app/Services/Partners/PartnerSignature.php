<?php

namespace App\Services\Partners;

use App\Http\Middleware\VerifyPartnerSignature;
use App\Jobs\NotifyPartnerOfCheckout;

/**
 * Shared HMAC-SHA256 helper. Used by both sides of the integration:
 *
 *  - {@see VerifyPartnerSignature} verifies the
 *    signature on an inbound partner call.
 *  - {@see NotifyPartnerOfCheckout} signs an outbound
 *    webhook so the partner can prove it came from us.
 *
 * The signed payload is always `timestamp + "." + body`. For GET
 * requests `body` is the empty string, so the signature only binds
 * the timestamp — which is what the partner (and we) pass through
 * `hash_equals` to defeat timing attacks.
 */
final class PartnerSignature
{
    /**
     * The clock-skew window, in seconds. A request with a timestamp
     * outside `[now-window, now+window]` is rejected, matching the
     * design spec and preventing replay of an old signed request.
     */
    public const int SkewWindowSeconds = 300;

    public static function compute(int $timestamp, string $body, string $secret): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    public static function verify(string $expected, int $timestamp, string $body, string $secret): bool
    {
        if ($secret === '' || $expected === '') {
            return false;
        }

        return hash_equals(self::compute($timestamp, $body, $secret), $expected);
    }

    public static function timestampIsFresh(int $timestamp, ?int $now = null): bool
    {
        $now ??= time();

        return abs($now - $timestamp) <= self::SkewWindowSeconds;
    }
}
