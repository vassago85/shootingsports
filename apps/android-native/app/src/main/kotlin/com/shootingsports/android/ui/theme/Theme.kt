package com.shootingsports.android.ui.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable

/**
 * Material 3 theme for the native Android app.
 *
 * Mapping comes from `/cursor/stores/self/docs/android-native-brief.md`
 * §3 "Material 3 theme mapping":
 *
 *   primary               = Forest  — top app bar, tab bar, hero chrome
 *   onPrimary             = white
 *   primaryContainer      = Lime    — filled buttons, active tab tint
 *   onPrimaryContainer    = Ink     — text on lime
 *   secondary             = Link    — ghost buttons, links, section underline
 *   onSecondary           = white
 *   secondaryContainer    = Tint    — date blocks, icon tiles, map backdrop
 *   onSecondaryContainer  = Link
 *   tertiary              = Lime    — accent-only
 *   background            = Page
 *   onBackground          = Ink
 *   surface               = Card
 *   onSurface             = Ink
 *   surfaceVariant        = Tint
 *   onSurfaceVariant      = Muted
 *   outline               = Rule
 *   outlineVariant        = Control
 *   error                 = ErrorRed  (proposed — BUILD_SPEC §8.6)
 *   onError               = white
 *   errorContainer        = ErrorBg
 *   onErrorContainer      = ErrorRed
 *
 * The product is light-only (BUILD_SPEC §2 and the live site); we
 * alias the dark scheme to the same light tokens until a proper dark
 * theme is confirmed. Dynamic Material You colouring is NOT used —
 * the brand owns the palette.
 */

private val LightColours = lightColorScheme(
    primary = Forest,
    onPrimary = OnForest,
    primaryContainer = Lime,
    onPrimaryContainer = Ink,
    secondary = Link,
    onSecondary = OnForest,
    secondaryContainer = Tint,
    onSecondaryContainer = Link,
    tertiary = Lime,
    onTertiary = Ink,
    background = Page,
    onBackground = Ink,
    surface = Card,
    onSurface = Ink,
    surfaceVariant = Tint,
    onSurfaceVariant = Muted,
    outline = Rule,
    outlineVariant = Control,
    error = ErrorRed,
    onError = OnForest,
    errorContainer = ErrorBg,
    onErrorContainer = ErrorRed,
    inverseSurface = Forest,
    inverseOnSurface = OnForest,
    scrim = Ink
)

@Composable
fun ShootingSportsTheme(
    // Kept for the Compose convention / preview tooling. Dark mode is
    // not implemented yet (see brief §6 open question "Dark theme"); we
    // return the light palette regardless so system-dark devices stay
    // on-brand instead of flashing an unthemed grey scheme.
    useDarkTheme: Boolean = isSystemInDarkTheme(),
    content: @Composable () -> Unit
) {
    @Suppress("UNUSED_VARIABLE") val ignored = useDarkTheme
    MaterialTheme(
        colorScheme = LightColours,
        typography = ShootingSportsTypography,
        shapes = ShootingSportsShapes,
        content = content
    )
}
