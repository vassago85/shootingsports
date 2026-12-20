package za.co.shootingsports.data.repository

import za.co.shootingsports.data.api.ShootingSportsApi
import za.co.shootingsports.data.dto.AttendanceConfirmationDto
import za.co.shootingsports.data.dto.CapabilityCardDto
import za.co.shootingsports.data.dto.DeviceTokenRequest
import za.co.shootingsports.data.dto.DirectorEntryAlertsRequest
import za.co.shootingsports.data.dto.EventCardDto
import za.co.shootingsports.data.dto.ManagedEntriesPayloadDto
import za.co.shootingsports.data.dto.ManagedEnquiryDto
import za.co.shootingsports.data.dto.ManagedEventStatusRequest
import za.co.shootingsports.data.dto.ManagedEventStatusResponse
import za.co.shootingsports.data.dto.MeFeedResponseDto
import za.co.shootingsports.data.dto.MeLogResponseDto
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

    suspend fun updateDirectorEntryAlerts(enabled: Boolean): MeProfileDto =
        runApi("/me") { api.updateMe(DirectorEntryAlertsRequest(enabled)).data }

    suspend fun capabilities(): List<CapabilityCardDto> =
        runApi("/me/capabilities") { api.fetchCapabilities().data }

    suspend fun feed(): MeFeedResponseDto = runApi("/me/feed") { api.fetchMeFeed() }

    suspend fun savedEvents(): List<EventCardDto> =
        runApi("/me/saved-events") { api.listSavedEvents().data }

    suspend fun saveEvent(eventId: Int): Unit =
        runApi("/me/saved-events") { api.saveEvent(SaveEventRequest(eventId)) }

    suspend fun unsaveEvent(eventId: Int): Unit =
        runApi("/me/saved-events/$eventId") { api.unsaveEvent(eventId) }

    suspend fun managedEvents(): List<EventCardDto> =
        runApi("/me/events") { api.listManagedEvents().data }

    suspend fun updateManagedEventStatus(eventId: Int, status: String): ManagedEventStatusResponse =
        runApi("/me/events/$eventId/status") {
            api.updateManagedEventStatus(eventId, ManagedEventStatusRequest(status))
        }

    suspend fun managedEntries(eventId: Int): ManagedEntriesPayloadDto =
        runApi("/me/events/$eventId/entries") { api.listManagedEntries(eventId).data }

    suspend fun confirmAttendance(eventId: Int, entryId: Int): AttendanceConfirmationDto =
        runApi("/me/events/$eventId/entries/$entryId/attendance") {
            api.confirmAttendance(eventId, entryId)
        }

    suspend fun managedEnquiries(): List<ManagedEnquiryDto> =
        runApi("/me/enquiries") { api.listManagedEnquiries().data }

    suspend fun markEnquiryRead(enquiryId: Int): Unit =
        runApi("/me/enquiries/$enquiryId/read") { api.markEnquiryRead(enquiryId) }

    suspend fun attendanceLog(year: Int? = null): MeLogResponseDto =
        runApi("/me/log") { api.listAttendanceLog(year) }

    suspend fun registerDeviceToken(token: String): Unit =
        runApi("/me/device-tokens") {
            api.registerDeviceToken(DeviceTokenRequest(token, platform = "android"))
        }

    suspend fun unregisterDeviceToken(token: String): Unit =
        runApi("/me/device-tokens") {
            api.unregisterDeviceToken(DeviceTokenRequest(token, platform = "android"))
        }
}
