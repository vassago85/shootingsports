package za.co.shootingsports.data

import android.content.Context
import za.co.shootingsports.BuildConfig
import za.co.shootingsports.data.api.ShootingSportsApi
import za.co.shootingsports.data.net.ApiModule
import za.co.shootingsports.data.net.TokenStore
import za.co.shootingsports.data.preferences.UserPreferences
import za.co.shootingsports.data.repository.AuthRepository
import za.co.shootingsports.data.repository.DiscoveryRepository
import za.co.shootingsports.data.repository.EventsRepository
import za.co.shootingsports.data.repository.MeRepository

/**
 * Manual service locator. Compose-only app, bounded by a handful of
 * singletons — a dedicated DI framework (Hilt / Koin) would be more
 * ceremony than value at this stage. Swap for Hilt the moment a
 * second variant source set needs its own wiring.
 *
 * Call [initialise] once from [za.co.shootingsports.ShootingSportsApp]
 * so Compose previews can skip network wiring without blowing up.
 */
object ServiceLocator {
    private lateinit var appContext: Context

    /**
     * Production base URL — the Laravel site. Debug builds can
     * override this via `DEV_API_BASE_URL` in `local.properties` so a
     * contributor can hit Laragon (`http://10.0.2.2:8000`) or an
     * ngrok tunnel without editing code or re-signing. Release builds
     * always use production, regardless of `local.properties`.
     */
    private const val PROD_BASE_URL: String = "https://shootingsports.co.za"

    val baseUrl: String
        get() = if (BuildConfig.DEBUG && BuildConfig.DEV_API_BASE_URL.isNotBlank()) {
            BuildConfig.DEV_API_BASE_URL
        } else {
            PROD_BASE_URL
        }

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
