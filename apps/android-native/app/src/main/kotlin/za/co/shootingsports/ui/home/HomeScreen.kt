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
import androidx.compose.foundation.layout.width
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
import za.co.shootingsports.data.dto.FeedReasonDto
import za.co.shootingsports.domain.Interest
import za.co.shootingsports.domain.Provinces
import za.co.shootingsports.ui.components.BrandFilterChip
import za.co.shootingsports.ui.components.EmptyState
import za.co.shootingsports.ui.components.ErrorRow
import za.co.shootingsports.ui.components.GhostButton
import za.co.shootingsports.ui.components.HeroBand
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.components.MatchHeroCard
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

    val signedInFeedEmpty = state.signedIn
        && state.saved.isEmpty()
        && state.thisWeekend.isEmpty()
        && state.nearYou.isEmpty()
        && state.next30Days.isEmpty()
        && !state.loading

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(bottom = 24.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        when {
            // A signed-in shooter with saved matches, follows or a
            // personalised feed sees their Home feed.
            state.signedIn && !signedInFeedEmpty -> signedInFeed(
                state = state,
                expandedSections = expandedSections,
                eventCap = eventCap,
                onOpenMatch = onOpenMatch,
                onExpandSection = { title -> expandedSections = expandedSections + title }
            )
            // Everyone else — signed-out, or signed-in with an empty
            // feed — lands on the interest-picker landing so Home
            // doesn't look like a stripped-down copy of the calendar.
            else -> landingContent(
                state = state,
                expandedSections = expandedSections,
                eventCap = eventCap,
                showSignIn = !state.signedIn,
                onOpenMatch = onOpenMatch,
                onSignIn = onSignIn,
                onChooseInterest = vm::chooseInterest,
                onSetProvince = vm::setHomeProvince,
                onExpandSection = { title -> expandedSections = expandedSections + title }
            )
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

private fun androidx.compose.foundation.lazy.LazyListScope.signedInFeed(
    state: HomeUiState,
    expandedSections: Set<String>,
    eventCap: Int,
    onOpenMatch: (String) -> Unit,
    onExpandSection: (String) -> Unit
) {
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
        return
    }
    if (state.error != null && state.saved.isEmpty() && state.events.isEmpty() && state.nearYou.isEmpty()) {
        item {
            ErrorRow(
                "Couldn't load your matches. Pull to refresh.",
                modifier = Modifier.padding(horizontal = 16.dp)
            )
        }
        return
    }
    if (state.needsProvince) {
        item {
            ErrorRow(
                "Set your home province on the website so sport follows can show matches near you.",
                modifier = Modifier.padding(horizontal = 16.dp)
            )
        }
    }
    if (state.saved.isNotEmpty()) {
        item { SectionTitle(text = "Saved", modifier = Modifier.padding(horizontal = 16.dp)) }
        item { SavedCarousel(saved = state.saved, onOpenMatch = onOpenMatch) }
    }
    eventSectionWithHero(
        "This weekend",
        state.thisWeekend,
        state.reasonsByEventId,
        expandedSections,
        eventCap,
        onOpenMatch
    ) { onExpandSection("This weekend") }
    eventSectionWithHero(
        "Events happening near you",
        state.nearYou,
        state.reasonsByEventId,
        expandedSections,
        eventCap,
        onOpenMatch
    ) { onExpandSection("Events happening near you") }
    eventSectionWithHero(
        "Next 30 days",
        state.next30Days,
        state.reasonsByEventId,
        expandedSections,
        eventCap,
        onOpenMatch
    ) { onExpandSection("Next 30 days") }
}

@Composable
private fun SavedCarousel(saved: List<EventCardDto>, onOpenMatch: (String) -> Unit) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .horizontalScroll(rememberScrollState())
            .padding(horizontal = 16.dp),
        horizontalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        saved.take(8).forEach { event ->
            Box(modifier = Modifier.width(280.dp)) {
                MatchHeroCard(event = event, onClick = { onOpenMatch(event.slug) })
            }
        }
    }
}

private fun androidx.compose.foundation.lazy.LazyListScope.landingContent(
    state: HomeUiState,
    expandedSections: Set<String>,
    eventCap: Int,
    showSignIn: Boolean,
    onOpenMatch: (String) -> Unit,
    onSignIn: () -> Unit,
    onChooseInterest: (Interest) -> Unit,
    onSetProvince: (String?) -> Unit,
    onExpandSection: (String) -> Unit
) {
    item {
        HeroBand(
            eyebrow = "The SA register",
            title = "South Africa's shooting calendar",
            subtitle = "Matches, clubs and ranges from trap to PRS, in one place.",
            heroImageRes = R.drawable.hero_home,
            photoAlpha = 0.72f
        )
    }
    if (showSignIn) {
        item {
            PrimaryButton(
                label = "Sign in",
                onClick = onSignIn,
                modifier = Modifier.padding(horizontal = 16.dp)
            )
        }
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
            onClick = { onChooseInterest(interest) }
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
                onClick = { onSetProvince(null) }
            )
            Provinces.ALL.forEach { province ->
                BrandFilterChip(
                    label = province.name,
                    selected = state.homeProvince == province.slug,
                    onClick = { onSetProvince(province.slug) }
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
    val nearbyTitle = "Events happening near you"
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
                        onClick = { onExpandSection(nearbyTitle) },
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp)
                    )
                }
            }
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

/** Same layout as [eventSection], but the lead card is rendered as a
 *  tall poster-style [MatchHeroCard] and every row below shows its
 *  personalisation reasons. */
private fun androidx.compose.foundation.lazy.LazyListScope.eventSectionWithHero(
    title: String,
    events: List<EventCardDto>,
    reasonsByEventId: Map<Int, List<FeedReasonDto>>,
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
    item(key = "$title-hero-${visible.first().id}") {
        MatchHeroCard(
            event = visible.first(),
            onClick = { onOpenMatch(visible.first().slug) },
            modifier = Modifier.padding(horizontal = 16.dp)
        )
    }
    items(visible.drop(1), key = { "$title-${it.id}" }) { event ->
        MatchRow(
            event = event,
            onClick = { onOpenMatch(event.slug) },
            modifier = Modifier.padding(horizontal = 16.dp),
            reasons = reasonsByEventId[event.id].orEmpty()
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
