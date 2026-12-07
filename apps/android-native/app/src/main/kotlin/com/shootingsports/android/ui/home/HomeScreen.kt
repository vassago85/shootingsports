package com.shootingsports.android.ui.home

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyListScope
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.CalendarMonth
import androidx.compose.material.icons.outlined.ExpandMore
import androidx.compose.material.icons.outlined.LocationOn
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.Text
import androidx.compose.material3.rememberModalBottomSheetState
import androidx.compose.runtime.Composable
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
import com.shootingsports.android.ui.components.BrandFilterChip
import com.shootingsports.android.ui.components.EmptyState
import com.shootingsports.android.ui.components.ErrorRow
import com.shootingsports.android.ui.components.Eyebrow
import com.shootingsports.android.ui.components.GhostButton
import com.shootingsports.android.ui.components.HeroBand
import com.shootingsports.android.ui.components.LoadingIndicator
import com.shootingsports.android.ui.components.MatchRow
import com.shootingsports.android.ui.components.SectionTitle
import kotlinx.coroutines.launch

/**
 * M2 — Home, generic branch.
 *
 * `GET /api/v1/events?limit=60` (optionally scoped to the user's home
 * province) bucketed client-side into two carousels:
 *   • This weekend (Fri–Sun window, per App\Support\ThisWeekend)
 *   • Next 30 days (ex-weekend, so a match never shows in both)
 *
 * The personalised branch (M2e) is flag-gated per BUILD_SPEC §3.2 —
 * see FeatureFlags.HOME_PERSONALISED_FEED. When flipped on, add a
 * MeRepository.feed() call here and expose the "For you / What's on"
 * hero + reasons strips.
 */
@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
fun HomeScreen(
    onOpenMatch: (slug: String) -> Unit,
    onOpenCalendar: (province: String?, date: String?) -> Unit,
    @Suppress("UNUSED_PARAMETER") onOpenFind: () -> Unit,
    vm: HomeViewModel = viewModel(factory = HomeViewModel.FACTORY)
) {
    val state by vm.state.collectAsStateWithLifecycle()
    var provinceSheetOpen by remember { mutableStateOf(false) }
    val sheetState = rememberModalBottomSheetState()
    val scope = rememberCoroutineScope()

    Column(modifier = Modifier.fillMaxSize()) {
        HeroBand(
            eyebrow = "National calendar",
            title = "Upcoming matches",
            heroImageRes = R.drawable.hero_home
        )

        ProvinceRow(
            selectedSlug = state.homeProvince,
            onPickerClick = { provinceSheetOpen = true }
        )

        when {
            state.loading -> LoadingIndicator("Loading matches")
            state.error != null && state.events.isEmpty() -> {
                Column(
                    Modifier
                        .padding(16.dp)
                        .fillMaxWidth(),
                    verticalArrangement = Arrangement.spacedBy(10.dp)
                ) {
                    ErrorRow("Couldn't load matches. Pull to refresh, or open the full calendar.")
                    GhostButton(
                        label = "Browse the full calendar",
                        onClick = { onOpenCalendar(state.homeProvince, null) },
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            }
            state.events.isEmpty() -> EmptyState(
                icon = Icons.Outlined.CalendarMonth,
                message = "No upcoming matches yet. Pull to refresh."
            )
            else -> LazyColumn(
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(vertical = 20.dp),
                verticalArrangement = Arrangement.spacedBy(16.dp)
            ) {
                if (state.error != null) {
                    item {
                        ErrorRow(
                            "Couldn't refresh. Showing matches from before.",
                            modifier = Modifier.padding(horizontal = 16.dp)
                        )
                    }
                }

                section(
                    title = "This weekend",
                    events = state.buckets.weekend,
                    onSeeAll = { onOpenCalendar(state.homeProvince, "this-weekend") },
                    onPressEvent = onOpenMatch
                )

                section(
                    title = "Next 30 days",
                    events = state.buckets.next30,
                    onSeeAll = { onOpenCalendar(state.homeProvince, "next-30") },
                    onPressEvent = onOpenMatch
                )

                item {
                    GhostButton(
                        label = "Browse the full calendar",
                        onClick = { onOpenCalendar(state.homeProvince, null) },
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp)
                    )
                }
            }
        }
    }

    if (provinceSheetOpen) {
        ModalBottomSheet(
            onDismissRequest = { provinceSheetOpen = false },
            sheetState = sheetState
        ) {
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(start = 20.dp, end = 20.dp, bottom = 20.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Text(
                    "Where do you shoot?",
                    style = MaterialTheme.typography.titleMedium
                )
                FlowRow(
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    BrandFilterChip(
                        label = "Anywhere in SA",
                        selected = state.homeProvince == null,
                        onClick = {
                            vm.setHomeProvince(null)
                            scope.launch { sheetState.hide() }.invokeOnCompletion {
                                provinceSheetOpen = false
                            }
                        }
                    )
                    Provinces.ALL.forEach { p ->
                        BrandFilterChip(
                            label = p.name,
                            selected = state.homeProvince == p.slug,
                            onClick = {
                                vm.setHomeProvince(
                                    if (state.homeProvince == p.slug) null else p.slug
                                )
                                scope.launch { sheetState.hide() }.invokeOnCompletion {
                                    provinceSheetOpen = false
                                }
                            },
                            accessibilityLabel = p.name
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun ProvinceRow(selectedSlug: String?, onPickerClick: () -> Unit) {
    val label = selectedSlug?.let { Provinces.nameFromSlug(it) } ?: "Anywhere in SA"
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 16.dp, vertical = 12.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        Eyebrow("Shooting in")
        Row(
            modifier = Modifier
                .background(
                    color = MaterialTheme.colorScheme.surface,
                    shape = RoundedCornerShape(999.dp)
                )
                .border(
                    width = 1.dp,
                    color = MaterialTheme.colorScheme.outline,
                    shape = RoundedCornerShape(999.dp)
                )
                .clickable(onClick = onPickerClick)
                .padding(horizontal = 10.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            Icon(
                Icons.Outlined.LocationOn,
                null,
                tint = MaterialTheme.colorScheme.secondary,
                modifier = Modifier.size(14.dp)
            )
            Text(
                label,
                style = MaterialTheme.typography.titleSmall,
                color = MaterialTheme.colorScheme.onSurface
            )
            Icon(
                Icons.Outlined.ExpandMore,
                null,
                tint = MaterialTheme.colorScheme.secondary,
                modifier = Modifier.size(14.dp)
            )
        }
    }
}

private fun LazyListScope.section(
    title: String,
    events: List<EventCardDto>,
    onSeeAll: () -> Unit,
    onPressEvent: (slug: String) -> Unit
) {
    if (events.isEmpty()) return
    item {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp),
            verticalAlignment = Alignment.Bottom
        ) {
            SectionTitle(text = title, modifier = Modifier.weight(1f))
            GhostButton(label = "See all →", onClick = onSeeAll, compact = true)
        }
        Spacer(Modifier.height(8.dp))
    }
    items(events, key = { it.id }) { event ->
        MatchRow(event = event, onClick = { onPressEvent(event.slug) })
    }
}
