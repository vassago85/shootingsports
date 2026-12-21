package za.co.shootingsports.ui.theme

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
 * Material 3 mapping (see `Theme.kt`). The dark-mode palette is a
 * brand-faithful extension (see "Dark mode" in the brief) rather
 * than a mechanical invert.
 */

// ---- Light surfaces (brand defaults) ----
val Forest = Color(0xFF0E3328)
val Lime = Color(0xFFC5E07A)
val Ink = Color(0xFF10251F)
val Page = Color(0xFFF7F8F5)
val Card = Color(0xFFFFFFFF)

// ---- Lines and muted surfaces ----
val Rule = Color(0xFFDCE3DE)
val ChipBorder = Color(0xFFD6DAD8)
val Control = Color(0xFFC6CCC9)
val Muted = Color(0xFF52655E)
val Placeholder = Color(0xFF6B7C74)

// ---- Accents ----
val Link = Color(0xFF245D3F)
val Tint = Color(0xFFE7EFE8)

// ---- Error palette (proposed defaults, BUILD_SPEC §8.6) ----
val ErrorRed = Color(0xFFB3261E)
val ErrorBg = Color(0xFFFBEAEA)
val ErrorBorder = Color(0xFFEBC1BE)

// ---- Reverse surfaces on forest ----
val OnForest = Color(0xFFFFFFFF)
val OnForestMuted = Color(0xFFC6CCC9)

// ---- Dark-mode palette ----
// Rationale:
//   - Keep Lime as the single bright brand accent so filled buttons
//     stay recognisable; move it to `primary` because on dark it reads
//     as the loudest signal on the page.
//   - Forest becomes the deepest card surface, matching the forest
//     HeroBand in light mode — same brand colour, now the darkest.
//   - Backgrounds are a shade *under* the darkest brand green so the
//     forest HeroBand still pops.
val ForestNight = Color(0xFF0E3328)
val ForestNightDeep = Color(0xFF0B1F19)
val InkNightBg = Color(0xFF0B1F19)
val InkNightSurface = Color(0xFF13302A)
val InkNightSurfaceAlt = Color(0xFF184038)
val InkNightRule = Color(0xFF26463D)
val InkNightMuted = Color(0xFF9FB4AC)
val InkNightText = Color(0xFFE8EEE9)
val LinkNight = Color(0xFF8ED4A8)
val TintNight = Color(0xFF1C3A32)
val ErrorRedNight = Color(0xFFE78B85)
val ErrorBgNight = Color(0xFF3A1A18)
val ErrorBorderNight = Color(0xFF55282A)

// ---- Sport accents ----
// One accent per discipline family (DisciplineFamily enum on the
// backend). Used on pins, date tiles and chips so a shooter can read
// the sport at a glance (Muuvlink pattern).
val SportHandgun = Color(0xFFD97706)
val SportRifle = Color(0xFF2563EB)
val SportShotgun = Color(0xFFB91C1C)
val SportAirgun = Color(0xFF0D9488)
val SportMulti = Color(0xFF7C3AED)

fun sportColour(family: String?): Color = when (family?.lowercase()) {
    "handgun" -> SportHandgun
    "rifle" -> SportRifle
    "shotgun" -> SportShotgun
    "airgun" -> SportAirgun
    "multi" -> SportMulti
    else -> Forest
}

fun sportTint(family: String?): Color = sportColour(family).copy(alpha = 0.14f)
