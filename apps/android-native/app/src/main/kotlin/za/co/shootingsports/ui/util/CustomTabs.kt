package za.co.shootingsports.ui.util

import android.content.ActivityNotFoundException
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.provider.CalendarContract
import android.util.Log
import androidx.browser.customtabs.CustomTabColorSchemeParams
import androidx.browser.customtabs.CustomTabsIntent
import java.time.Instant
import java.time.OffsetDateTime
import java.util.concurrent.TimeUnit
import za.co.shootingsports.ui.theme.Forest
import za.co.shootingsports.ui.theme.OnForest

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

/**
 * Open the dialer pre-filled with [phone]. ACTION_DIAL does not
 * require the CALL_PHONE permission — the user still taps Call in the
 * phone app to place the call. Preferred over ACTION_CALL for the
 * same reason (BUILD_SPEC privacy posture: we never place a call
 * without the user's explicit tap).
 */
fun openPhoneDial(context: Context, phone: String) {
    val cleaned = phone.filter { it.isDigit() || it == '+' }
    if (cleaned.isBlank()) {
        Log.w(TAG, "Refusing to dial empty phone")
        return
    }
    val intent = Intent(Intent.ACTION_DIAL, Uri.parse("tel:$cleaned")).apply {
        flags = Intent.FLAG_ACTIVITY_NEW_TASK
    }
    runCatching { context.startActivity(intent) }
        .onFailure { Log.w(TAG, "No dialer handler installed", it) }
}

/**
 * Open the user's mail client composing to [email] with an optional
 * [subject]. The ACTION_SENDTO + mailto: pattern restricts the chooser
 * to apps that actually handle email, instead of every share target.
 */
fun openEmail(context: Context, email: String, subject: String? = null) {
    if (email.isBlank()) {
        Log.w(TAG, "Refusing to open email with empty address")
        return
    }
    val uri = Uri.parse(
        "mailto:$email" + (subject?.let { "?subject=${Uri.encode(it)}" }.orEmpty())
    )
    val intent = Intent(Intent.ACTION_SENDTO, uri).apply {
        flags = Intent.FLAG_ACTIVITY_NEW_TASK
    }
    runCatching { context.startActivity(intent) }
        .onFailure {
            Log.w(TAG, "No mail client installed, opening mailto in browser", it)
            openUrl(context, "mailto:$email")
        }
}

/**
 * Open a WhatsApp chat or group invite.
 *
 * Accepts any shape admins can paste into the `whatsapp_url` field:
 *   • `https://wa.me/<digits>`                 — direct chat
 *   • `https://chat.whatsapp.com/<invite>`     — group invite
 *   • `https://api.whatsapp.com/send?phone=…`  — chat with prefilled text
 *   • `whatsapp://…`                           — scheme URL
 *   • a raw phone number (`+27 82 123 4567`)   — normalised to wa.me/digits
 *
 * Only when the input has no URL scheme do we treat it as a phone
 * number and strip non-digits — otherwise a group-invite code like
 * `ABC123xyz` would be reduced to "123" and open the wrong chat.
 */
fun openWhatsApp(context: Context, waUrlOrPhone: String) {
    val trimmed = waUrlOrPhone.trim()
    if (trimmed.isBlank()) {
        Log.w(TAG, "Refusing to open WhatsApp with empty value")
        return
    }

    val url = when {
        trimmed.startsWith("http://", ignoreCase = true) ||
            trimmed.startsWith("https://", ignoreCase = true) ||
            trimmed.startsWith("whatsapp:", ignoreCase = true) -> trimmed
        else -> {
            val digits = trimmed.filter { it.isDigit() }
            if (digits.isBlank()) {
                Log.w(TAG, "Refusing to open WhatsApp with non-numeric non-URL value")
                return
            }
            "https://wa.me/$digits"
        }
    }
    openUrl(context, url)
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

/**
 * Open the user's default calendar app on a pre-filled "new event"
 * form. Uses ACTION_INSERT against CalendarContract so we never need
 * the WRITE_CALENDAR permission — the shooter still taps Save in their
 * own calendar app, which is the behaviour the spec calls for.
 *
 * [startsAtIso] / [endsAtIso] accept the ISO-8601 strings the backend
 * ships on EventDetailDto. Unparseable values skip the time range and
 * the calendar app opens with just the title and location, which the
 * shooter can fix in two taps.
 */
fun saveToPhoneCalendar(
    context: Context,
    title: String,
    description: String?,
    location: String?,
    startsAtIso: String?,
    endsAtIso: String?
) {
    val intent = Intent(Intent.ACTION_INSERT).apply {
        data = CalendarContract.Events.CONTENT_URI
        putExtra(CalendarContract.Events.TITLE, title)
        if (!description.isNullOrBlank()) {
            putExtra(CalendarContract.Events.DESCRIPTION, description)
        }
        if (!location.isNullOrBlank()) {
            putExtra(CalendarContract.Events.EVENT_LOCATION, location)
        }
        val start = parseInstantMillis(startsAtIso)
        val end = parseInstantMillis(endsAtIso) ?: start?.plus(TimeUnit.HOURS.toMillis(2))
        if (start != null) {
            putExtra(CalendarContract.EXTRA_EVENT_BEGIN_TIME, start)
            if (end != null) {
                putExtra(CalendarContract.EXTRA_EVENT_END_TIME, end)
            }
        }
        flags = Intent.FLAG_ACTIVITY_NEW_TASK
    }
    runCatching { context.startActivity(intent) }
        .onFailure { Log.w(TAG, "No calendar app installed", it) }
}

private fun parseInstantMillis(iso: String?): Long? {
    if (iso.isNullOrBlank()) return null
    return runCatching { OffsetDateTime.parse(iso).toInstant().toEpochMilli() }
        .recoverCatching { Instant.parse(iso).toEpochMilli() }
        .getOrNull()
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
