package za.co.shootingsports.ui.supplier

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import za.co.shootingsports.data.ServiceLocator
import za.co.shootingsports.data.dto.ProviderDetailDto
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.data.repository.DiscoveryRepository

/**
 * Backs the Supplier detail screen (`providers/{slug}`). Fetches once
 * on construction and exposes a flat [State] the screen collects with
 * [androidx.lifecycle.compose.collectAsStateWithLifecycle].
 */
class SupplierDetailViewModel(
    private val discovery: DiscoveryRepository,
    private val slug: String
) : ViewModel() {

    data class State(
        val loading: Boolean = true,
        val detail: ProviderDetailDto? = null,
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
                val provider = discovery.provider(slug)
                _state.value = State(loading = false, detail = provider, error = null)
            } catch (e: ApiException) {
                _state.value = _state.value.copy(
                    loading = false,
                    error = e.message ?: "Couldn't load this supplier."
                )
            }
        }
    }

    class Factory(private val slug: String) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>, extras: CreationExtras): T {
            return SupplierDetailViewModel(ServiceLocator.discovery, slug) as T
        }
    }
}
