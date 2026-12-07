package za.co.shootingsports.ui.club

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import za.co.shootingsports.data.ServiceLocator
import za.co.shootingsports.data.dto.OrganisationDetailDto
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.data.repository.DiscoveryRepository

/**
 * Backs the Club detail screen (`organisations/{slug}`). The Follow
 * action is a Phase-2 feature (requires `/me/follows` with Sanctum)
 * and is wired in a later slice; today the screen is read-only so a
 * signed-out visitor can browse it without a sign-in nudge.
 */
class ClubDetailViewModel(
    private val discovery: DiscoveryRepository,
    private val slug: String
) : ViewModel() {

    data class State(
        val loading: Boolean = true,
        val detail: OrganisationDetailDto? = null,
        val error: String? = null
    )

    private val _state = MutableStateFlow(State())
    val state: StateFlow<State> = _state.asStateFlow()

    init {
        refresh()
    }

    fun refresh() {
        viewModelScope.launch {
            _state.value = _state.value.copy(loading = _state.value.detail == null, error = null)
            try {
                val club = discovery.organisation(slug)
                _state.value = State(loading = false, detail = club, error = null)
            } catch (e: ApiException) {
                _state.value = _state.value.copy(
                    loading = false,
                    error = e.message ?: "Couldn't load this club."
                )
            }
        }
    }

    class Factory(private val slug: String) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>, extras: CreationExtras): T {
            return ClubDetailViewModel(ServiceLocator.discovery, slug) as T
        }
    }
}
