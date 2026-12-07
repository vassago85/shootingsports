package com.shootingsports.android.ui.me

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import com.shootingsports.android.data.ServiceLocator
import com.shootingsports.android.data.dto.CapabilityCardDto
import com.shootingsports.android.data.dto.EventCardDto
import com.shootingsports.android.data.dto.MeProfileDto
import com.shootingsports.android.data.net.ApiException
import com.shootingsports.android.data.repository.AuthRepository
import com.shootingsports.android.data.repository.MeRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

/**
 * Three top-level states for the Me tab:
 *   SignedOut — EmptyState + Sign in button (M5a)
 *   Loading   — full-screen spinner (M5g)
 *   SignedIn  — HeroBand + Manage + Saved + ProPaywall + Logout
 */
data class MeUiState(
    val signedIn: Boolean? = null,
    val loading: Boolean = false,
    val refreshing: Boolean = false,
    val profile: MeProfileDto? = null,
    val capabilities: List<CapabilityCardDto> = emptyList(),
    val saved: List<EventCardDto> = emptyList(),
    val error: String? = null
)

class MeViewModel(
    private val me: MeRepository,
    private val auth: AuthRepository
) : ViewModel() {

    private val _state = MutableStateFlow(MeUiState())
    val state: StateFlow<MeUiState> = _state.asStateFlow()

    init {
        viewModelScope.launch {
            auth.tokenFlow.collect { token ->
                val signedIn = token != null
                _state.update { it.copy(signedIn = signedIn) }
                if (signedIn) refresh() else clearProfile()
            }
        }
    }

    fun refresh() {
        viewModelScope.launch {
            _state.update { it.copy(loading = _state.value.profile == null, refreshing = _state.value.profile != null, error = null) }
            try {
                val profile = me.profile()
                val capabilities = if (profile.hasDeskAccess) me.capabilities() else emptyList()
                val saved = me.savedEvents()
                _state.update {
                    it.copy(
                        loading = false,
                        refreshing = false,
                        profile = profile,
                        capabilities = capabilities,
                        saved = saved,
                        error = null
                    )
                }
            } catch (e: ApiException) {
                _state.update { it.copy(loading = false, refreshing = false, error = e.message) }
            }
        }
    }

    fun removeSaved(eventId: Int) {
        viewModelScope.launch {
            runCatching { me.unsaveEvent(eventId) }
            refresh()
        }
    }

    fun logout() {
        viewModelScope.launch {
            auth.logout()
            clearProfile()
        }
    }

    private fun clearProfile() {
        _state.update {
            it.copy(
                profile = null,
                capabilities = emptyList(),
                saved = emptyList(),
                error = null
            )
        }
    }

    companion object {
        val FACTORY: ViewModelProvider.Factory = object : ViewModelProvider.Factory {
            override fun <T : ViewModel> create(modelClass: Class<T>, extras: CreationExtras): T {
                @Suppress("UNCHECKED_CAST")
                return MeViewModel(
                    me = ServiceLocator.me,
                    auth = ServiceLocator.auth
                ) as T
            }
        }
    }
}
