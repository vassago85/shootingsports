package za.co.shootingsports.data.dto

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

/**
 * Shapes for GET /api/v1/organisations, /venues, /providers,
 * /disciplines, /map and /mobile/bootstrap. Mirrors the TypeScript
 * clients under apps/mobile/src/api/.
 */

@Serializable
data class OrganisationDto(
    val id: Int,
    val slug: String,
    val name: String,
    @SerialName("short_name") val shortName: String? = null,
    val type: String? = null,
    val town: String? = null,
    val province: String? = null,
    @SerialName("province_slug") val provinceSlug: String? = null,
    @SerialName("logo_url") val logoUrl: String? = null,
    val url: String = "",
    val group: String = "regional",
    @SerialName("visitors_welcome") val visitorsWelcome: Boolean? = null,
    val disciplines: List<SimpleRefDto> = emptyList()
)

@Serializable
data class VenueDto(
    val id: Int,
    val slug: String,
    val name: String,
    val town: String? = null,
    val province: String? = null,
    @SerialName("province_slug") val provinceSlug: String? = null,
    val lat: Double? = null,
    val lng: Double? = null,
    val url: String = "",
    @SerialName("logo_url") val logoUrl: String? = null,
    val summary: String? = null,
    val disciplines: List<SimpleRefDto> = emptyList(),
    @SerialName("upcoming_count") val upcomingCount: Int = 0
)

@Serializable
data class ProviderDto(
    val id: Int,
    val slug: String,
    val name: String,
    val category: String? = null,
    @SerialName("category_label") val categoryLabel: String? = null,
    val town: String? = null,
    val province: String? = null,
    @SerialName("province_slug") val provinceSlug: String? = null,
    val tagline: String? = null,
    val summary: String? = null,
    @SerialName("logo_url") val logoUrl: String? = null,
    val tier: String? = null,
    val url: String = ""
)

@Serializable
data class DisciplineDto(
    val id: Int,
    val slug: String,
    val name: String,
    @SerialName("display_name") val displayName: String,
    val family: String? = null,
    @SerialName("family_label") val familyLabel: String? = null,
    @SerialName("short_blurb") val shortBlurb: String? = null,
    @SerialName("parent_id") val parentId: Int? = null,
    @SerialName("upcoming_count") val upcomingCount: Int = 0,
    val url: String = ""
)

@Serializable
data class SimpleRefDto(val slug: String, val name: String)

/**
 * Category chip shape for the Supplier screen — mirrors
 * `ProviderDetailResource::toArray`'s `primary_categories` /
 * `service_categories` entries.
 */
@Serializable
data class CategoryChipDto(val slug: String, val label: String)

/**
 * Detail payload for GET /api/v1/providers/{slug}. Returned inside a
 * `data` envelope; the mobile Supplier screen uses it to render the
 * full-bleed supplier page with Call / WhatsApp / Email / Website /
 * Directions actions.
 */
@Serializable
data class ProviderDetailDto(
    val id: Int,
    val slug: String,
    val name: String,
    val initials: String = "",
    val category: String? = null,
    @SerialName("category_label") val categoryLabel: String? = null,
    val town: String? = null,
    val province: String? = null,
    @SerialName("province_slug") val provinceSlug: String? = null,
    val metro: String? = null,
    val tagline: String? = null,
    val description: String? = null,
    @SerialName("logo_url") val logoUrl: String? = null,
    val tier: String? = null,
    val url: String = "",
    val phone: String? = null,
    val email: String? = null,
    @SerialName("website_url") val websiteUrl: String? = null,
    val lat: Double? = null,
    val lng: Double? = null,
    @SerialName("primary_categories") val primaryCategories: List<CategoryChipDto> = emptyList(),
    @SerialName("service_categories") val serviceCategories: List<CategoryChipDto> = emptyList(),
    val disciplines: List<SimpleRefDto> = emptyList()
)

/**
 * Detail payload for GET /api/v1/organisations/{slug}. Backs the
 * mobile Club screen (header, description, contact actions and the
 * pending Follow button once that lands).
 */
@Serializable
data class OrganisationDetailDto(
    val id: Int,
    val slug: String,
    val name: String,
    @SerialName("short_name") val shortName: String? = null,
    val type: String? = null,
    @SerialName("type_label") val typeLabel: String? = null,
    val town: String? = null,
    val province: String? = null,
    @SerialName("province_slug") val provinceSlug: String? = null,
    @SerialName("logo_url") val logoUrl: String? = null,
    val url: String = "",
    val group: String = "regional",
    val description: String? = null,
    @SerialName("visitors_welcome") val visitorsWelcome: Boolean? = null,
    @SerialName("private_contact") val privateContact: Boolean = false,
    val phone: String? = null,
    val email: String? = null,
    @SerialName("website_url") val websiteUrl: String? = null,
    @SerialName("facebook_url") val facebookUrl: String? = null,
    @SerialName("instagram_url") val instagramUrl: String? = null,
    @SerialName("whatsapp_url") val whatsappUrl: String? = null,
    val parent: OrganisationRefDto? = null,
    val disciplines: List<SimpleRefDto> = emptyList()
)

@Serializable
data class OrganisationRefDto(
    val slug: String,
    val name: String,
    @SerialName("short_name") val shortName: String? = null
)

/**
 * Detail payload for GET /api/v1/venues/{slug}. Includes up to ten
 * upcoming matches at the range so the mobile Range screen can render
 * an inline list without a second round-trip.
 */
@Serializable
data class VenueDetailDto(
    val id: Int,
    val slug: String,
    val name: String,
    val town: String? = null,
    val province: String? = null,
    @SerialName("province_slug") val provinceSlug: String? = null,
    val address: String? = null,
    val lat: Double? = null,
    val lng: Double? = null,
    val url: String = "",
    @SerialName("logo_url") val logoUrl: String? = null,
    val description: String? = null,
    @SerialName("website_url") val websiteUrl: String? = null,
    val email: String? = null,
    val disciplines: List<SimpleRefDto> = emptyList(),
    @SerialName("upcoming_events") val upcomingEvents: List<EventCardDto> = emptyList()
)

/** Map payload (GET /api/v1/map) — not wrapped in a `data` envelope. */
@Serializable
data class MapPayloadDto(
    val pins: List<MapPinDto> = emptyList(),
    val centroids: List<MapCentroidDto> = emptyList(),
    @SerialName("total_matches") val totalMatches: Int = 0
)

@Serializable
data class MapPinDto(
    val slug: String,
    val name: String,
    val town: String? = null,
    val province: String? = null,
    @SerialName("province_slug") val provinceSlug: String? = null,
    val lat: Double,
    val lng: Double,
    val count: Int
)

@Serializable
data class MapCentroidDto(
    val slug: String,
    val label: String,
    val lat: Double,
    val lng: Double
)

/** Device token upsert (POST /api/v1/me/device-tokens). */
@Serializable
data class DeviceTokenRequest(val token: String, val platform: String = "android")

/** Mobile bootstrap (GET /api/v1/mobile/bootstrap) — public, not enveloped. */
@Serializable
data class MobileBootstrapDto(val iap: BootstrapIapDto = BootstrapIapDto())

@Serializable
data class BootstrapIapDto(
    val enabled: Boolean = false,
    @SerialName("ios_api_key") val iosApiKey: String? = null,
    @SerialName("android_api_key") val androidApiKey: String? = null,
    @SerialName("entitlement_id") val entitlementId: String = "pro"
)
