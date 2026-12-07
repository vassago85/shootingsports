package za.co.shootingsports.data.repository

import za.co.shootingsports.data.api.ShootingSportsApi
import za.co.shootingsports.data.dto.CapabilityCardDto
import za.co.shootingsports.data.dto.DeviceTokenRequest
import za.co.shootingsports.data.dto.EventCardDto
import za.co.shootingsports.data.dto.MeFeedResponseDto
import za.co.shootingsports.data.dto.MeProfileDto
import za.co.shootingsports.data.dto.SaveEventRequest

/**
 * Shooter-authenticated endpoints under the /api/v1/me prefix. Every
 * call requires a bearer token; the
 * [za.co.shootingsports.data.net.AuthInterceptor] adds it before the
 * request leaves OkHttp.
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
