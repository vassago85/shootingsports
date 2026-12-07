package com.shootingsports.android.data

import android.content.Context
import com.shootingsports.android.BuildConfig
import com.shootingsports.android.data.api.ShootingSportsApi
import com.shootingsports.android.data.net.ApiModule
import com.shootingsports.android.data.net.TokenStore
import com.shootingsports.android.data.preferences.UserPreferences
import com.shootingsports.android.data.repository.AuthRepository
import com.shootingsports.android.data.repository.DiscoveryRepository
import com.shootingsports.android.data.repository.EventsRepository
import com.shootingsports.android.data.repository.MeRepository

/**
 * Manual service locator. Compose-only app, bounded by a handful of
 * singletons — a dedicated DI framework (Hilt / Koin) would be more
 * ceremony than value at this stage. Swap for Hilt the moment a
 * second variant source set needs its own wiring.
 *
 * Call [initialise] once from [com.shootingsports.android.ShootingSportsApp]
 * so Compose previews can skip network wiring without blowing up.
 */
object ServiceLocator {
    private lateinit var appContext: Context

    /**
     * Production base URL — the Laravel site. Debug builds can override
     * this via BuildConfig if a reverse-tunnelled dev server is needed.
     */
    private const val PROD_BASE_URL: String = "https://shootingsports.co.za"

    val baseUrl: String
        get() = PROD_BASE_URL

    val tokenStore: TokenStore by lazy { TokenStore(appContext) }
    val userPreferences: UserPreferences by lazy { UserPreferences(appContext) }

    private val okHttpClient by lazy { ApiModule.buildOkHttp(tokenStore, debug = BuildConfig.DEBUG) }

    val api: ShootingSportsApi by lazy { ApiModule.buildApi(baseUrl, okHttpClient) }

    val events: EventsRepository by lazy { EventsRepository(api) }
    val discovery: DiscoveryRepository by lazy { DiscoveryRepository(api) }
    val me: MeRepository by lazy { MeRepository(api) }
    val auth: AuthRepository by lazy { AuthRepository(api, tokenStore) }

    fun initialise(context: Context) {
        appContext = context.applicationContext
    }
}
