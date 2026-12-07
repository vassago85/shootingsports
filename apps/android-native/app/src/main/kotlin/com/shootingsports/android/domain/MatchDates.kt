package com.shootingsports.android.domain

import java.time.DayOfWeek
import java.time.Instant
import java.time.LocalDate
import java.time.LocalTime
import java.time.ZoneId
import java.time.format.TextStyle
import java.util.Locale

/**
 * Date formatting shared by the Match row, the match card and the
 * match detail screen. Single source of truth for how a match's
 * date range is shown anywhere in the app.
 *
 * Mirrors apps/mobile/src/api/dates.ts. South Africa is one time zone
 * (Africa/Johannesburg) so [TZ] is fixed and every ISO timestamp
 * returned by the API is projected into it before formatting.
 */
private val TZ: ZoneId = ZoneId.of("Africa/Johannesburg")
private val LOCALE: Locale = Locale.forLanguageTag("en-ZA")

data class MatchDate(val day: String, val month: String)

/** Parse an API ISO timestamp (or date) into a local date in ZA tz. */
private fun parseLocal(iso: String?): LocalDate? {
    if (iso.isNullOrBlank()) return null
    return runCatching {
        if (iso.length <= 10) LocalDate.parse(iso)
        else Instant.parse(iso).atZone(TZ).toLocalDate()
    }.getOrNull()
}

private fun weekdayShort(date: LocalDate): String =
    date.dayOfWeek.getDisplayName(TextStyle.SHORT, LOCALE).uppercase(LOCALE)

private fun weekdayLong(date: LocalDate): String =
    date.dayOfWeek.getDisplayName(TextStyle.FULL, LOCALE)

private fun monthShort(date: LocalDate): String =
    date.month.getDisplayName(TextStyle.SHORT, LOCALE).uppercase(LOCALE)

private fun monthLong(date: LocalDate): String =
    date.month.getDisplayName(TextStyle.FULL, LOCALE)

/**
 * Compact two-row date block for a MatchRow. `day` is "25" for
 * single-day events or "7–8" for same-month ranges; `month` is the
 * end month. Cross-month ranges fall back to the start day/month.
 */
fun splitMatchDate(startIso: String?, endIso: String?): MatchDate {
    val start = parseLocal(startIso) ?: return MatchDate(day = "—", month = "TBC")
    val end = parseLocal(endIso)
    if (end == null || end == start) {
        return MatchDate(day = start.dayOfMonth.toString(), month = monthShort(start))
    }
    if (start.month == end.month && start.year == end.year) {
        return MatchDate(day = "${start.dayOfMonth}–${end.dayOfMonth}", month = monthShort(end))
    }
    return MatchDate(day = start.dayOfMonth.toString(), month = monthShort(start))
}

/** "SAT 25 OCT" or "SAT 7 – SUN 8 NOV" or "SAT 30 OCT – SUN 2 NOV". */
fun formatMatchDate(startIso: String?, endIso: String?): String {
    val start = parseLocal(startIso) ?: return "TBC"
    val end = parseLocal(endIso)
    if (end == null || end == start) {
        return "${weekdayShort(start)} ${start.dayOfMonth} ${monthShort(start)}"
    }
    if (start.month == end.month && start.year == end.year) {
        return "${weekdayShort(start)} ${start.dayOfMonth} – ${weekdayShort(end)} ${end.dayOfMonth} ${monthShort(end)}"
    }
    return "${weekdayShort(start)} ${start.dayOfMonth} ${monthShort(start)} – " +
        "${weekdayShort(end)} ${end.dayOfMonth} ${monthShort(end)}"
}

/** Verbose line for the detail screen ("Saturday 31 October 2026"). */
fun formatMatchDateFull(startIso: String?, endIso: String?): String {
    val start = parseLocal(startIso) ?: return "TBC"
    val end = parseLocal(endIso)
    if (end == null || end == start) {
        return "${weekdayLong(start)} ${start.dayOfMonth} ${monthLong(start)} ${start.year}"
    }
    if (start.month == end.month && start.year == end.year) {
        return "${weekdayLong(start)} ${start.dayOfMonth} – " +
            "${weekdayLong(end)} ${end.dayOfMonth} ${monthLong(end)} ${end.year}"
    }
    if (start.year == end.year) {
        return "${weekdayLong(start)} ${start.dayOfMonth} ${monthLong(start)} – " +
            "${weekdayLong(end)} ${end.dayOfMonth} ${monthLong(end)} ${start.year}"
    }
    val fullDate = fun(date: LocalDate): String =
        "${weekdayLong(date)} ${date.dayOfMonth} ${monthLong(date)} ${date.year}"
    return "${fullDate(start)} – ${fullDate(end)}"
}

/**
 * "MONTH YEAR" title used to sticky-group Calendar rows. The month
 * is the start of the event so a Fri→Sun match in April lands under
 * APRIL even when the end bleeds into May's bucket.
 */
fun monthHeaderFor(startIso: String?): String {
    val start = parseLocal(startIso) ?: return "DATE TBC"
    return "${monthLong(start).uppercase(LOCALE)} ${start.year}"
}

/**
 * Fri 00:00 → Sun 23:59 for the current week, mirroring
 * App\Support\ThisWeekend::range() on the backend.
 *
 * `now` is injectable so tests don't drift with the real clock.
 */
fun thisWeekendRange(now: LocalDate = LocalDate.now(TZ)): Pair<LocalDate, LocalDate> {
    return when (now.dayOfWeek) {
        DayOfWeek.SUNDAY -> now to now
        DayOfWeek.FRIDAY, DayOfWeek.SATURDAY -> {
            val sunday = now.plusDays((DayOfWeek.SUNDAY.value - now.dayOfWeek.value).toLong())
            now to sunday
        }
        else -> {
            val daysUntilFriday = (DayOfWeek.FRIDAY.value - now.dayOfWeek.value).toLong()
            val friday = now.plusDays(daysUntilFriday)
            val sunday = friday.plusDays(2)
            friday to sunday
        }
    }
}

/** Overlap check for bucket assignment on Home. */
fun eventOverlaps(startsIso: String?, endsIso: String?, windowStart: LocalDate, windowEnd: LocalDate): Boolean {
    val start = parseLocal(startsIso) ?: return false
    val end = parseLocal(endsIso) ?: start
    val boundaryStart = windowStart
    val boundaryEnd = windowEnd
    return !start.isAfter(boundaryEnd) && !end.isBefore(boundaryStart)
}

/** For "next 30 days" bucket. */
fun daysFrom(now: LocalDate = LocalDate.now(TZ), days: Long): Pair<LocalDate, LocalDate> {
    return now to now.plusDays(days)
}

/** Format an ISO timestamp as a short local time, or null when missing. */
@Suppress("unused")
fun formatLocalTime(iso: String?): String? {
    val instant = runCatching { Instant.parse(iso) }.getOrNull() ?: return null
    val local = instant.atZone(TZ).toLocalTime()
    return local.withNano(0).format(java.time.format.DateTimeFormatter.ofPattern("HH:mm"))
        .takeIf { local != LocalTime.MIDNIGHT }
}
