package com.shootingsports.android.data.dto

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

/**
 * Shape of nested venue, host.organisation and disciplines mirrors
 * the live GET /api/v1/events response. Mirrors
 * apps/mobile/src/api/events.ts.
 */
@Serializable
data class EventVenueDto(
    val slug: String,
    val name: String,
    val town: String? = null,
    val province: String? = null,
    @SerialName("province_slug") val provinceSlug: String? = null,
    val lat: Double? = null,
    val lng: Double? = null,
    val address: String? = null
)

@Serializable
data class EventDisciplineDto(
    val slug: String,
    val name: String,
    @SerialName("display_name") val displayName: String? = null,
    val family: String? = null
)

@Serializable
data class HostOrganisationDto(
    val slug: String,
    val name: String,
    @SerialName("short_name") val shortName: String? = null,
    @SerialName("logo_url") val logoUrl: String? = null
)

@Serializable
data class HostDto(
    val name: String,
    val organisation: HostOrganisationDto? = null
)

@Serializable
data class EventCardDto(
    val id: Int,
    val slug: String,
    val title: String,
    @SerialName("starts_at") val startsAt: String? = null,
    @SerialName("ends_at") val endsAt: String? = null,
    @SerialName("all_day") val allDay: Boolean = false,
    val level: String? = null,
    val status: String? = null,
    @SerialName("entry_url") val entryUrl: String? = null,
    @SerialName("entry_fee_cents") val entryFeeCents: Int? = null,
    @SerialName("member_fee_cents") val memberFeeCents: Int? = null,
    @SerialName("location_label") val locationLabel: String = "",
    @SerialName("banner_url") val bannerUrl: String? = null,
    val url: String = "",
    @SerialName("novice_friendly") val noviceFriendly: Boolean? = null,
    val venue: EventVenueDto? = null,
    val host: HostDto? = null,
    val disciplines: List<EventDisciplineDto> = emptyList(),
    @SerialName("last_material_change_at") val lastMaterialChangeAt: String? = null,
    /** Only present when fetched via the saved-events pivot. */
    val changed: Boolean? = null
)

@Serializable
data class EventDetailDto(
    val id: Int,
    val slug: String,
    val title: String,
    @SerialName("starts_at") val startsAt: String? = null,
    @SerialName("ends_at") val endsAt: String? = null,
    @SerialName("all_day") val allDay: Boolean = false,
    val level: String? = null,
    val status: String? = null,
    @SerialName("entry_url") val entryUrl: String? = null,
    @SerialName("entry_fee_cents") val entryFeeCents: Int? = null,
    @SerialName("member_fee_cents") val memberFeeCents: Int? = null,
    @SerialName("location_label") val locationLabel: String = "",
    @SerialName("banner_url") val bannerUrl: String? = null,
    val url: String = "",
    @SerialName("novice_friendly") val noviceFriendly: Boolean? = null,
    val venue: EventVenueDto? = null,
    val venues: List<EventVenueDto> = emptyList(),
    val host: HostDto? = null,
    val disciplines: List<EventDisciplineDto> = emptyList(),
    val description: String? = null,
    @SerialName("results_url") val resultsUrl: String? = null,
    @SerialName("round_count") val roundCount: Int? = null,
    @SerialName("target_count") val targetCount: Int? = null,
    @SerialName("stage_count") val stageCount: Int? = null
)

/**
 * Keys the backend copilot can suggest removing when the filter combo
 * returns an empty set. Mirrors EventFilterSuggestionKey in
 * apps/mobile/src/api/events.ts.
 */
@Serializable
data class EventFilterSuggestionDto(
    val filter: String,
    @SerialName("would_show") val wouldShow: Int
)

@Serializable
data class EventsListMetaDto(
    val count: Int = 0,
    val suggestion: EventFilterSuggestionDto? = null
)
