package za.co.shootingsports.ui.range

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import za.co.shootingsports.data.ServiceLocator
import za.co.shootingsports.data.dto.VenueDetailDto
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.data.repository.DiscoveryRepository

/**
 * Backs the Range detail screen (`venues/{slug}`). The backend
 * resource already includes up to ten upcoming matches at this range,
 * so there's no secondary fetch — one request populates both the
 * header/map region and the "Upcoming matches" list.
 */
class RangeDetailViewModel(
    private val discovery: DiscoveryRepository,
    private val slug: String
) : ViewModel() {

    data class State(
        val loading: Boolean = true,
        val detail: VenueDetailDto? = null,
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
                val venue = discovery.venue(slug)
                _state.value = State(loading = false, detail = venue, error = null)
            } catch (e: ApiException) {
                _state.value = _state.value.copy(
                    loading = false,
                    error = e.message ?: "Couldn't load this range."
                )
            }
        }
    }

    class Factory(private val slug: String) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>, extras: CreationExtras): T {
            return RangeDetailViewModel(ServiceLocator.discovery, slug) as T
        }
    }
}
