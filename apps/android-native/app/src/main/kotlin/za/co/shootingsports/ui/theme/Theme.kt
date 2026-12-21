package za.co.shootingsports.ui.theme

import android.app.Activity
import android.os.Build
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.ExperimentalMaterial3ExpressiveApi
import androidx.compose.material3.MaterialExpressiveTheme
import androidx.compose.material3.MotionScheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.SideEffect
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.luminance
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalView
import androidx.core.view.WindowCompat

/**
 * Material 3 theme for the native Android app.
 *
 * Brief (`/cursor/stores/self/docs/android-native-brief.md` §3) maps
 * brand tokens to M3 colour roles. Both schemes below follow that
 * mapping; dark mode uses the palette documented in `Color.kt`.
 *
 * Dynamic Material You colouring is NOT used — the brand owns the
 * palette.
 */

// Light scheme — Lime is the brand's call-to-action, so it takes the
// `primary` role so Material 3's default filled Button renders lime
// with ink text. Forest sits at `primaryContainer` for surfaces like
// the HeroBand and the selected-chip background.
private val LightColours = lightColorScheme(
    primary = Lime,
    onPrimary = Ink,
    primaryContainer = Forest,
    onPrimaryContainer = OnForest,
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

private val DarkColours = darkColorScheme(
    // Lime steps up to primary on dark — it's the loudest brand colour
    // and reads as the clear call-to-action on an almost-black surface.
    primary = Lime,
    onPrimary = Ink,
    primaryContainer = ForestNight,
    onPrimaryContainer = OnForest,
    secondary = LinkNight,
    onSecondary = Ink,
    secondaryContainer = TintNight,
    onSecondaryContainer = LinkNight,
    tertiary = Lime,
    onTertiary = Ink,
    background = InkNightBg,
    onBackground = InkNightText,
    surface = InkNightSurface,
    onSurface = InkNightText,
    surfaceVariant = InkNightSurfaceAlt,
    onSurfaceVariant = InkNightMuted,
    outline = InkNightRule,
    outlineVariant = InkNightRule,
    error = ErrorRedNight,
    onError = Ink,
    errorContainer = ErrorBgNight,
    onErrorContainer = ErrorRedNight,
    inverseSurface = OnForest,
    inverseOnSurface = Ink,
    scrim = ForestNightDeep
)

@OptIn(ExperimentalMaterial3ExpressiveApi::class)
@Composable
fun ShootingSportsTheme(
    useDarkTheme: Boolean = isSystemInDarkTheme(),
    content: @Composable () -> Unit
) {
    val colours = if (useDarkTheme) DarkColours else LightColours
    SyncSystemBars(
        statusBar = Forest, // HeroBand is always forest in both modes
        navigationBar = if (useDarkTheme) InkNightBg else Page
    )
    // Material 3 Expressive theme: enables the Expressive motion scheme
    // (springy, ever-so-slightly over-shooting transitions) and
    // Expressive component shapes across the whole app with a single
    // opt-in — the 2026 M3 refresh the Material team ships as the
    // modern Android default.
    MaterialExpressiveTheme(
        colorScheme = colours,
        typography = ShootingSportsTypography,
        shapes = ShootingSportsShapes,
        motionScheme = MotionScheme.expressive(),
        content = content
    )
}

/**
 * Keep the system status / nav bars in step with the Compose palette.
 * The status bar matches the forest HeroBand; the nav bar matches
 * whichever background colour the screen is painting underneath.
 *
 * Window colour setters are deprecated on Android 15+ in favour of
 * edge-to-edge insets, but they're still the simplest working path on
 * every version this app supports and don't interfere with
 * `enableEdgeToEdge()` (which sets the appearance flags only).
 */
@Composable
private fun SyncSystemBars(statusBar: Color, navigationBar: Color) {
    val view = LocalView.current
    if (view.isInEditMode) return
    val context = LocalContext.current
    val activity = context.findActivity() ?: return
    SideEffect {
        @Suppress("DEPRECATION")
        activity.window.statusBarColor = statusBar.toArgb()
        @Suppress("DEPRECATION")
        activity.window.navigationBarColor = navigationBar.toArgb()
        val controller = WindowCompat.getInsetsController(activity.window, view)
        controller.isAppearanceLightStatusBars = statusBar.luminance() > 0.5f
        controller.isAppearanceLightNavigationBars = navigationBar.luminance() > 0.5f
        @Suppress("UNUSED_VARIABLE") val unused = Build.VERSION.SDK_INT
    }
}

private fun Color.toArgb(): Int = android.graphics.Color.argb(
    (alpha * 255).toInt(),
    (red * 255).toInt(),
    (green * 255).toInt(),
    (blue * 255).toInt()
)

private tailrec fun android.content.Context.findActivity(): Activity? = when (this) {
    is Activity -> this
    is android.content.ContextWrapper -> baseContext.findActivity()
    else -> null
}
