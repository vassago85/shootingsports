package za.co.shootingsports.ui.home

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import za.co.shootingsports.data.ServiceLocator
import za.co.shootingsports.data.dto.EventCardDto
import za.co.shootingsports.data.dto.FeedReasonDto
import za.co.shootingsports.data.dto.asEventCard
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.data.preferences.UserPreferences
import za.co.shootingsports.data.repository.AuthRepository
import za.co.shootingsports.data.repository.EventFilters
import za.co.shootingsports.data.repository.EventsRepository
import za.co.shootingsports.data.repository.MeRepository
import za.co.shootingsports.domain.Interest
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.combine
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.launch

data class HomeUiState(
    val loading: Boolean = true,
    val signedIn: Boolean = false,
    val events: List<EventCardDto> = emptyList(),
    val saved: List<EventCardDto> = emptyList(),
    val thisWeekend: List<EventCardDto> = emptyList(),
    val nearYou: List<EventCardDto> = emptyList(),
    val next30Days: List<EventCardDto> = emptyList(),
    /** Per-event personalisation reasons from GET /me/feed, keyed by
     *  event id. Fed into MatchRow so the shooter sees WHY a match is
     *  on their Home ("Handgun — your sport", "25 km away"). */
    val reasonsByEventId: Map<Int, List<FeedReasonDto>> = emptyMap(),
    val hasFollows: Boolean = false,
    val needsProvince: Boolean = false,
    val error: String? = null,
    val homeProvince: String? = null,
    val interest: Interest? = null,
    val shooterName: String? = null
)

class HomeViewModel(
    private val events: EventsRepository,
    private val me: MeRepository,
    private val auth: AuthRepository,
    private val prefs: UserPreferences
) : ViewModel() {

    private val _state = MutableStateFlow(HomeUiState())
    val state: StateFlow<HomeUiState> = _state.asStateFlow()

    init {
        viewModelScope.launch {
            combine(auth.tokenFlow, prefs.homeProvinceSlug, prefs.guestInterestSlug) { token, province, interest ->
                Triple(token != null, province, Interest.fromSlug(interest))
            }.collect { (signedIn, province, interest) ->
                _state.value = _state.value.copy(
                    signedIn = signedIn,
                    homeProvince = province,
                    interest = interest
                )
                refresh()
            }
        }
    }

    fun refresh() {
        viewModelScope.launch {
            val signedIn = auth.tokenFlow.value != null
            val province = prefs.homeProvinceSlug.first()
            val interest = Interest.fromSlug(prefs.guestInterestSlug.first())
            _state.value = _state.value.copy(
                loading = if (signedIn) _state.value.saved.isEmpty() && _state.value.thisWeekend.isEmpty() && _state.value.events.isEmpty() else _state.value.events.isEmpty(),
                error = null,
                signedIn = signedIn,
                homeProvince = province,
                interest = interest
            )
            try {
                if (signedIn) {
                    val feed = me.feed()
                    val saved = feed.data.saved
                    val weekend = feed.data.thisWeekend.map { it.asEventCard() }
                    val near = feed.data.nearYou.map { it.asEventCard() }
                    val next = feed.data.next30Days.map { it.asEventCard() }
                    val reasons = (feed.data.thisWeekend + feed.data.nearYou + feed.data.next30Days)
                        .filter { it.reasons.isNotEmpty() }
                        .associate { it.id to it.reasons }
                    val personalEmpty = saved.isEmpty() && weekend.isEmpty() && near.isEmpty() && next.isEmpty()
                    // When the shooter has no saved matches, follows or
                    // personalised sections yet, Home falls back to the
                    // interest-picker landing. Load the same public
                    // events list the signed-out landing uses so the
                    // "Events happening near you" section has content
                    // that respects the tile they picked.
                    val fallback = if (personalEmpty) {
                        events.list(
                            EventFilters(
                                limit = 60,
                                province = province,
                                family = interest?.queryFamily,
                                discipline = interest?.queryDiscipline
                            )
                        ).events
                    } else {
                        emptyList()
                    }
                    val name = runCatching { me.profile().name }.getOrNull()
                    _state.value = _state.value.copy(
                        loading = false,
                        saved = saved,
                        thisWeekend = weekend,
                        nearYou = near,
                        next30Days = next,
                        events = fallback,
                        reasonsByEventId = reasons,
                        hasFollows = feed.meta.hasFollows,
                        needsProvince = feed.meta.needsProvince,
                        shooterName = name,
                        error = null
                    )
                } else {
                    val list = events.list(
                        EventFilters(
                            limit = 60,
                            province = province,
                            family = interest?.queryFamily,
                            discipline = interest?.queryDiscipline
                        )
                    ).events
                    _state.value = _state.value.copy(
                        loading = false,
                        events = list,
                        saved = emptyList(),
                        thisWeekend = emptyList(),
                        nearYou = emptyList(),
                        next30Days = emptyList(),
                        reasonsByEventId = emptyMap(),
                        shooterName = null,
                        error = null
                    )
                }
            } catch (e: ApiException) {
                _state.value = _state.value.copy(loading = false, error = e.message)
            }
        }
    }

    fun setHomeProvince(slug: String?) {
        viewModelScope.launch {
            prefs.setHomeProvince(slug)
        }
    }

    fun chooseInterest(interest: Interest) {
        viewModelScope.launch {
            val current = prefs.guestInterestSlug.first()
            prefs.setGuestInterest(if (current == interest.slug) null else interest.slug)
        }
    }

    companion object {
        val FACTORY: ViewModelProvider.Factory = object : ViewModelProvider.Factory {
            override fun <T : ViewModel> create(modelClass: Class<T>, extras: CreationExtras): T {
                @Suppress("UNCHECKED_CAST")
                return HomeViewModel(
                    events = ServiceLocator.events,
                    me = ServiceLocator.me,
                    auth = ServiceLocator.auth,
                    prefs = ServiceLocator.userPreferences
                ) as T
            }
        }
    }
}
