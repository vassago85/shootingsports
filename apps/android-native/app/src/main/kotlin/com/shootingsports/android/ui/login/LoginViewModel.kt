package com.shootingsports.android.ui.login

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import com.shootingsports.android.data.ServiceLocator
import com.shootingsports.android.data.net.ApiException
import com.shootingsports.android.data.repository.AuthRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

/**
 * Kind of validation failure to tell the user about. Mirrors the
 * iOS classify() in apps/mobile/app/login.tsx.
 *
 * - [NETWORK]  — transport layer couldn't reach the server (M1d).
 * - [INVALID]  — anything else (401, 422, 500) is invalid-credential-ish
 *                from the user's perspective (M1c).
 */
enum class LoginErrorKind { NETWORK, INVALID }

data class LoginUiState(
    val email: String = "",
    val password: String = "",
    val showPassword: Boolean = false,
    val submitting: Boolean = false,
    val errorKind: LoginErrorKind? = null,
    val errorMessage: String? = null
) {
    val canSubmit: Boolean
        get() = email.trim().isNotEmpty() && password.isNotEmpty() && !submitting
}

class LoginViewModel(private val auth: AuthRepository) : ViewModel() {

    private val _state = MutableStateFlow(LoginUiState())
    val state: StateFlow<LoginUiState> = _state.asStateFlow()

    fun setEmail(value: String) = _state.update { it.copy(email = value) }
    fun setPassword(value: String) = _state.update { it.copy(password = value) }
    fun toggleShowPassword() = _state.update { it.copy(showPassword = !it.showPassword) }

    /**
     * Try to sign in. Call [onSuccess] when the token is written so the
     * caller can pop the login route off the back stack; UI state is
     * managed here regardless of outcome.
     */
    fun submit(onSuccess: () -> Unit) {
        val current = _state.value
        if (!current.canSubmit) return
        _state.update { it.copy(submitting = true, errorKind = null, errorMessage = null) }

        viewModelScope.launch {
            try {
                auth.login(email = current.email.trim(), password = current.password)
                _state.update { it.copy(submitting = false) }
                onSuccess()
            } catch (e: ApiException) {
                _state.update {
                    it.copy(
                        submitting = false,
                        errorKind = if (e.isNetwork) LoginErrorKind.NETWORK else LoginErrorKind.INVALID,
                        errorMessage = e.message,
                        // M1c: clear the password field so the shooter
                        // retypes it rather than hitting Sign in again
                        // with the same obviously-wrong value.
                        password = if (e.isNetwork) it.password else ""
                    )
                }
            }
        }
    }

    fun clearError() {
        _state.update { it.copy(errorKind = null, errorMessage = null) }
    }

    companion object {
        val FACTORY: ViewModelProvider.Factory = object : ViewModelProvider.Factory {
            override fun <T : ViewModel> create(modelClass: Class<T>, extras: CreationExtras): T {
                @Suppress("UNCHECKED_CAST")
                return LoginViewModel(ServiceLocator.auth) as T
            }
        }
    }
}
