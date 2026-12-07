package za.co.shootingsports.data.repository

import android.os.Build
import za.co.shootingsports.data.api.ShootingSportsApi
import za.co.shootingsports.data.dto.LoginRequest
import za.co.shootingsports.data.dto.StoredUserDto
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.data.net.ApiModule
import za.co.shootingsports.data.net.TokenStore
import za.co.shootingsports.data.net.toApiException
import kotlinx.coroutines.flow.StateFlow

/**
 * Authentication flow. Logs the shooter in against Sanctum, persists
 * the bearer token to the encrypted store, and exposes a
 * [tokenFlow] UI can observe to drive the signed-in-vs-signed-out
 * shell.
 */
class AuthRepository(
    private val api: ShootingSportsApi,
    private val tokens: TokenStore
) {
    val tokenFlow: StateFlow<String?> = tokens.tokenFlow

    val isSignedIn: Boolean get() = tokens.tokenFlow.value != null

    suspend fun login(email: String, password: String): StoredUserDto {
        try {
            val response = api.login(
                LoginRequest(
                    email = email,
                    password = password,
                    deviceName = deviceLabel()
                )
            )
            tokens.save(response.token)
            return response.user.resolve()
        } catch (e: Throwable) {
            if (e is ApiException) throw e
            throw e.toApiException(ApiModule.json, path = "/auth/login")
        }
    }

    /**
     * Best-effort logout: revoke the token server-side when possible
     * but always clear the local copy so the Me tab flips to signed-out
     * even when the network is down.
     */
    suspend fun logout() {
        runCatching { api.logout() }
        tokens.clear()
    }

    private fun deviceLabel(): String {
        val model = (Build.MANUFACTURER + " " + Build.MODEL).trim()
        val suffix = System.currentTimeMillis().toString(16)
        return "android:${model}:$suffix"
    }
}
