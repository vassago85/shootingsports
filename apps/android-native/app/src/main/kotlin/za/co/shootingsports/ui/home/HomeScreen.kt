package za.co.shootingsports.ui.home

import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.CalendarMonth
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import za.co.shootingsports.R
import za.co.shootingsports.data.dto.EventCardDto
import za.co.shootingsports.domain.Interest
import za.co.shootingsports.domain.Provinces
import za.co.shootingsports.ui.components.BrandFilterChip
import za.co.shootingsports.ui.components.EmptyState
import za.co.shootingsports.ui.components.ErrorRow
import za.co.shootingsports.ui.components.GhostButton
import za.co.shootingsports.ui.components.HeroBand
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.components.MatchRow
import za.co.shootingsports.ui.components.PrimaryButton
import za.co.shootingsports.ui.components.SectionTitle
import za.co.shootingsports.ui.theme.Forest
import za.co.shootingsports.ui.theme.Lime

@Composable
fun HomeScreen(
    onOpenMatch: (slug: String) -> Unit,
    onOpenCalendar: (province: String?, date: String?) -> Unit,
    onSignIn: () -> Unit,
    @Suppress("UNUSED_PARAMETER") onOpenFind: () -> Unit,
    vm: HomeViewModel = viewModel(factory = HomeViewModel.FACTORY)
) {
    val state by vm.state.collectAsStateWithLifecycle()
    var expandedSections by remember { mutableStateOf(setOf<String>()) }
    val eventCap = 10

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(bottom = 24.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        if (state.signedIn) {
            item {
                HeroBand(
                    eyebrow = "Your matches",
                    title = state.shooterName ?: "Home",
                    subtitle = "Saved matches, clubs and sports you follow, and events near you.",
                    heroImageRes = R.drawable.hero_home,
                    photoAlpha = 0.55f
                )
            }
            if (state.loading && state.saved.isEmpty() && state.events.isEmpty()) {
                item { LoadingIndicator("Loading your matches") }
            } else if (state.error != null && state.saved.isEmpty() && state.events.isEmpty() && state.nearYou.isEmpty()) {
                item {
                    ErrorRow(
                        "Couldn't load your matches. Pull to refresh.",
                        modifier = Modifier.padding(horizontal = 16.dp)
                    )
                }
            } else {
                if (state.needsProvince) {
                    item {
                        ErrorRow(
                            "Set your home province on the website so sport follows can show matches near you.",
                            modifier = Modifier.padding(horizontal = 16.dp)
                        )
                    }
                }
                if (!state.hasFollows && state.saved.isEmpty()) {
                    item {
                        Text(
                            "Follow a club or sport, or save a match, and those events will show here.",
                            style = MaterialTheme.typography.bodyMedium,
                            modifier = Modifier.padding(horizontal = 16.dp)
                        )
                    }
                }
                eventSection("Saved", state.saved, expandedSections, eventCap, onOpenMatch) {
                    expandedSections = expandedSections + "Saved"
                }
                eventSection("This weekend", state.thisWeekend, expandedSections, eventCap, onOpenMatch) {
                    expandedSections = expandedSections + "This weekend"
                }
                eventSection("Events happening near you", state.nearYou, expandedSections, eventCap, onOpenMatch) {
                    expandedSections = expandedSections + "Events happening near you"
                }
                eventSection("Next 30 days", state.next30Days, expandedSections, eventCap, onOpenMatch) {
                    expandedSections = expandedSections + "Next 30 days"
                }
                if (state.saved.isEmpty() && state.thisWeekend.isEmpty() && state.nearYou.isEmpty() && state.next30Days.isEmpty()) {
                    eventSection("Upcoming matches", state.events, expandedSections, eventCap, onOpenMatch) {
                        expandedSections = expandedSections + "Upcoming matches"
                    }
                }
            }
        } else {
            item {
                HeroBand(
                    eyebrow = "The SA register",
                    title = "South Africa's shooting calendar",
                    subtitle = "Matches, clubs and ranges from trap to PRS, in one place.",
                    heroImageRes = R.drawable.hero_home,
                    photoAlpha = 0.72f
                )
            }
            item {
                PrimaryButton(
                    label = "Sign in",
                    onClick = onSignIn,
                    modifier = Modifier.padding(horizontal = 16.dp)
                )
            }
            item {
                SectionTitle(
                    text = "What are you interested in?",
                    modifier = Modifier.padding(horizontal = 16.dp)
                )
            }
            items(Interest.entries, key = { it.slug }) { interest ->
                InterestCard(
                    interest = interest,
                    selected = state.interest == interest,
                    onClick = { vm.chooseInterest(interest) }
                )
            }
            item {
                Row(
                    modifier = Modifier
                        .horizontalScroll(rememberScrollState())
                        .padding(horizontal = 16.dp),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    BrandFilterChip(
                        label = "All provinces",
                        selected = state.homeProvince == null,
                        onClick = { vm.setHomeProvince(null) }
                    )
                    Provinces.ALL.forEach { province ->
                        BrandFilterChip(
                            label = province.name,
                            selected = state.homeProvince == province.slug,
                            onClick = { vm.setHomeProvince(province.slug) }
                        )
                    }
                }
            }
            item {
                SectionTitle(
                    text = "Events happening near you",
                    modifier = Modifier.padding(horizontal = 16.dp)
                )
            }
            when {
                state.loading && state.events.isEmpty() -> item { LoadingIndicator("Loading matches") }
                state.error != null && state.events.isEmpty() -> item {
                    ErrorRow(
                        "Couldn't load matches. Pull to refresh, or open the full calendar.",
                        modifier = Modifier.padding(horizontal = 16.dp)
                    )
                }
                state.events.isEmpty() -> item {
                    EmptyState(
                        icon = Icons.Outlined.CalendarMonth,
                        message = "No upcoming matches yet. Pull to refresh."
                    )
                }
                else -> {
                    val nearbyTitle = "Events happening near you"
                    val visible = if (nearbyTitle in expandedSections) state.events else state.events.take(eventCap)
                    items(visible, key = { it.id }) { event ->
                        MatchRow(
                            event = event,
                            onClick = { onOpenMatch(event.slug) },
                            modifier = Modifier.padding(horizontal = 16.dp)
                        )
                    }
                    if (state.events.size > eventCap && nearbyTitle !in expandedSections) {
                        item {
                            GhostButton(
                                label = "See more",
                                onClick = { expandedSections = expandedSections + nearbyTitle },
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(horizontal = 16.dp)
                            )
                        }
                    }
                }
            }
        }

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

@Composable
private fun InterestCard(interest: Interest, selected: Boolean, onClick: () -> Unit) {
    Box(
        modifier = Modifier
            .padding(horizontal = 16.dp)
            .fillMaxWidth()
            .height(132.dp)
            .clip(RoundedCornerShape(14.dp))
            .border(
                width = if (selected) 3.dp else 0.dp,
                color = if (selected) Lime else Color.Transparent,
                shape = RoundedCornerShape(14.dp)
            )
            .clickable(onClick = onClick)
    ) {
        Image(
            painter = painterResource(interest.imageRes),
            contentDescription = interest.label,
            contentScale = ContentScale.Crop,
            modifier = Modifier.fillMaxSize()
        )
        Box(
            modifier = Modifier
                .fillMaxSize()
                .background(
                    Brush.verticalGradient(
                        0f to Color.Transparent,
                        1f to Forest.copy(alpha = 0.88f)
                    )
                )
        )
        Row(
            modifier = Modifier
                .align(Alignment.BottomStart)
                .fillMaxWidth()
                .padding(16.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text(
                interest.label.uppercase(),
                style = MaterialTheme.typography.headlineSmall,
                color = Color.White,
                modifier = Modifier.weight(1f)
            )
            if (selected) {
                Text("SHOWING", style = MaterialTheme.typography.labelMedium, color = Lime)
            }
        }
    }
}

private fun androidx.compose.foundation.lazy.LazyListScope.eventSection(
    title: String,
    events: List<EventCardDto>,
    expandedSections: Set<String>,
    eventCap: Int,
    onOpenMatch: (String) -> Unit,
    onSeeMore: () -> Unit
) {
    if (events.isEmpty()) return
    val visible = if (title in expandedSections) events else events.take(eventCap)
    item {
        SectionTitle(text = title, modifier = Modifier.padding(horizontal = 16.dp))
    }
    items(visible, key = { "$title-${it.id}" }) { event ->
        MatchRow(
            event = event,
            onClick = { onOpenMatch(event.slug) },
            modifier = Modifier.padding(horizontal = 16.dp)
        )
    }
    if (events.size > eventCap && title !in expandedSections) {
        item {
            GhostButton(
                label = "See more",
                onClick = onSeeMore,
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 16.dp)
            )
        }
    }
}
