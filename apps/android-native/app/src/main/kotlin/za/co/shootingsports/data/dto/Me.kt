package za.co.shootingsports.data.dto

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

/**
 * Shapes for the /api/v1/me endpoints. Mirrors apps/mobile/src/api/me.ts
 * and apps/mobile/src/api/me-feed.ts.
 */

@Serializable
data class MeProfileDto(
    val id: Int,
    val name: String,
    val email: String,
    @SerialName("calendar_slug") val calendarSlug: String? = null,
    @SerialName("home_province") val homeProvince: String? = null,
    @SerialName("home_province_slug") val homeProvinceSlug: String? = null,
    @SerialName("travel_radius_km") val travelRadiusKm: Int? = null,
    val plan: String? = null,
    @SerialName("is_pro") val isPro: Boolean = false,
    @SerialName("on_trial") val onTrial: Boolean = false,
    @SerialName("trial_days_remaining") val trialDaysRemaining: Int = 0,
    val subscription: SubscriptionInfoDto = SubscriptionInfoDto(),
    val capabilities: List<String> = emptyList(),
    @SerialName("has_desk_access") val hasDeskAccess: Boolean = false,
    val limits: MeLimitsDto = MeLimitsDto(),
    val usage: MeUsageDto = MeUsageDto(),
    val remaining: MeRemainingDto = MeRemainingDto(),
    @SerialName("email_prefs") val emailPrefs: MeEmailPrefsDto = MeEmailPrefsDto()
)

@Serializable
data class SubscriptionInfoDto(
    val source: String? = null,
    @SerialName("store_product_id") val storeProductId: String? = null,
    @SerialName("manage_url") val manageUrl: String? = null,
    @SerialName("cancelled_at") val cancelledAt: String? = null,
    @SerialName("expires_at") val expiresAt: String? = null
)

@Serializable
data class MeLimitsDto(
    val follows: Int? = null,
    @SerialName("saved_searches") val savedSearches: Int? = null,
    @SerialName("attended_events_slots") val attendedEventsSlots: Int? = null,
    @SerialName("history_months") val historyMonths: Int? = null,
    val export: Boolean = false,
    @SerialName("household_profiles") val householdProfiles: Int? = null
)

@Serializable
data class MeUsageDto(
    val follows: Int = 0,
    @SerialName("saved_searches") val savedSearches: Int = 0,
    @SerialName("attended_events_slots") val attendedEventsSlots: Int = 0
)

@Serializable
data class MeRemainingDto(
    val follows: Int? = null,
    @SerialName("saved_searches") val savedSearches: Int? = null,
    @SerialName("attended_events_slots") val attendedEventsSlots: Int? = null
)

@Serializable
data class MeEmailPrefsDto(
    val marketing: Boolean = false,
    @SerialName("match_alerts") val matchAlerts: Boolean = false,
    @SerialName("weekly_digest") val weeklyDigest: Boolean = false,
    @SerialName("product_updates") val productUpdates: Boolean = false
)

/** One card in the Manage hub (GET /api/v1/me/capabilities). */
@Serializable
data class CapabilityCardDto(
    val kind: String,
    val title: String,
    val summary: String,
    val items: List<CapabilityItemDto> = emptyList(),
    @SerialName("primary_action") val primaryAction: CapabilityActionDto
)

@Serializable
data class CapabilityItemDto(val name: String, val url: String)

@Serializable
data class CapabilityActionDto(val label: String, val url: String)

/** Saved events pivot (POST /api/v1/me/saved-events). */
@Serializable
data class SaveEventRequest(@SerialName("event_id") val eventId: Int)

@Serializable
data class ManagedEventStatusRequest(val status: String)

@Serializable
data class ManagedEventStatusResponse(
    @SerialName("event_id") val eventId: Int,
    val status: String,
    @SerialName("status_label") val statusLabel: String
)

/** Personalised feed (GET /api/v1/me/feed). */
@Serializable
data class MeFeedResponseDto(
    val data: MeFeedDataDto,
    val meta: MeFeedMetaDto
)

@Serializable
data class MeFeedDataDto(
    val saved: List<EventCardDto> = emptyList(),
    @SerialName("this_weekend") val thisWeekend: List<FeedEntryDto> = emptyList(),
    @SerialName("near_you") val nearYou: List<FeedEntryDto> = emptyList(),
    @SerialName("next_30_days") val next30Days: List<FeedEntryDto> = emptyList()
)

@Serializable
data class MeFeedMetaDto(
    @SerialName("has_follows") val hasFollows: Boolean = false,
    @SerialName("needs_province") val needsProvince: Boolean = false,
    @SerialName("has_home_venue") val hasHomeVenue: Boolean = true
)

fun FeedEntryDto.asEventCard(): EventCardDto = EventCardDto(
    id = id,
    slug = slug,
    title = title,
    startsAt = startsAt,
    endsAt = endsAt,
    allDay = allDay,
    level = level,
    status = status,
    locationLabel = locationLabel,
    bannerUrl = bannerUrl,
    url = url,
    noviceFriendly = noviceFriendly,
    venue = venue,
    host = host,
    disciplines = disciplines,
    lastMaterialChangeAt = lastMaterialChangeAt,
    changed = changed
)

@Serializable
data class FeedEntryDto(
    val id: Int,
    val slug: String,
    val title: String,
    @SerialName("starts_at") val startsAt: String? = null,
    @SerialName("ends_at") val endsAt: String? = null,
    @SerialName("all_day") val allDay: Boolean = false,
    val level: String? = null,
    val status: String? = null,
    @SerialName("location_label") val locationLabel: String = "",
    @SerialName("banner_url") val bannerUrl: String? = null,
    val url: String = "",
    @SerialName("novice_friendly") val noviceFriendly: Boolean? = null,
    val venue: EventVenueDto? = null,
    val host: HostDto? = null,
    val disciplines: List<EventDisciplineDto> = emptyList(),
    @SerialName("last_material_change_at") val lastMaterialChangeAt: String? = null,
    val changed: Boolean? = null,
    val reasons: List<FeedReasonDto> = emptyList()
)

@Serializable
data class FeedReasonDto(
    val type: String,
    val name: String,
    val province: String? = null,
    @SerialName("distance_km") val distanceKm: Int? = null
)
