package com.shootingsports.android.ui.me

import com.shootingsports.android.ui.common.ScreenPlaceholder

import androidx.compose.runtime.Composable

/**
 * Placeholder for M5 Me.
 *
 * Replace with the Me surface described in
 *   /cursor/stores/self/docs/android-native-brief.md §1 "M5 — Me"
 * — HeroBand, Manage hub (when `has_desk_access`), Saved matches,
 * Pro upsell (Free only), Log out. Backed by `GET /api/v1/me`,
 * `GET /api/v1/me/capabilities`, `GET /api/v1/me/saved-events`.
 */
@Composable
fun MePlaceholder() {
    ScreenPlaceholder(
        eyebrow = "My home",
        title = "Me",
        body = "Me (M5) lands here. See the brief §1 for the section order, " +
                "ProPaywall flow, and state codes M5a–M5h."
    )
}
