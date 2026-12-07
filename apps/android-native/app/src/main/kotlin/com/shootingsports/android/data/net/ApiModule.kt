package com.shootingsports.android.data.net

import com.jakewharton.retrofit2.converter.kotlinx.serialization.asConverterFactory
import com.shootingsports.android.data.api.ShootingSportsApi
import java.util.concurrent.TimeUnit
import kotlinx.serialization.ExperimentalSerializationApi
import kotlinx.serialization.json.Json
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit

/**
 * Builds the shared OkHttp + Retrofit stack.
 *
 * Base URL is configurable per-build so the debug variant can point
 * at Laragon on the dev machine. Production uses the live domain.
 * The JSON parser is kotlinx-serialization configured to tolerate
 * unknown fields: the backend grows its EventResource shape over
 * time (extra meta, new flags) and we never want an older APK to
 * crash on a new field.
 */
object ApiModule {
    /**
     * Opt in to lenient JSON: the API has a few legacy fields
     * typed as `number | string` that kotlinx-serialization only
     * accepts with `isLenient = true`.
     */
    @OptIn(ExperimentalSerializationApi::class)
    val json: Json = Json {
        ignoreUnknownKeys = true
        isLenient = true
        explicitNulls = false
        encodeDefaults = true
    }

    fun buildOkHttp(tokenStore: TokenStore, debug: Boolean): OkHttpClient {
        val logging = HttpLoggingInterceptor().apply {
            level = if (debug) HttpLoggingInterceptor.Level.BASIC else HttpLoggingInterceptor.Level.NONE
            redactHeader("Authorization")
        }

        return OkHttpClient.Builder()
            .addInterceptor(AuthInterceptor(tokenProvider = { tokenStore.blockingSnapshot() }))
            .addInterceptor(logging)
            .connectTimeout(15, TimeUnit.SECONDS)
            .readTimeout(30, TimeUnit.SECONDS)
            .writeTimeout(30, TimeUnit.SECONDS)
            .retryOnConnectionFailure(true)
            .build()
    }

    fun buildApi(baseUrl: String, client: OkHttpClient): ShootingSportsApi {
        val contentType = "application/json".toMediaType()
        return Retrofit.Builder()
            .baseUrl(normalise(baseUrl))
            .client(client)
            .addConverterFactory(json.asConverterFactory(contentType))
            .build()
            .create(ShootingSportsApi::class.java)
    }

    /**
     * Retrofit requires the base URL to end with a slash; the rest
     * of the app passes URLs without that trailing character.
     */
    private fun normalise(url: String): String =
        if (url.endsWith("/")) url else "$url/"
}
