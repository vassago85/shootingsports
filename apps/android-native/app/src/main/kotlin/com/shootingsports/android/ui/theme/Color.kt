package com.shootingsports.android.ui.theme

import androidx.compose.ui.graphics.Color

/**
 * Brand palette mirror.
 *
 * Source of truth:
 *   /agent/repos/shootingsports/docs/build-pack/design/tokens.json
 *
 * See the Android brief at
 *   /cursor/stores/self/docs/android-native-brief.md §3
 * for the role each colour plays in the UI and the recommended
 * Material 3 mapping (see `Theme.kt`).
 */

// ---- Brand surfaces ---------------------------------------------------
val Forest = Color(0xFF0E3328)      // Header band, hero, tab bar, upsell, active chip, map pins
val Lime = Color(0xFFC5E07A)        // Primary button fill, active tab, eyebrow + pill on forest
val Ink = Color(0xFF10251F)         // Text on light; text on lime
val Page = Color(0xFFF7F8F5)        // Screen background
val Card = Color(0xFFFFFFFF)        // Cards, lists, chip strip, inputs

// ---- Lines and muted surfaces ----------------------------------------
val Rule = Color(0xFFDCE3DE)        // Card borders, dividers
val ChipBorder = Color(0xFFD6DAD8)  // Resting chip border
val Control = Color(0xFFC6CCC9)     // Input borders, empty-state icons, spinner track, muted on forest
val Muted = Color(0xFF52655E)       // Meta and supporting text on light
val Placeholder = Color(0xFF6B7C74) // Input placeholder text

// ---- Accents ---------------------------------------------------------
val Link = Color(0xFF245D3F)        // Links, ghost buttons, section underline, eyebrow on light
val Tint = Color(0xFFE7EFE8)        // Date blocks, icon tiles, map backdrop

// ---- Errors (proposed — BUILD_SPEC §8.6 asks to confirm) -------------
val ErrorRed = Color(0xFFB3261E)
val ErrorBg = Color(0xFFFBEAEA)
val ErrorBorder = Color(0xFFEBC1BE)

// ---- Reverse surfaces on forest --------------------------------------
val OnForest = Color(0xFFFFFFFF)
val OnForestMuted = Color(0xFFC6CCC9)
