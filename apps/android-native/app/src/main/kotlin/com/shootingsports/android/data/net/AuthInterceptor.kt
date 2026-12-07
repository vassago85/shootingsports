package com.shootingsports.android.data.net

import kotlinx.coroutines.runBlocking
import okhttp3.Interceptor
import okhttp3.Response

/**
 * Attaches the Sanctum bearer token to every outgoing request. Follows
 * the same policy as apps/mobile/src/api/client.ts: public endpoints
 * on `/api/v1/*` work without a token, but if a token is present we
 * send it so the server can decide whether to upgrade the response
 * (for example `/events` returns a `saved` flag when auth'd).
 *
 * `Accept` is forced to `application/json` so Laravel never returns an
 * HTML error page; `User-Agent` tags the request so server-side logs
 * can split native Android traffic from the web client.
 */
class AuthInterceptor(
    private val tokenProvider: () -> String?,
    private val userAgent: String = "ShootingSports-Android/${BuildMeta.VERSION}"
) : Interceptor {
    override fun intercept(chain: Interceptor.Chain): Response {
        val original = chain.request()
        val builder = original.newBuilder()
            .header("Accept", "application/json")
            .header("User-Agent", userAgent)

        val token = tokenProvider()
        if (token != null && original.header("Authorization") == null) {
            builder.header("Authorization", "Bearer $token")
        }

        return chain.proceed(builder.build())
    }
}

/**
 * Suspend-free bridge for tests and the single-threaded interceptor
 * chain. The call happens on an OkHttp dispatcher thread, which is
 * safe to block briefly for the one disk read that fetches the token.
 */
internal fun TokenStore.blockingSnapshot(): String? = runBlocking { current() }

/** Centralises the version string we stamp into User-Agent. */
object BuildMeta {
    const val VERSION = "0.1.0"
}
