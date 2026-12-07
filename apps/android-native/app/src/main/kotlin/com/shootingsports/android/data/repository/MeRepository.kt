package com.shootingsports.android.data.repository

import com.shootingsports.android.data.api.ShootingSportsApi
import com.shootingsports.android.data.dto.CapabilityCardDto
import com.shootingsports.android.data.dto.DeviceTokenRequest
import com.shootingsports.android.data.dto.EventCardDto
import com.shootingsports.android.data.dto.MeFeedResponseDto
import com.shootingsports.android.data.dto.MeProfileDto
import com.shootingsports.android.data.dto.SaveEventRequest

/**
 * Shooter-authenticated endpoints under /api/v1/me/*. Every call
 * requires a bearer token; the [com.shootingsports.android.data.net.AuthInterceptor]
 * adds it before the request leaves OkHttp.
 */
class MeRepository(private val api: ShootingSportsApi) {

    suspend fun profile(): MeProfileDto = runApi("/me") { api.fetchMe().data }

    suspend fun capabilities(): List<CapabilityCardDto> =
        runApi("/me/capabilities") { api.fetchCapabilities().data }

    suspend fun feed(): MeFeedResponseDto = runApi("/me/feed") { api.fetchMeFeed() }

    suspend fun savedEvents(): List<EventCardDto> =
        runApi("/me/saved-events") { api.listSavedEvents().data }

    suspend fun saveEvent(eventId: Int): Unit =
        runApi("/me/saved-events") { api.saveEvent(SaveEventRequest(eventId)) }

    suspend fun unsaveEvent(eventId: Int): Unit =
        runApi("/me/saved-events/$eventId") { api.unsaveEvent(eventId) }

    suspend fun registerDeviceToken(token: String): Unit =
        runApi("/me/device-tokens") {
            api.registerDeviceToken(DeviceTokenRequest(token, platform = "android"))
        }

    suspend fun unregisterDeviceToken(token: String): Unit =
        runApi("/me/device-tokens") {
            api.unregisterDeviceToken(DeviceTokenRequest(token, platform = "android"))
        }
}
