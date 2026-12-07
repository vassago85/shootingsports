package com.shootingsports.android.data.dto

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

/**
 * Shapes for POST /api/v1/auth/login and POST /api/v1/auth/logout.
 * Mirrors apps/mobile/src/api/auth.ts.
 *
 * The user object is sometimes bare, sometimes wrapped in `{ data: }`
 * depending on which controller path emitted it; the client accepts
 * both shapes with an optional `data` field.
 */
@Serializable
data class LoginRequest(
    val email: String,
    val password: String,
    @SerialName("device_name") val deviceName: String
)

@Serializable
data class LoginResponse(
    val token: String,
    @SerialName("device_name") val deviceName: String,
    val user: UserEnvelope
)

@Serializable
data class UserEnvelope(
    val data: StoredUserDto? = null,
    val id: Int? = null,
    val name: String? = null,
    val email: String? = null
) {
    fun resolve(): StoredUserDto = data ?: StoredUserDto(
        id = id ?: 0,
        name = name ?: "",
        email = email ?: ""
    )
}

@Serializable
data class StoredUserDto(
    val id: Int,
    val name: String,
    val email: String
)
