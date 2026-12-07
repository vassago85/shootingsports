package za.co.shootingsports.data.repository

import za.co.shootingsports.data.api.ShootingSportsApi
import za.co.shootingsports.data.dto.EventCardDto
import za.co.shootingsports.data.dto.EventDetailDto
import za.co.shootingsports.data.dto.EventFilterSuggestionDto
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.data.net.ApiModule
import za.co.shootingsports.data.net.toApiException

/**
 * Calendar + Home filters, mirroring EventFilters in
 * apps/mobile/src/api/events.ts.
 */
data class EventFilters(
    val family: String? = null,
    val discipline: String? = null,
    val province: String? = null,
    val venue: String? = null,
    val from: String? = null,
    val to: String? = null,
    val weekend: Boolean = false,
    val novice: Boolean = false,
    val limit: Int? = null
)

data class EventList(
    val events: List<EventCardDto>,
    val count: Int,
    val suggestion: EventFilterSuggestionDto?
)

class EventsRepository(private val api: ShootingSportsApi) {
    suspend fun list(filters: EventFilters = EventFilters()): EventList = runApi("/events") {
        val envelope = api.listEvents(
            family = filters.family,
            discipline = filters.discipline,
            province = filters.province,
            venue = filters.venue,
            from = filters.from,
            to = filters.to,
            weekend = if (filters.weekend) 1 else null,
            novice = if (filters.novice) 1 else null,
            limit = filters.limit
        )
        EventList(
            events = envelope.data,
            count = envelope.meta.count,
            suggestion = envelope.meta.suggestion
        )
    }

    suspend fun detail(slug: String): EventDetailDto = runApi("/events/$slug") {
        api.fetchEvent(slug).data
    }
}

/**
 * Tiny wrapper: translate any transport throwable into our
 * [ApiException] shape before it reaches the UI.
 */
internal inline fun <T> runApi(path: String, block: () -> T): T {
    return try {
        block()
    } catch (e: Throwable) {
        if (e is ApiException) throw e
        throw e.toApiException(ApiModule.json, path)
    }
}
