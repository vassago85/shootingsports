package com.shootingsports.android.ui.home

import com.shootingsports.android.ui.common.ScreenPlaceholder

import androidx.compose.runtime.Composable

/**
 * Placeholder for M2 Home.
 *
 * Replace with the Home surface described in
 *   /cursor/stores/self/docs/android-native-brief.md §1 "M2 — Home"
 * — generic national-calendar branch backed by `GET /api/v1/events?limit=60`
 * and the flag-gated personalised branch backed by `GET /api/v1/me/feed`.
 */
@Composable
fun HomePlaceholder() {
    ScreenPlaceholder(
        eyebrow = "National calendar",
        title = "Upcoming matches",
        body = "Home (M2) lands here. See the brief §1 for the two branches " +
                "and the state codes M2a–M2e."
    )
}
