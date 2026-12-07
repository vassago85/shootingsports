package com.shootingsports.android.ui.calendar

import com.shootingsports.android.ui.common.ScreenPlaceholder

import androidx.compose.runtime.Composable

/**
 * Placeholder for M3 Calendar.
 *
 * Replace with the Calendar surface described in
 *   /cursor/stores/self/docs/android-native-brief.md §1 "M3 — Calendar"
 * — single filter sheet (Sport / Discipline / Province / Date /
 * Beginner), sticky filter row with the Filters button + active-chip
 * preview, month-grouped MatchRow list backed by `GET /api/v1/events`.
 */
@Composable
fun CalendarPlaceholder() {
    ScreenPlaceholder(
        eyebrow = "Full calendar",
        title = "Browse matches",
        body = "Calendar (M3) lands here. See the brief §1 for filters, " +
                "deep-link params, and state codes M3a–M3e."
    )
}
