package com.shootingsports.android.ui.theme

import androidx.compose.material3.Typography
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.Font
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.googlefonts.GoogleFont
import androidx.compose.ui.unit.sp

import com.shootingsports.android.R

/**
 * Typography.
 *
 * Source of truth:
 *   /agent/repos/shootingsports/docs/build-pack/design/tokens.json
 *
 * Families (BUILD_SPEC §2.2):
 *   - Saira Condensed (600, 700) — H1, H2, buttons; always uppercase.
 *   - IBM Plex Sans   (400, 500, 600) — body + titles.
 *   - IBM Plex Mono   (400, 500, 600) — eyebrows, dates, counts, meta.
 *
 * Fonts are fetched at runtime through the Google Fonts Compose
 * provider (requires Google Play Services on-device). Offline builds
 * fall back to sans-serif until the fonts download — safe for testing.
 *
 * NOTE: Compose `TextStyle` has no text-transform property. Every
 * Saira surface and every Mono eyebrow is uppercase in the design;
 * apply `.uppercase(Locale.ROOT)` at the call site rather than
 * relying on a style attribute.
 */

private val GoogleFontProvider = GoogleFont.Provider(
    providerAuthority = "com.google.android.gms.fonts",
    providerPackage = "com.google.android.gms",
    certificates = R.array.com_google_android_gms_fonts_certs
)

private val SairaCondensedGF = GoogleFont("Saira Condensed")
private val IBMPlexSansGF = GoogleFont("IBM Plex Sans")
private val IBMPlexMonoGF = GoogleFont("IBM Plex Mono")

val SairaCondensed = FontFamily(
    Font(googleFont = SairaCondensedGF, fontProvider = GoogleFontProvider, weight = FontWeight.SemiBold),
    Font(googleFont = SairaCondensedGF, fontProvider = GoogleFontProvider, weight = FontWeight.Bold)
)

val IBMPlexSans = FontFamily(
    Font(googleFont = IBMPlexSansGF, fontProvider = GoogleFontProvider, weight = FontWeight.Normal),
    Font(googleFont = IBMPlexSansGF, fontProvider = GoogleFontProvider, weight = FontWeight.Medium),
    Font(googleFont = IBMPlexSansGF, fontProvider = GoogleFontProvider, weight = FontWeight.SemiBold)
)

val IBMPlexMono = FontFamily(
    Font(googleFont = IBMPlexMonoGF, fontProvider = GoogleFontProvider, weight = FontWeight.Normal),
    Font(googleFont = IBMPlexMonoGF, fontProvider = GoogleFontProvider, weight = FontWeight.Medium),
    Font(googleFont = IBMPlexMonoGF, fontProvider = GoogleFontProvider, weight = FontWeight.SemiBold)
)

// Map tokens.json type scale → Material 3 `Typography`. The display
// styles hold Saira; headlines/titles/body hold IBM Plex Sans; labels
// hold IBM Plex Mono. Pick a role that matches the tokens.json `type.*`
// entry rather than the Material default pairing.
val ShootingSportsTypography = Typography(
    // tokens.json: h1Web — Saira 56 / 1.0 / 700 (callsite .uppercase())
    displayLarge = TextStyle(
        fontFamily = SairaCondensed, fontWeight = FontWeight.Bold,
        fontSize = 56.sp, lineHeight = 56.sp, letterSpacing = 0.sp
    ),
    // tokens.json: h1 (mobile) — Saira 36 / 1.0 / 700 (callsite .uppercase())
    displayMedium = TextStyle(
        fontFamily = SairaCondensed, fontWeight = FontWeight.Bold,
        fontSize = 36.sp, lineHeight = 36.sp, letterSpacing = 0.sp
    ),
    // tokens.json: h2 — Saira 20 / 24 / 700 + letter 0.04 (callsite .uppercase())
    headlineMedium = TextStyle(
        fontFamily = SairaCondensed, fontWeight = FontWeight.Bold,
        fontSize = 20.sp, lineHeight = 24.sp, letterSpacing = 0.8.sp
    ),
    // tokens.json: button — Saira 16 / –  / 700 + letter 0.08 (callsite .uppercase())
    labelLarge = TextStyle(
        fontFamily = SairaCondensed, fontWeight = FontWeight.Bold,
        fontSize = 16.sp, letterSpacing = 1.28.sp
    ),
    // tokens.json: title — IBM Plex Sans 16 / 1.3 / 600 (card titles)
    titleMedium = TextStyle(
        fontFamily = IBMPlexSans, fontWeight = FontWeight.SemiBold,
        fontSize = 16.sp, lineHeight = 21.sp
    ),
    titleSmall = TextStyle(
        fontFamily = IBMPlexSans, fontWeight = FontWeight.SemiBold,
        fontSize = 14.sp, lineHeight = 18.sp
    ),
    // tokens.json: body — IBM Plex Sans 15 / 1.5 / 400
    bodyLarge = TextStyle(
        fontFamily = IBMPlexSans, fontWeight = FontWeight.Normal,
        fontSize = 15.sp, lineHeight = 22.sp
    ),
    bodyMedium = TextStyle(
        fontFamily = IBMPlexSans, fontWeight = FontWeight.Normal,
        fontSize = 14.sp, lineHeight = 20.sp
    ),
    // tokens.json: eyebrow — IBM Plex Mono 12 / –  / 600 + letter 0.14
    // (callsite .uppercase())
    labelMedium = TextStyle(
        fontFamily = IBMPlexMono, fontWeight = FontWeight.SemiBold,
        fontSize = 12.sp, lineHeight = 16.sp, letterSpacing = 1.68.sp
    ),
    // tokens.json: meta — IBM Plex Mono 13 / 18 / 400 (dates, counts)
    labelSmall = TextStyle(
        fontFamily = IBMPlexMono, fontWeight = FontWeight.Normal,
        fontSize = 13.sp, lineHeight = 18.sp
    )
)
