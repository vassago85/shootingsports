package com.shootingsports.android.data.net

import com.shootingsports.android.data.dto.LaravelError
import java.io.IOException
import kotlinx.serialization.SerializationException
import kotlinx.serialization.json.Json
import retrofit2.HttpException

/**
 * Translate any Retrofit / OkHttp throwable into our own [ApiException],
 * preserving the status code and lifting Laravel's `errors.<field>[0]`
 * shape into a friendly message where available.
 *
 * Mirrors the `apiFetch` error shaping in apps/mobile/src/api/client.ts
 * so UI copy stays aligned across platforms.
 */
internal fun Throwable.toApiException(json: Json, path: String? = null): ApiException {
    return when (this) {
        is ApiException -> this
        is IOException -> ApiException(
            status = 0,
            message = "Can't reach the server. Check your connection, then try again.",
            cause = this
        )
        is HttpException -> fromHttpException(json, path)
        is SerializationException -> ApiException(
            status = -1,
            message = "Couldn't read the server response.",
            cause = this
        )
        else -> ApiException(
            status = -1,
            message = message ?: "Something went wrong.",
            cause = this
        )
    }
}

private fun HttpException.fromHttpException(json: Json, path: String?): ApiException {
    val body = runCatching { response()?.errorBody()?.string() }.getOrNull()
    val parsed = body?.takeIf { it.isNotBlank() }
        ?.let { runCatching { json.decodeFromString(LaravelError.serializer(), it) }.getOrNull() }

    val firstFieldError = parsed?.errors?.values
        ?.firstOrNull { it.isNotEmpty() }
        ?.firstOrNull()

    val message = firstFieldError
        ?: parsed?.message?.takeIf { it.isNotBlank() }
        ?: defaultHttpCopy(code(), path)

    return ApiException(
        status = code(),
        message = message,
        fieldErrors = parsed?.errors ?: emptyMap(),
        cause = this
    )
}

private fun defaultHttpCopy(status: Int, path: String?): String = when (status) {
    401 -> "You need to log in again."
    403 -> "You are not allowed to do that."
    404 -> "That page or record is gone."
    429 -> "Too many attempts. Wait a moment and try again."
    in 500..599 -> "The server is having a bad moment. Try again shortly."
    else -> "Something went wrong${if (path != null) " on $path" else ""}. Try again shortly."
}
