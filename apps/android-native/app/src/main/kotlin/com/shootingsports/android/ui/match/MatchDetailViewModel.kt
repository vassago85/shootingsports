package com.shootingsports.android.ui.match

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import com.shootingsports.android.data.ServiceLocator
import com.shootingsports.android.data.dto.EventDetailDto
import com.shootingsports.android.data.net.ApiException
import com.shootingsports.android.data.repository.AuthRepository
import com.shootingsports.android.data.repository.EventsRepository
import com.shootingsports.android.data.repository.MeRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

/**
 * Save state is optimistic: flip locally, hit the server, roll back on
 * ApiException. "Saving to" / "Saved" copy comes from the spec.
 */
data class MatchDetailUiState(
    val loading: Boolean = true,
    val detail: EventDetailDto? = null,
    val saved: Boolean = false,
    val signedIn: Boolean = false,
    val busySaving: Boolean = false,
    val error: String? = null
)

class MatchDetailViewModel(
    private val slug: String,
    private val events: EventsRepository,
    private val me: MeRepository,
    private val auth: AuthRepository
) : ViewModel() {

    private val _state = MutableStateFlow(MatchDetailUiState())
    val state: StateFlow<MatchDetailUiState> = _state.asStateFlow()

    init {
        viewModelScope.launch {
            auth.tokenFlow.collect { token ->
                _state.update { it.copy(signedIn = token != null) }
                if (token != null) refreshSavedState()
            }
        }
        viewModelScope.launch { load() }
    }

    fun retry() {
        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            load()
        }
    }

    fun toggleSaved() {
        val current = _state.value
        val detail = current.detail ?: return
        if (!current.signedIn) return
        val next = !current.saved
        _state.update { it.copy(saved = next, busySaving = true) }
        viewModelScope.launch {
            try {
                if (next) me.saveEvent(detail.id) else me.unsaveEvent(detail.id)
                _state.update { it.copy(busySaving = false) }
            } catch (e: ApiException) {
                _state.update { it.copy(saved = !next, busySaving = false, error = e.message) }
            }
        }
    }

    private suspend fun load() {
        try {
            val detail = events.detail(slug)
            _state.update { it.copy(loading = false, detail = detail) }
            if (_state.value.signedIn) refreshSavedState()
        } catch (e: ApiException) {
            _state.update { it.copy(loading = false, error = e.message) }
        }
    }

    private fun refreshSavedState() {
        val detail = _state.value.detail ?: return
        viewModelScope.launch {
            runCatching { me.savedEvents() }
                .onSuccess { saved ->
                    _state.update { it.copy(saved = saved.any { ev -> ev.id == detail.id }) }
                }
        }
    }

    class Factory(private val slug: String) : ViewModelProvider.Factory {
        override fun <T : ViewModel> create(modelClass: Class<T>, extras: CreationExtras): T {
            @Suppress("UNCHECKED_CAST")
            return MatchDetailViewModel(
                slug = slug,
                events = ServiceLocator.events,
                me = ServiceLocator.me,
                auth = ServiceLocator.auth
            ) as T
        }
    }
}
