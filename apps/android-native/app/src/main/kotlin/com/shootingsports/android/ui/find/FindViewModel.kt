package com.shootingsports.android.ui.find

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import com.shootingsports.android.data.ServiceLocator
import com.shootingsports.android.data.dto.MapPayloadDto
import com.shootingsports.android.data.dto.OrganisationDto
import com.shootingsports.android.data.dto.ProviderDto
import com.shootingsports.android.data.dto.VenueDto
import com.shootingsports.android.data.net.ApiException
import com.shootingsports.android.data.repository.DiscoveryRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

enum class FindMode(val label: String) {
    EVENTS("Events"),
    CLUBS("Clubs"),
    RANGES("Ranges"),
    SHOPS("Shops")
}

data class FindUiState(
    val mode: FindMode = FindMode.EVENTS,
    val province: String? = null,
    val events: MapPayloadDto? = null,
    val clubs: List<OrganisationDto> = emptyList(),
    val ranges: List<VenueDto> = emptyList(),
    val shops: List<ProviderDto> = emptyList(),
    val loading: Boolean = false,
    val error: String? = null
)

class FindViewModel(private val discovery: DiscoveryRepository) : ViewModel() {

    private val _state = MutableStateFlow(FindUiState())
    val state: StateFlow<FindUiState> = _state.asStateFlow()

    init { loadMode(FindMode.EVENTS) }

    fun selectMode(mode: FindMode) {
        if (_state.value.mode == mode) return
        _state.update { it.copy(mode = mode, error = null) }
        loadMode(mode)
    }

    fun setProvince(slug: String?) {
        _state.update { it.copy(province = slug) }
        loadMode(_state.value.mode)
    }

    fun refresh() = loadMode(_state.value.mode)

    private fun loadMode(mode: FindMode) {
        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            try {
                when (mode) {
                    FindMode.EVENTS -> {
                        val map = discovery.map()
                        _state.update { it.copy(events = map, loading = false) }
                    }
                    FindMode.CLUBS -> {
                        val list = discovery.organisations(province = _state.value.province)
                        _state.update { it.copy(clubs = list, loading = false) }
                    }
                    FindMode.RANGES -> {
                        val list = discovery.venues(province = _state.value.province)
                        _state.update { it.copy(ranges = list, loading = false) }
                    }
                    FindMode.SHOPS -> {
                        val list = discovery.providers(province = _state.value.province)
                        _state.update { it.copy(shops = list, loading = false) }
                    }
                }
            } catch (e: ApiException) {
                _state.update { it.copy(loading = false, error = e.message) }
            }
        }
    }

    companion object {
        val FACTORY: ViewModelProvider.Factory = object : ViewModelProvider.Factory {
            override fun <T : ViewModel> create(modelClass: Class<T>, extras: CreationExtras): T {
                @Suppress("UNCHECKED_CAST")
                return FindViewModel(discovery = ServiceLocator.discovery) as T
            }
        }
    }
}
