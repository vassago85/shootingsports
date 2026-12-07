package za.co.shootingsports.ui.find

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import za.co.shootingsports.data.ServiceLocator
import za.co.shootingsports.data.dto.MapPayloadDto
import za.co.shootingsports.data.dto.OrganisationDto
import za.co.shootingsports.data.dto.ProviderDto
import za.co.shootingsports.data.dto.VenueDto
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.data.repository.DiscoveryRepository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.Job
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
    /**
     * Shops-only category filter (e.g. `gunsmith`, `optics`). Passed to
     * `/providers?category=…`. `null` means "all categories".
     */
    val shopCategory: String? = null,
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

    /**
     * The most recent in-flight fetch. Cancelled at the top of every
     * [loadMode] call so rapid filter changes (e.g. tapping province
     * or category chips in quick succession) can't let an older,
     * slower response overwrite a newer one.
     */
    private var loadJob: Job? = null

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

    /**
     * Shops-only filter. Toggling the same category off reverts to
     * "all shops"; any other value swaps the chip and refires the
     * fetch.
     */
    fun setShopCategory(slug: String?) {
        if (_state.value.shopCategory == slug) return
        _state.update { it.copy(shopCategory = slug) }
        if (_state.value.mode == FindMode.SHOPS) {
            loadMode(FindMode.SHOPS)
        }
    }

    fun refresh() = loadMode(_state.value.mode)

    private fun loadMode(mode: FindMode) {
        loadJob?.cancel()
        loadJob = viewModelScope.launch {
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
                        val list = discovery.providers(
                            province = _state.value.province,
                            category = _state.value.shopCategory
                        )
                        _state.update { it.copy(shops = list, loading = false) }
                    }
                }
            } catch (e: CancellationException) {
                // Superseded by a newer loadMode() call — leave the
                // loading flag alone; the newer coroutine owns it.
                throw e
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
