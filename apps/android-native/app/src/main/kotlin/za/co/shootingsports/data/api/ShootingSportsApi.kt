package za.co.shootingsports.data.api

import za.co.shootingsports.data.dto.CapabilityCardDto
import za.co.shootingsports.data.dto.DataEnvelope
import za.co.shootingsports.data.dto.DataWithMetaEnvelope
import za.co.shootingsports.data.dto.DeviceTokenRequest
import za.co.shootingsports.data.dto.DisciplineDto
import za.co.shootingsports.data.dto.EventCardDto
import za.co.shootingsports.data.dto.EventDetailDto
import za.co.shootingsports.data.dto.EventsListMetaDto
import za.co.shootingsports.data.dto.LoginRequest
import za.co.shootingsports.data.dto.LoginResponse
import za.co.shootingsports.data.dto.MapPayloadDto
import za.co.shootingsports.data.dto.AttendanceConfirmationDto
import za.co.shootingsports.data.dto.DirectorEntryAlertsRequest
import za.co.shootingsports.data.dto.EnquiryReadDto
import za.co.shootingsports.data.dto.ManagedEntriesPayloadDto
import za.co.shootingsports.data.dto.ManagedEnquiryDto
import za.co.shootingsports.data.dto.ManagedEventStatusRequest
import za.co.shootingsports.data.dto.ManagedEventStatusResponse
import za.co.shootingsports.data.dto.MeFeedResponseDto
import za.co.shootingsports.data.dto.MeLogResponseDto
import za.co.shootingsports.data.dto.MeProfileDto
import za.co.shootingsports.data.dto.MobileBootstrapDto
import za.co.shootingsports.data.dto.OrganisationDetailDto
import za.co.shootingsports.data.dto.OrganisationDto
import za.co.shootingsports.data.dto.ProviderDetailDto
import za.co.shootingsports.data.dto.ProviderDto
import za.co.shootingsports.data.dto.SaveEventRequest
import za.co.shootingsports.data.dto.VenueDetailDto
import za.co.shootingsports.data.dto.VenueDto
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.PATCH
import retrofit2.http.POST
import retrofit2.http.Path
import retrofit2.http.Query

/**
 * Retrofit interface mirroring routes/api.php under `/v1/`.
 *
 * Every endpoint is `suspend` so UI callers can collect them from
 * coroutines; the response envelope (`DataEnvelope` / `DataWithMeta`)
 * matches what the Laravel API Resource emits. Repositories unwrap
 * the envelope before returning to view models.
 */
interface ShootingSportsApi {

    // ----- Auth -------------------------------------------------------
    @POST("api/v1/auth/login")
    suspend fun login(@Body body: LoginRequest): LoginResponse

    @POST("api/v1/auth/logout")
    suspend fun logout()

    // ----- Discovery (public) -----------------------------------------
    @GET("api/v1/events")
    suspend fun listEvents(
        @Query("family") family: String? = null,
        @Query("discipline") discipline: String? = null,
        @Query("province") province: String? = null,
        @Query("venue") venue: String? = null,
        @Query("from") from: String? = null,
        @Query("to") to: String? = null,
        @Query("weekend") weekend: Int? = null,
        @Query("novice") novice: Int? = null,
        @Query("confirmed") confirmed: Int? = null,
        @Query("near") near: String? = null,
        @Query("radius") radius: Int? = null,
        @Query("lat") lat: Double? = null,
        @Query("lng") lng: Double? = null,
        @Query("limit") limit: Int? = null
    ): DataWithMetaEnvelope<List<EventCardDto>, EventsListMetaDto>

    @GET("api/v1/events/{slug}")
    suspend fun fetchEvent(@Path("slug") slug: String): DataEnvelope<EventDetailDto>

    @GET("api/v1/disciplines")
    suspend fun listDisciplines(): DataEnvelope<List<DisciplineDto>>

    @GET("api/v1/organisations")
    suspend fun listOrganisations(
        @Query("province") province: String? = null,
        @Query("q") query: String? = null,
        @Query("visitors") visitors: Int? = null,
        @Query("type") type: String? = null
    ): DataEnvelope<List<OrganisationDto>>

    @GET("api/v1/organisations/{slug}")
    suspend fun fetchOrganisation(@Path("slug") slug: String): DataEnvelope<OrganisationDetailDto>

    @GET("api/v1/venues")
    suspend fun listVenues(
        @Query("province") province: String? = null,
        @Query("q") query: String? = null
    ): DataEnvelope<List<VenueDto>>

    @GET("api/v1/venues/{slug}")
    suspend fun fetchVenue(@Path("slug") slug: String): DataEnvelope<VenueDetailDto>

    @GET("api/v1/providers")
    suspend fun listProviders(
        @Query("province") province: String? = null,
        @Query("category") category: String? = null,
        @Query("q") query: String? = null
    ): DataEnvelope<List<ProviderDto>>

    @GET("api/v1/providers/{slug}")
    suspend fun fetchProvider(@Path("slug") slug: String): DataEnvelope<ProviderDetailDto>

    @GET("api/v1/map")
    suspend fun fetchMap(): MapPayloadDto

    @GET("api/v1/mobile/bootstrap")
    suspend fun fetchBootstrap(): MobileBootstrapDto

    // ----- Shooter / Me (bearer-authed) -------------------------------
    @GET("api/v1/me")
    suspend fun fetchMe(): DataEnvelope<MeProfileDto>

    @PATCH("api/v1/me")
    suspend fun updateMe(@Body body: DirectorEntryAlertsRequest): DataEnvelope<MeProfileDto>

    @GET("api/v1/me/capabilities")
    suspend fun fetchCapabilities(): DataEnvelope<List<CapabilityCardDto>>

    @GET("api/v1/me/feed")
    suspend fun fetchMeFeed(): MeFeedResponseDto

    @GET("api/v1/me/saved-events")
    suspend fun listSavedEvents(): DataEnvelope<List<EventCardDto>>

    @POST("api/v1/me/saved-events")
    suspend fun saveEvent(@Body body: SaveEventRequest)

    @DELETE("api/v1/me/saved-events/{eventId}")
    suspend fun unsaveEvent(@Path("eventId") eventId: Int)

    @POST("api/v1/me/device-tokens")
    suspend fun registerDeviceToken(@Body body: DeviceTokenRequest)

    @retrofit2.http.HTTP(method = "DELETE", path = "api/v1/me/device-tokens", hasBody = true)
    suspend fun unregisterDeviceToken(@Body body: DeviceTokenRequest)

    @GET("api/v1/me/events")
    suspend fun listManagedEvents(): DataEnvelope<List<EventCardDto>>

    @PATCH("api/v1/me/events/{eventId}/status")
    suspend fun updateManagedEventStatus(
        @Path("eventId") eventId: Int,
        @Body body: ManagedEventStatusRequest
    ): ManagedEventStatusResponse

    @GET("api/v1/me/events/{eventId}/entries")
    suspend fun listManagedEntries(@Path("eventId") eventId: Int): DataEnvelope<ManagedEntriesPayloadDto>

    @POST("api/v1/me/events/{eventId}/entries/{entryId}/attendance")
    suspend fun confirmAttendance(
        @Path("eventId") eventId: Int,
        @Path("entryId") entryId: Int
    ): AttendanceConfirmationDto

    @GET("api/v1/me/enquiries")
    suspend fun listManagedEnquiries(): DataEnvelope<List<ManagedEnquiryDto>>

    @POST("api/v1/me/enquiries/{enquiryId}/read")
    suspend fun markEnquiryRead(@Path("enquiryId") enquiryId: Int): EnquiryReadDto

    @GET("api/v1/me/log")
    suspend fun listAttendanceLog(@Query("year") year: Int? = null): MeLogResponseDto
}
