package com.shootingsports.android.ui.calendar

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.CreationExtras
import com.shootingsports.android.data.ServiceLocator
import com.shootingsports.android.data.dto.DisciplineDto
import com.shootingsports.android.data.dto.EventCardDto
import com.shootingsports.android.data.dto.EventFilterSuggestionDto
import com.shootingsports.android.data.net.ApiException
import com.shootingsports.android.data.repository.DiscoveryRepository
import com.shootingsports.android.data.repository.EventFilters
import com.shootingsports.android.data.repository.EventsRepository
import java.time.LocalDate
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

/**
 * Discipline family keys for the Calendar Sport chip. "all" lets the
 * sheet show every family; a specific key scopes the Discipline list.
 */
enum class FamilyChoice(val slug: String?, val label: String) {
    ALL(null, "All"),
    RIFLE("rifle", "Rifle"),
    HANDGUN("handgun", "Handgun"),
    SHOTGUN("shotgun", "Shotgun"),
    AIRGUN("airgun", "Airgun"),
    MULTI("multi", "Multi")
}

enum class DateRange(val slug: String, val label: String) {
    ANY("any", "Any date"),
    THIS_WEEKEND("this-weekend", "This weekend"),
    NEXT_30("next-30", "Next 30 days"),
    NEXT_90("next-90", "Next 90 days")
}

/** All filter state the Calendar sheet can tweak. */
data class CalendarFilters(
    val family: FamilyChoice = FamilyChoice.ALL,
    val discipline: DisciplineDto? = null,
    val province: String? = null,
    val venue: String? = null,
    val venueName: String? = null,
    val dateRange: DateRange = DateRange.ANY,
    val novice: Boolean = false
) {
    val activeCount: Int
        get() = (if (family != FamilyChoice.ALL) 1 else 0) +
            (if (discipline != null) 1 else 0) +
            (if (province != null) 1 else 0) +
            (if (dateRange != DateRange.ANY) 1 else 0) +
            (if (novice) 1 else 0)

    val hasAny: Boolean
        get() = activeCount > 0 || venue != null
}

data class CalendarUiState(
    val loading: Boolean = true,
    val refreshing: Boolean = false,
    val events: List<EventCardDto> = emptyList(),
    val disciplines: List<DisciplineDto> = emptyList(),
    val filters: CalendarFilters = CalendarFilters(),
    val suggestion: EventFilterSuggestionDto? = null,
    val error: String? = null
)

/**
 * Drives the Calendar list + filter sheet. Mirrors the filter
 * surface of apps/mobile/app/(tabs)/calendar.tsx:
 * single bottom sheet owns Sport / Discipline / Province / Date /
 * Beginner; a sticky chip strip surfaces active filters outside.
 */
class CalendarViewModel(
    private val events: EventsRepository,
    private val discovery: DiscoveryRepository
) : ViewModel() {

    private val _state = MutableStateFlow(CalendarUiState())
    val state: StateFlow<CalendarUiState> = _state.asStateFlow()

    private val tz = ZoneId.of("Africa/Johannesburg")
    private val ymd = DateTimeFormatter.ISO_LOCAL_DATE

    init {
        viewModelScope.launch {
            runCatching { discovery.disciplines() }
                .onSuccess { list ->
                    _state.update { it.copy(disciplines = list.filter { d -> d.upcomingCount > 0 }) }
                }
            load()
        }
    }

    fun applyDeepLink(province: String?, dateSlug: String?, venue: String?, venueName: String?) {
        val f = _state.value.filters.copy(
            province = province ?: _state.value.filters.province,
            dateRange = DateRange.entries.firstOrNull { it.slug == dateSlug } ?: _state.value.filters.dateRange,
            venue = venue ?: _state.value.filters.venue,
            venueName = venueName ?: _state.value.filters.venueName
        )
        _state.update { it.copy(filters = f) }
        load()
    }

    fun setFamily(choice: FamilyChoice) = updateFilters {
        val discipline = it.discipline?.takeIf {
            choice == FamilyChoice.ALL || choice.slug == it.family
        }
        it.copy(family = choice, discipline = discipline)
    }

    fun setDiscipline(d: DisciplineDto?) = updateFilters { prev ->
        val family = d?.family?.let { slug ->
            FamilyChoice.entries.firstOrNull { it.slug == slug } ?: prev.family
        } ?: prev.family
        prev.copy(discipline = d, family = family)
    }

    fun setProvince(slug: String?) = updateFilters {
        it.copy(province = slug, venue = null, venueName = null)
    }

    fun clearVenue() = updateFilters { it.copy(venue = null, venueName = null) }

    fun setDateRange(range: DateRange) = updateFilters { it.copy(dateRange = range) }

    fun toggleNovice() = updateFilters { it.copy(novice = !it.novice) }

    fun clearAll() = updateFilters { CalendarFilters() }

    fun refresh() {
        _state.update { it.copy(refreshing = true) }
        load()
    }

    private fun updateFilters(block: (CalendarFilters) -> CalendarFilters) {
        _state.update { it.copy(filters = block(it.filters)) }
        load()
    }

    private fun load() {
        viewModelScope.launch {
            val f = _state.value.filters
            val (from, to) = when (f.dateRange) {
                DateRange.NEXT_30 -> LocalDate.now(tz).format(ymd) to LocalDate.now(tz).plusDays(30).format(ymd)
                DateRange.NEXT_90 -> LocalDate.now(tz).format(ymd) to LocalDate.now(tz).plusDays(90).format(ymd)
                else -> null to null
            }
            _state.update { it.copy(loading = it.events.isEmpty(), error = null) }
            try {
                val list = events.list(
                    EventFilters(
                        family = f.family.slug,
                        discipline = f.discipline?.slug,
                        province = f.province,
                        venue = f.venue,
                        from = from,
                        to = to,
                        weekend = f.dateRange == DateRange.THIS_WEEKEND,
                        novice = f.novice
                    )
                )
                _state.update {
                    it.copy(
                        loading = false,
                        refreshing = false,
                        events = list.events,
                        suggestion = list.suggestion,
                        error = null
                    )
                }
            } catch (e: ApiException) {
                _state.update { it.copy(loading = false, refreshing = false, error = e.message) }
            }
        }
    }

    companion object {
        val FACTORY: ViewModelProvider.Factory = object : ViewModelProvider.Factory {
            override fun <T : ViewModel> create(modelClass: Class<T>, extras: CreationExtras): T {
                @Suppress("UNCHECKED_CAST")
                return CalendarViewModel(
                    events = ServiceLocator.events,
                    discovery = ServiceLocator.discovery
                ) as T
            }
        }
    }
}
