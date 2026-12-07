package com.shootingsports.android.domain

import com.shootingsports.android.data.dto.EventCardDto
import java.time.LocalDate
import java.time.ZoneId

/**
 * Home-screen event bucketing. Groups the single `/events` fetch into
 * the three sections Home renders: this weekend (Fri→Sun), the next
 * 30 days (ex-weekend), and the "all upcoming" fallback list.
 *
 * Mirrors apps/mobile/src/api/event-buckets.ts.
 */
private val TZ: ZoneId = ZoneId.of("Africa/Johannesburg")

const val CAROUSEL_LIMIT = 6
const val ALL_UPCOMING_LIMIT = 6

data class EventBuckets(
    val weekend: List<EventCardDto>,
    val next30: List<EventCardDto>,
    val all: List<EventCardDto>
)

fun bucketEvents(
    events: List<EventCardDto>,
    now: LocalDate = LocalDate.now(TZ)
): EventBuckets {
    val weekStart = now
    val (weekendStart, weekendEnd) = thisWeekendRange(now)
    val in30End = now.plusDays(30)

    val weekend = mutableListOf<EventCardDto>()
    val next30 = mutableListOf<EventCardDto>()
    val seenInWeekend = HashSet<Int>()

    for (event in events) {
        if (eventOverlaps(event.startsAt, event.endsAt, weekendStart, weekendEnd)) {
            if (weekend.size < CAROUSEL_LIMIT) {
                weekend += event
            }
            seenInWeekend += event.id
            continue
        }
        if (eventOverlaps(event.startsAt, event.endsAt, weekStart, in30End)) {
            if (event.id !in seenInWeekend && next30.size < CAROUSEL_LIMIT) {
                next30 += event
            }
        }
    }

    return EventBuckets(
        weekend = weekend,
        next30 = next30,
        all = events.take(ALL_UPCOMING_LIMIT)
    )
}
