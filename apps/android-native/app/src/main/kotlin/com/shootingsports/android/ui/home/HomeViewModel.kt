package com.shootingsports.android.ui.home

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import com.shootingsports.android.data.ServiceLocator
import com.shootingsports.android.data.dto.EventCardDto
import com.shootingsports.android.data.net.ApiException
import com.shootingsports.android.data.preferences.UserPreferences
import com.shootingsports.android.data.repository.EventFilters
import com.shootingsports.android.data.repository.EventsRepository
import com.shootingsports.android.domain.EventBuckets
import com.shootingsports.android.domain.bucketEvents
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch

data class HomeUiState(
    val loading: Boolean = true,
    val refreshing: Boolean = false,
    val events: List<EventCardDto> = emptyList(),
    val buckets: EventBuckets = EventBuckets(emptyList(), emptyList(), emptyList()),
    val error: String? = null,
    val homeProvince: String? = null
)

/**
 * Drives the generic Home branch. The personalised branch (M2e) is
 * flag-gated — see FeatureFlags.HOME_PERSONALISED_FEED — and not yet
 * wired on Android; when flipped on, add a MeRepository.feed() fetch
 * and expose a sealed HomeUiState (Generic / Personalised).
 */
class HomeViewModel(
    private val events: EventsRepository,
    private val prefs: UserPreferences
) : ViewModel() {

    private val _state = MutableStateFlow(HomeUiState())
    val state: StateFlow<HomeUiState> = _state.asStateFlow()

    val homeProvinceFlow: StateFlow<String?> = prefs.homeProvinceSlug
        .stateIn(viewModelScope, SharingStarted.Eagerly, null)

    init {
        viewModelScope.launch {
            _state.value = _state.value.copy(homeProvince = prefs.homeProvinceSlug.first())
            refresh()
        }
    }

    fun refresh(force: Boolean = false) {
        viewModelScope.launch {
            val province = prefs.homeProvinceSlug.first()
            _state.value = _state.value.copy(
                loading = _state.value.events.isEmpty(),
                refreshing = force,
                error = null,
                homeProvince = province
            )
            try {
                val list = events.list(EventFilters(limit = 60, province = province)).events
                _state.value = _state.value.copy(
                    loading = false,
                    refreshing = false,
                    events = list,
                    buckets = bucketEvents(list),
                    error = null
                )
            } catch (e: ApiException) {
                _state.value = _state.value.copy(
                    loading = false,
                    refreshing = false,
                    error = e.message
                )
            }
        }
    }

    fun setHomeProvince(slug: String?) {
        viewModelScope.launch {
            prefs.setHomeProvince(slug)
            refresh()
        }
    }

    companion object {
        val FACTORY: ViewModelProvider.Factory = object : ViewModelProvider.Factory {
            override fun <T : ViewModel> create(modelClass: Class<T>, extras: CreationExtras): T {
                @Suppress("UNCHECKED_CAST")
                return HomeViewModel(
                    events = ServiceLocator.events,
                    prefs = ServiceLocator.userPreferences
                ) as T
            }
        }
    }
}
