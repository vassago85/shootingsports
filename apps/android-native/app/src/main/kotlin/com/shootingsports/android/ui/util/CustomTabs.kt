package com.shootingsports.android.ui.util

import android.content.ActivityNotFoundException
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.util.Log
import androidx.browser.customtabs.CustomTabColorSchemeParams
import androidx.browser.customtabs.CustomTabsIntent
import com.shootingsports.android.ui.theme.Forest
import com.shootingsports.android.ui.theme.OnForest

/**
 * Open an external URL in a Chrome Custom Tab. Falls back to the
 * system browser (ACTION_VIEW) if no Custom Tabs-capable browser is
 * installed — rare, but possible on AOSP builds without Chrome.
 *
 * Colours are branded so the custom tab toolbar reads as "still inside
 * Shooting Sports" even though it's a browser.
 */
fun openUrl(context: Context, url: String) {
    val uri = runCatching { Uri.parse(url) }.getOrNull() ?: run {
        Log.w(TAG, "Refusing to open empty or malformed url: $url")
        return
    }

    val params = CustomTabColorSchemeParams.Builder()
        .setToolbarColor(Forest.toArgbCompat())
        .setNavigationBarColor(Forest.toArgbCompat())
        .setSecondaryToolbarColor(OnForest.toArgbCompat())
        .build()

    val intent = CustomTabsIntent.Builder()
        .setShowTitle(true)
        .setDefaultColorSchemeParams(params)
        .setColorSchemeParams(CustomTabsIntent.COLOR_SCHEME_DARK, params)
        .build()

    try {
        intent.launchUrl(context, uri)
    } catch (e: ActivityNotFoundException) {
        Log.w(TAG, "Custom Tabs unavailable, falling back to ACTION_VIEW", e)
        runCatching {
            val fallback = Intent(Intent.ACTION_VIEW, uri).apply {
                flags = Intent.FLAG_ACTIVITY_NEW_TASK
            }
            context.startActivity(fallback)
        }.onFailure { Log.e(TAG, "ACTION_VIEW fallback also failed", it) }
    }
}

/** Open a directions URL in the system maps handler (Google Maps, Waze, …). */
fun openMaps(context: Context, lat: Double?, lng: Double?, label: String? = null, address: String? = null) {
    val uri: Uri? = when {
        lat != null && lng != null -> {
            val l = label?.let { "($it)" }.orEmpty()
            Uri.parse("geo:$lat,$lng?q=$lat,$lng$l")
        }
        !address.isNullOrBlank() -> Uri.parse("geo:0,0?q=${Uri.encode(address)}")
        else -> null
    }

    if (uri == null) {
        Log.w(TAG, "No coordinates or address for directions")
        return
    }
    runCatching {
        context.startActivity(
            Intent(Intent.ACTION_VIEW, uri).apply {
                flags = Intent.FLAG_ACTIVITY_NEW_TASK
            }
        )
    }.onFailure {
        Log.w(TAG, "No maps handler installed, falling back to Google Maps web URL", it)
        val webUri = Uri.parse("https://www.google.com/maps/search/?api=1&query=${Uri.encode(label ?: address ?: "$lat,$lng")}")
        runCatching { context.startActivity(Intent(Intent.ACTION_VIEW, webUri).apply { flags = Intent.FLAG_ACTIVITY_NEW_TASK }) }
    }
}

/** Share a match (title + URL) through the system chooser. */
fun shareText(context: Context, title: String, text: String) {
    val intent = Intent(Intent.ACTION_SEND).apply {
        type = "text/plain"
        putExtra(Intent.EXTRA_SUBJECT, title)
        putExtra(Intent.EXTRA_TEXT, text)
    }
    val chooser = Intent.createChooser(intent, title).apply {
        flags = Intent.FLAG_ACTIVITY_NEW_TASK
    }
    runCatching { context.startActivity(chooser) }
        .onFailure { Log.w(TAG, "Share chooser failed", it) }
}

/** Compose-friendly Color → ARGB int. */
private fun androidx.compose.ui.graphics.Color.toArgbCompat(): Int =
    android.graphics.Color.argb(
        (alpha * 255).toInt(),
        (red * 255).toInt(),
        (green * 255).toInt(),
        (blue * 255).toInt()
    )

private const val TAG = "CustomTabs"
