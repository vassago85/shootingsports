package za.co.shootingsports.ui.me

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import za.co.shootingsports.data.ServiceLocator
import za.co.shootingsports.data.dto.CapabilityCardDto
import za.co.shootingsports.data.dto.EventCardDto
import za.co.shootingsports.data.dto.MeProfileDto
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.data.repository.AuthRepository
import za.co.shootingsports.data.repository.MeRepository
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
    val managed: List<EventCardDto> = emptyList(),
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
                val managed = if (profile.capabilities.contains("club")) {
                    runCatching { me.managedEvents() }.getOrDefault(emptyList())
                } else {
                    emptyList()
                }
                _state.update {
                    it.copy(
                        loading = false,
                        refreshing = false,
                        profile = profile,
                        capabilities = capabilities,
                        saved = saved,
                        managed = managed,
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

    fun setDirectorEntryAlerts(enabled: Boolean) {
        viewModelScope.launch {
            try {
                val profile = me.updateDirectorEntryAlerts(enabled)
                _state.update { it.copy(profile = profile, error = null) }
            } catch (e: ApiException) {
                _state.update { it.copy(error = e.message) }
            }
        }
    }

    fun updateManagedStatus(eventId: Int, status: String) {
        viewModelScope.launch {
            try {
                val updated = me.updateManagedEventStatus(eventId, status)
                _state.update { current ->
                    current.copy(
                        managed = current.managed.map { event ->
                            if (event.id == eventId) event.copy(status = updated.status) else event
                        },
                        error = null
                    )
                }
            } catch (e: ApiException) {
                _state.update { it.copy(error = e.message) }
            }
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
                managed = emptyList(),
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
