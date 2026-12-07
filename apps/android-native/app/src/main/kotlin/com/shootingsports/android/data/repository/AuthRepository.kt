package com.shootingsports.android.data.repository

import android.os.Build
import com.shootingsports.android.data.api.ShootingSportsApi
import com.shootingsports.android.data.dto.LoginRequest
import com.shootingsports.android.data.dto.StoredUserDto
import com.shootingsports.android.data.net.ApiException
import com.shootingsports.android.data.net.ApiModule
import com.shootingsports.android.data.net.TokenStore
import com.shootingsports.android.data.net.toApiException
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
