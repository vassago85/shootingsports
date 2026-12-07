package com.shootingsports.android.ui.calendar

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.FilterList
import androidx.compose.material.icons.outlined.Search
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.Text
import androidx.compose.material3.rememberModalBottomSheetState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import com.shootingsports.android.R
import com.shootingsports.android.data.dto.EventCardDto
import com.shootingsports.android.domain.Provinces
import com.shootingsports.android.domain.monthHeaderFor
import com.shootingsports.android.ui.components.BrandFilterChip
import com.shootingsports.android.ui.components.EmptyState
import com.shootingsports.android.ui.components.ErrorRow
import com.shootingsports.android.ui.components.GhostButton
import com.shootingsports.android.ui.components.HeroBand
import com.shootingsports.android.ui.components.LoadingIndicator
import com.shootingsports.android.ui.components.MatchRow
import com.shootingsports.android.ui.components.MonthHeader
import com.shootingsports.android.ui.components.RemovableChip
import com.shootingsports.android.ui.theme.ChipBorder
import com.shootingsports.android.ui.theme.Forest
import com.shootingsports.android.ui.theme.Ink
import com.shootingsports.android.ui.theme.OnForest
import kotlinx.coroutines.launch

/**
 * M3 — Calendar.
 *
 * Single filter surface: a ModalBottomSheet holds Sport / Discipline
 * / Province / Date / Beginner. A sticky filter row under the HeroBand
 * is the Filters trigger (showing the active count) plus a scrollable
 * strip of currently active filter chips (each dismissible in place).
 *
 * State codes per BUILD_SPEC §3.2 M3a–M3e:
 *   M3a Loading  — filter row stays usable, spinner below
 *   M3b Default  — filters button + MatchRow list grouped by month
 *   M3c Province — province chip surfaces in the preview strip
 *   M3d Empty    — "No matches match your filters." + Clear
 *   M3e Error    — "Couldn't load the calendar. Pull to refresh."
 */
@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
fun CalendarScreen(
    onOpenMatch: (slug: String) -> Unit,
    initialProvince: String? = null,
    initialDate: String? = null,
    initialVenue: String? = null,
    initialVenueName: String? = null,
    vm: CalendarViewModel = viewModel(factory = CalendarViewModel.FACTORY)
) {
    val state by vm.state.collectAsStateWithLifecycle()
    var sheetOpen by remember { mutableStateOf(false) }
    val sheetState = rememberModalBottomSheetState()
    val scope = rememberCoroutineScope()

    LaunchedEffect(initialProvince, initialDate, initialVenue) {
        vm.applyDeepLink(initialProvince, initialDate, initialVenue, initialVenueName)
    }

    Column(modifier = Modifier.fillMaxSize()) {
        HeroBand(
            eyebrow = if (state.filters.venue != null) "At this range" else "Full calendar",
            title = state.filters.venueName ?: "Browse matches",
            heroImageRes = R.drawable.hero_sports
        )

        FilterRow(
            filters = state.filters,
            onOpenSheet = { sheetOpen = true },
            onClearVenue = vm::clearVenue,
            onClearProvince = { vm.setProvince(null) },
            onClearFamily = { vm.setFamily(FamilyChoice.ALL) },
            onClearDiscipline = { vm.setDiscipline(null) },
            onClearDate = { vm.setDateRange(DateRange.ANY) },
            onClearNovice = vm::toggleNovice
        )

        when {
            state.loading && state.events.isEmpty() -> LoadingIndicator("Loading matches")
            state.error != null && state.events.isEmpty() -> ErrorRow(
                "Couldn't load the calendar. Pull to refresh.",
                modifier = Modifier.padding(16.dp)
            )
            state.events.isEmpty() -> EmptyState(
                icon = Icons.Outlined.Search,
                message = if (state.filters.hasAny)
                    "No matches match your filters."
                else "No upcoming matches yet. Pull to refresh.",
                action = {
                    val suggestion = state.suggestion
                    if (suggestion != null) {
                        GhostButton(
                            label = "Remove ${suggestion.filter} to see ${suggestion.wouldShow}",
                            onClick = {
                                when (suggestion.filter) {
                                    "novice" -> vm.toggleNovice()
                                    "weekend", "from", "to" -> vm.setDateRange(DateRange.ANY)
                                    "province" -> vm.setProvince(null)
                                    "discipline" -> vm.setDiscipline(null)
                                    "family" -> vm.setFamily(FamilyChoice.ALL)
                                }
                            }
                        )
                    } else if (state.filters.hasAny) {
                        GhostButton(label = "Clear filters", onClick = vm::clearAll)
                    }
                }
            )
            else -> MatchList(events = state.events, onOpenMatch = onOpenMatch)
        }
    }

    if (sheetOpen) {
        ModalBottomSheet(
            onDismissRequest = { sheetOpen = false },
            sheetState = sheetState
        ) {
            FilterSheetContent(
                state = state,
                onFamily = vm::setFamily,
                onDiscipline = vm::setDiscipline,
                onProvince = vm::setProvince,
                onDate = vm::setDateRange,
                onNovice = vm::toggleNovice,
                onClear = vm::clearAll,
                onDone = {
                    scope.launch { sheetState.hide() }.invokeOnCompletion { sheetOpen = false }
                }
            )
        }
    }
}

@Composable
private fun FilterRow(
    filters: CalendarFilters,
    onOpenSheet: () -> Unit,
    onClearVenue: () -> Unit,
    onClearProvince: () -> Unit,
    onClearFamily: () -> Unit,
    onClearDiscipline: () -> Unit,
    onClearDate: () -> Unit,
    onClearNovice: () -> Unit
) {
    val scroll = rememberScrollState()
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.surface)
            .padding(horizontal = 12.dp, vertical = 8.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        val active = filters.activeCount
        val filled = active > 0
        Row(
            modifier = Modifier
                .heightIn(min = 36.dp)
                .background(
                    color = if (filled) Forest else MaterialTheme.colorScheme.surface,
                    shape = RoundedCornerShape(999.dp)
                )
                .border(
                    width = 1.dp,
                    color = if (filled) Forest else ChipBorder,
                    shape = RoundedCornerShape(999.dp)
                )
                .clickable(onClick = onOpenSheet)
                .padding(horizontal = 12.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            Icon(
                Icons.Outlined.FilterList,
                null,
                tint = if (filled) OnForest else Ink,
                modifier = Modifier.size(16.dp)
            )
            Text(
                if (filled) "Filters · $active" else "Filters",
                style = MaterialTheme.typography.titleSmall,
                color = if (filled) OnForest else Ink
            )
        }

        Row(
            modifier = Modifier.horizontalScroll(scroll),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            if (filters.venue != null) {
                RemovableChip(
                    label = filters.venueName ?: filters.venue,
                    onRemove = onClearVenue
                )
            }
            filters.province?.let { slug ->
                RemovableChip(
                    label = Provinces.bySlug(slug)?.short ?: slug,
                    onRemove = onClearProvince
                )
            }
            if (filters.family != FamilyChoice.ALL) {
                RemovableChip(label = filters.family.label, onRemove = onClearFamily)
            }
            filters.discipline?.let { d ->
                RemovableChip(label = d.name, onRemove = onClearDiscipline)
            }
            if (filters.dateRange != DateRange.ANY) {
                RemovableChip(label = filters.dateRange.label, onRemove = onClearDate)
            }
            if (filters.novice) {
                RemovableChip(label = "Beginner", onRemove = onClearNovice)
            }
        }
    }
    HorizontalDivider(color = MaterialTheme.colorScheme.outline)
}

@Composable
private fun MatchList(events: List<EventCardDto>, onOpenMatch: (String) -> Unit) {
    // Group into month sections, preserving the API's order (which is
    // already sorted by `starts_at`). Sticky-first items are the
    // headers; we emit them as regular items for simplicity and let
    // the LazyColumn handle the scroll.
    val grouped = remember(events) {
        val groups = linkedMapOf<String, MutableList<EventCardDto>>()
        events.forEach { event ->
            val key = monthHeaderFor(event.startsAt)
            groups.getOrPut(key) { mutableListOf() }.add(event)
        }
        groups.toMap()
    }

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(bottom = 24.dp)
    ) {
        grouped.forEach { (month, rows) ->
            item(key = "header-$month") { MonthHeader(label = month) }
            items(rows, key = { it.id }) { event ->
                MatchRow(event = event, onClick = { onOpenMatch(event.slug) })
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun FilterSheetContent(
    state: CalendarUiState,
    onFamily: (FamilyChoice) -> Unit,
    onDiscipline: (com.shootingsports.android.data.dto.DisciplineDto?) -> Unit,
    onProvince: (String?) -> Unit,
    onDate: (DateRange) -> Unit,
    onNovice: () -> Unit,
    onClear: () -> Unit,
    onDone: () -> Unit
) {
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .padding(start = 20.dp, end = 20.dp, bottom = 20.dp),
        verticalArrangement = Arrangement.spacedBy(20.dp)
    ) {
        Row(
            verticalAlignment = Alignment.CenterVertically,
            modifier = Modifier.fillMaxWidth()
        ) {
            Text("Filters", style = MaterialTheme.typography.titleMedium, modifier = Modifier.weight(1f))
            GhostButton(label = "Clear all", onClick = onClear, enabled = state.filters.hasAny, compact = true)
            Spacer(Modifier.width(8.dp))
            GhostButton(label = "Done", onClick = onDone, compact = true)
        }

        SheetGroup(label = "Sport") {
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                FamilyChoice.entries.forEach { choice ->
                    BrandFilterChip(
                        label = choice.label,
                        selected = state.filters.family == choice,
                        onClick = { onFamily(choice) }
                    )
                }
            }
        }

        val scopedDisciplines = remember(state.disciplines, state.filters.family) {
            if (state.filters.family == FamilyChoice.ALL) state.disciplines
            else state.disciplines.filter { it.family == state.filters.family.slug }
        }
        SheetGroup(label = "Discipline") {
            if (scopedDisciplines.isEmpty()) {
                Text(
                    "Loading disciplines…",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            } else {
                FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    BrandFilterChip(
                        label = "Any discipline",
                        selected = state.filters.discipline == null,
                        onClick = { onDiscipline(null) }
                    )
                    scopedDisciplines.forEach { d ->
                        BrandFilterChip(
                            label = d.name,
                            selected = state.filters.discipline?.slug == d.slug,
                            onClick = { onDiscipline(d) }
                        )
                    }
                }
            }
        }

        SheetGroup(label = "Province") {
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                BrandFilterChip(
                    label = "Any province",
                    selected = state.filters.province == null,
                    onClick = { onProvince(null) }
                )
                Provinces.ALL.forEach { p ->
                    BrandFilterChip(
                        label = p.short,
                        selected = state.filters.province == p.slug,
                        onClick = { onProvince(if (state.filters.province == p.slug) null else p.slug) },
                        accessibilityLabel = p.name
                    )
                }
            }
        }

        SheetGroup(label = "Date") {
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                DateRange.entries.forEach { r ->
                    BrandFilterChip(label = r.label, selected = state.filters.dateRange == r, onClick = { onDate(r) })
                }
            }
        }

        SheetGroup(label = "Beginner") {
            BrandFilterChip(
                label = "Beginner-friendly only",
                selected = state.filters.novice,
                onClick = onNovice
            )
        }
    }
}

@Composable
private fun SheetGroup(label: String, content: @Composable () -> Unit) {
    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(
            label.uppercase(),
            style = MaterialTheme.typography.labelMedium,
            color = MaterialTheme.colorScheme.secondary
        )
        content()
    }
}
