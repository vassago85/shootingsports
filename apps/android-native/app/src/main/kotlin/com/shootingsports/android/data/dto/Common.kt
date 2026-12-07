package com.shootingsports.android.data.dto

import kotlinx.serialization.Serializable

/**
 * Laravel API resource envelopes:
 *   • List responses: { "data": [...], "meta": {...} }
 *   • Detail / show responses: { "data": {...} }
 *   • Raw responses (map, bootstrap): top-level object, no wrapper
 *
 * Every ___Resource used by the mobile iOS client returns `data` so
 * we define one envelope and re-use it; endpoints without a wrapper
 * declare the raw shape directly.
 */
@Serializable
data class DataEnvelope<T>(val data: T)

@Serializable
data class DataWithMetaEnvelope<T, M>(val data: T, val meta: M)

/**
 * Validation-error shape Laravel's ValidationException returns on
 * 422. `errors` maps a field name to one or more human-readable
 * validation messages; the client surfaces the first message of the
 * first field (per apps/mobile/src/api/client.ts).
 */
@Serializable
data class LaravelError(
    val message: String? = null,
    val errors: Map<String, List<String>>? = null
)
