package com.shootingsports.android.data.net

/**
 * Transport + application error raised by the API layer.
 *
 * Mirrors apps/mobile/src/api/client.ts's `ApiError` so UI copy stays
 * aligned with iOS: `status = 0` means the socket layer blew up
 * (airplane mode, DNS, connection reset) and the UI should render
 * BUILD_SPEC §3.2 M1d-style copy; any other status is an application
 * error with a server-friendly message.
 */
class ApiException(
    val status: Int,
    message: String,
    val fieldErrors: Map<String, List<String>> = emptyMap(),
    cause: Throwable? = null
) : RuntimeException(message, cause) {
    val isNetwork: Boolean get() = status == 0
}
