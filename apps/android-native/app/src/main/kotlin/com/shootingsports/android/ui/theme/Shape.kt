package com.shootingsports.android.ui.theme

import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Shapes
import androidx.compose.ui.unit.dp

/**
 * Shape scale.
 *
 * Source of truth:
 *   /agent/repos/shootingsports/docs/build-pack/design/tokens.json
 *
 *   radius.card    = 14  → Material medium / large
 *   radius.button  = 10  → Material small for buttons/inputs
 *   radius.input   = 10  → same as button
 *   radius.chip    = 999 → fully pill (handled per-component since M3
 *                           chip shape isn't driven by the global Shapes)
 */
val ShootingSportsShapes = Shapes(
    extraSmall = RoundedCornerShape(6.dp),
    small = RoundedCornerShape(10.dp),      // Buttons, inputs
    medium = RoundedCornerShape(14.dp),     // Cards (MatchCard, CapabilityCard)
    large = RoundedCornerShape(14.dp),      // Hero / section cards
    extraLarge = RoundedCornerShape(18.dp)  // Home hero bottom-corners on the website
)
