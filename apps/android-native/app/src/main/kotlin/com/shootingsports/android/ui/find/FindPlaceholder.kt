package com.shootingsports.android.ui.find

import com.shootingsports.android.ui.common.ScreenPlaceholder

import androidx.compose.runtime.Composable

/**
 * Placeholder for M4 Find.
 *
 * Replace with the Find surface described in
 *   /cursor/stores/self/docs/android-native-brief.md §1 "M4 — Find"
 * — mode chips (Events / Clubs / Ranges / Shops), Google Maps for
 * Events mode (pins from `GET /api/v1/map`), and province-filtered
 * lists for Clubs / Ranges / Shops.
 */
@Composable
fun FindPlaceholder() {
    ScreenPlaceholder(
        eyebrow = "Discover",
        title = "Find",
        body = "Find (M4) lands here. See the brief §1 for the four modes, " +
                "Google Maps wiring, and state codes M4a–M4d."
    )
}
