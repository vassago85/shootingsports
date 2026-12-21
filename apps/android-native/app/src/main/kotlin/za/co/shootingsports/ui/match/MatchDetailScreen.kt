package za.co.shootingsports.ui.match

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.ArrowBack
import androidx.compose.material.icons.outlined.Bookmark
import androidx.compose.material.icons.outlined.BookmarkBorder
import androidx.compose.material.icons.outlined.CalendarMonth
import androidx.compose.material.icons.outlined.Directions
import androidx.compose.material.icons.outlined.OpenInNew
import androidx.compose.material.icons.outlined.PersonAdd
import androidx.compose.material.icons.outlined.ExpandMore
import androidx.compose.material.icons.outlined.ExpandLess
import androidx.compose.material.icons.outlined.WorkspacePremium
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.alpha
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import coil3.compose.AsyncImage
import za.co.shootingsports.data.dto.EventDetailDto
import za.co.shootingsports.domain.formatMatchDateFull
import za.co.shootingsports.domain.formatLocalTime
import androidx.compose.foundation.border
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.ui.graphics.Color
import za.co.shootingsports.ui.components.Eyebrow
import za.co.shootingsports.ui.components.GhostButton
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.components.MetaText
import za.co.shootingsports.ui.components.MonoChip
import za.co.shootingsports.ui.components.PrimaryButton
import za.co.shootingsports.ui.components.ProUpsellSheet
import za.co.shootingsports.ui.components.SectionTitle
import za.co.shootingsports.ui.theme.Forest
import za.co.shootingsports.ui.theme.Lime
import za.co.shootingsports.ui.theme.OnForest
import za.co.shootingsports.ui.theme.sportColour
import za.co.shootingsports.ui.util.openMaps
import za.co.shootingsports.ui.util.openUrl
import za.co.shootingsports.ui.util.saveToPhoneCalendar
import za.co.shootingsports.ui.util.shareText

/**
 * M3h (Match Detail screen).
 *
 * Banner image (venue/host photo) with a HeroBand overlay containing
 * title, date and primary actions. Save/Saved toggles inside the band
 * when signed in; the signed-out state substitutes the spec's
 * "Sign in to save matches" nudge in place of the button.
 */
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun MatchDetailScreen(
    slug: String,
    onBack: () -> Unit,
    onSignIn: () -> Unit,
    onOpenClub: (slug: String) -> Unit = {},
    onOpenRange: (slug: String) -> Unit = {},
    vm: MatchDetailViewModel = viewModel(factory = MatchDetailViewModel.Factory(slug))
) {
    val state by vm.state.collectAsStateWithLifecycle()
    val context = LocalContext.current

    when {
        state.loading -> LoadingIndicator("Loading match")
        state.detail == null -> Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(24.dp),
            verticalArrangement = Arrangement.Center,
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Text(
                state.error ?: "Couldn't load this match.",
                style = MaterialTheme.typography.bodyLarge,
                textAlign = TextAlign.Center
            )
            Spacer(Modifier.height(12.dp))
            GhostButton(label = "Try again", onClick = vm::retry)
            Spacer(Modifier.height(8.dp))
            GhostButton(label = "Back", onClick = onBack)
        }
        else -> DetailBody(
            detail = state.detail!!,
            saved = state.saved,
            signedIn = state.signedIn,
            isPremium = state.isPremium,
            busySaving = state.busySaving,
            error = state.error,
            onBack = onBack,
            onToggleSaved = vm::toggleSaved,
            onSignIn = onSignIn,
            onOpenUrl = { openUrl(context, it) },
            onOpenClub = onOpenClub,
            onOpenRange = onOpenRange,
            onDirections = { v ->
                val lat = v.lat
                val lng = v.lng
                if (lat != null && lng != null) {
                    openMaps(context, lat, lng, v.name, v.address)
                }
            },
            onSaveToCalendar = { detail ->
                saveToPhoneCalendar(
                    context = context,
                    title = detail.title,
                    description = detail.url,
                    location = detail.venue?.address
                        ?: listOfNotNull(detail.venue?.name, detail.locationLabel.takeIf { it.isNotBlank() })
                            .joinToString(" · ")
                            .takeIf { it.isNotBlank() },
                    startsAtIso = detail.startsAt,
                    endsAtIso = detail.endsAt
                )
            },
            onInvite = { detail ->
                shareText(
                    context,
                    detail.title,
                    "Come shoot ${detail.title} with me.\n\n${detail.url}"
                )
            }
        )
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun DetailBody(
    detail: EventDetailDto,
    saved: Boolean,
    signedIn: Boolean,
    isPremium: Boolean,
    busySaving: Boolean,
    error: String?,
    onBack: () -> Unit,
    onToggleSaved: () -> Unit,
    onSignIn: () -> Unit,
    onOpenUrl: (String) -> Unit,
    onOpenClub: (slug: String) -> Unit,
    onOpenRange: (slug: String) -> Unit,
    onDirections: (za.co.shootingsports.data.dto.EventVenueDto) -> Unit,
    onSaveToCalendar: (EventDetailDto) -> Unit,
    onInvite: (EventDetailDto) -> Unit
) {
    var showCalendarPaywall by remember { mutableStateOf(false) }
    if (showCalendarPaywall) {
        ProUpsellSheet(
            headline = "Go Pro to save matches to your calendar",
            onSeePro = {
                showCalendarPaywall = false
                onOpenUrl("https://shootingsports.co.za/pro")
            },
            onDismiss = { showCalendarPaywall = false }
        )
    }
    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(bottom = 32.dp)
    ) {
        item {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .aspectRatio(16f / 11f)
                    .background(Forest)
            ) {
                if (detail.bannerUrl != null) {
                    AsyncImage(
                        model = detail.bannerUrl,
                        contentDescription = null,
                        contentScale = ContentScale.Crop,
                        modifier = Modifier
                            .fillMaxSize()
                            .alpha(0.65f)
                    )
                }
                Column(
                    modifier = Modifier
                        .fillMaxSize()
                        .statusBarsPadding()
                        .padding(horizontal = 20.dp, vertical = 16.dp)
                ) {
                    IconButton(onClick = onBack) {
                        Icon(
                            Icons.Outlined.ArrowBack,
                            contentDescription = "Back",
                            tint = OnForest,
                            modifier = Modifier.size(28.dp)
                        )
                    }
                    Spacer(Modifier.height(4.dp))
                    Spacer(modifier = Modifier.weight(1f))
                    Text(
                        text = formatMatchDateFull(detail.startsAt, detail.endsAt).uppercase(),
                        style = MaterialTheme.typography.labelMedium,
                        color = OnForest.copy(alpha = 0.85f)
                    )
                    Spacer(Modifier.height(4.dp))
                    Text(
                        detail.title,
                        style = MaterialTheme.typography.displaySmall,
                        color = OnForest
                    )
                    if (detail.locationLabel.isNotBlank()) {
                        Spacer(Modifier.height(6.dp))
                        Text(
                            detail.locationLabel,
                            style = MaterialTheme.typography.labelMedium,
                            color = OnForest.copy(alpha = 0.85f)
                        )
                    }
                }
            }
        }

        item {
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 16.dp, vertical = 16.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                if (signedIn) {
                    PrimaryButton(
                        label = if (saved) "Saved" else "Save match",
                        onClick = onToggleSaved,
                        loading = busySaving,
                        modifier = Modifier.fillMaxWidth()
                    )
                } else {
                    GhostButton(
                        label = "Sign in to save matches",
                        onClick = onSignIn,
                        modifier = Modifier.fillMaxWidth()
                    )
                }

                val venue = detail.venue
                if (venue?.lat != null && venue.lng != null) {
                    GhostButton(
                        label = "Directions to ${venue.name}",
                        onClick = { onDirections(venue) },
                        leadingIcon = Icons.Outlined.Directions,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
                if (detail.entryUrl != null) {
                    GhostButton(
                        label = "Enter on the website",
                        onClick = { onOpenUrl(detail.entryUrl) },
                        trailingIcon = Icons.Outlined.OpenInNew,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
                GhostButton(
                    label = "Open on the website",
                    onClick = { onOpenUrl(detail.url) },
                    trailingIcon = Icons.Outlined.OpenInNew,
                    modifier = Modifier.fillMaxWidth()
                )
                if (signedIn) {
                    GhostButton(
                        label = "Save to my calendar",
                        onClick = {
                            if (isPremium) {
                                onSaveToCalendar(detail)
                            } else {
                                showCalendarPaywall = true
                            }
                        },
                        leadingIcon = Icons.Outlined.CalendarMonth,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
                GhostButton(
                    label = "Invite a friend",
                    onClick = { onInvite(detail) },
                    leadingIcon = Icons.Outlined.PersonAdd,
                    modifier = Modifier.fillMaxWidth()
                )
            }
        }

        if (error != null) {
            item {
                Text(
                    error,
                    style = MaterialTheme.typography.labelMedium,
                    color = MaterialTheme.colorScheme.error,
                    modifier = Modifier.padding(horizontal = 16.dp, vertical = 4.dp)
                )
            }
        }

        item {
            StatBand(detail = detail, modifier = Modifier.padding(horizontal = 16.dp, vertical = 8.dp))
        }

        if (detail.level != null) {
            item { DifficultyTag(level = detail.level, modifier = Modifier.padding(horizontal = 16.dp)) }
        }

        item {
            SectionTitle(text = "Details", modifier = Modifier.padding(start = 16.dp, top = 8.dp))
            Spacer(Modifier.height(10.dp))
        }

        item {
            Column(
                modifier = Modifier.padding(horizontal = 16.dp),
                verticalArrangement = Arrangement.spacedBy(4.dp)
            ) {
                MetaText(
                    "When · ${formatMatchDateFull(detail.startsAt, detail.endsAt)}" +
                        (formatLocalTime(detail.startsAt)?.let { " · $it" } ?: "")
                )
                if (detail.level != null) MetaText("Level · ${detail.level}")

                // Host is now a tappable row that opens the native
                // Club detail screen (R2 deep-link). The organisation
                // slug comes through `host.organisation` when the
                // backend has a linked org; the plain `host.name`
                // fallback stays read-only.
                detail.host?.let { host ->
                    val orgSlug = host.organisation?.slug
                    val label = "Host · ${host.organisation?.name ?: host.name}"
                    if (orgSlug != null) {
                        LinkRow(label = label, onClick = { onOpenClub(orgSlug) })
                    } else {
                        MetaText(label)
                    }
                }

                // Venue: tap → native Range detail. Mirrors the host
                // treatment above and keeps the existing Directions
                // button unchanged (it's the dominant venue action).
                detail.venue?.let { venue ->
                    LinkRow(
                        label = "Range · ${venue.name}",
                        onClick = { onOpenRange(venue.slug) }
                    )
                }

                detail.entryFeeCents?.let { MetaText("Entry · R${"%.2f".format(it / 100.0)}") }
                detail.memberFeeCents?.let { MetaText("Members · R${"%.2f".format(it / 100.0)}") }
                detail.roundCount?.let { MetaText("Rounds · $it") }
                detail.stageCount?.let { MetaText("Stages · $it") }
                detail.targetCount?.let { MetaText("Targets · $it") }
                if (detail.noviceFriendly == true) MetaText("Beginner-friendly")
            }
        }

        // Discipline chip row — replaces the comma-separated meta
        // line so the shooter can scan at a glance which sports are
        // on the match.
        if (detail.disciplines.isNotEmpty()) {
            item {
                Spacer(Modifier.height(8.dp))
                FlowRow(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 16.dp),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    detail.disciplines.forEach { d ->
                        MonoChip(d.displayName ?: d.name)
                    }
                }
            }
        }

        detail.description?.let { description ->
            item {
                CollapsibleAbout(
                    description = description,
                    modifier = Modifier.padding(horizontal = 16.dp, vertical = 16.dp)
                )
            }
        }

        detail.resultsUrl?.let { url ->
            item {
                SectionTitle(text = "Results", modifier = Modifier.padding(start = 16.dp, top = 24.dp))
                Spacer(Modifier.height(10.dp))
                GhostButton(
                    label = "Open results",
                    onClick = { onOpenUrl(url) },
                    trailingIcon = Icons.Outlined.OpenInNew,
                    modifier = Modifier.padding(horizontal = 16.dp).fillMaxWidth()
                )
            }
        }
    }
}

/**
 * 4-column stat strip shown directly under the hero image. Each cell
 * is a tiny eyebrow + value pair (Date, Level, Entry, Stages). Values
 * that aren't set render as "—" so the band keeps its shape.
 */
@Composable
private fun StatBand(detail: EventDetailDto, modifier: Modifier = Modifier) {
    val date = formatMatchDateFull(detail.startsAt, detail.endsAt)
    val level = detail.level ?: "—"
    val entry = detail.entryFeeCents?.let { "R${(it / 100)}" } ?: "—"
    val stages = detail.stageCount?.toString() ?: detail.roundCount?.toString() ?: "—"
    Row(
        modifier = modifier
            .fillMaxWidth()
            .border(1.dp, MaterialTheme.colorScheme.outline, RoundedCornerShape(12.dp))
            .padding(vertical = 12.dp, horizontal = 8.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        StatCell(label = "Date", value = date.split(",").firstOrNull() ?: date, modifier = Modifier.weight(1f))
        VerticalDivider()
        StatCell(label = "Level", value = level, modifier = Modifier.weight(1f))
        VerticalDivider()
        StatCell(label = "Entry", value = entry, modifier = Modifier.weight(1f))
        VerticalDivider()
        StatCell(label = "Stages", value = stages, modifier = Modifier.weight(1f))
    }
}

@Composable
private fun StatCell(label: String, value: String, modifier: Modifier = Modifier) {
    Column(
        modifier = modifier,
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Text(
            label.uppercase(),
            style = MaterialTheme.typography.labelSmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
        Spacer(Modifier.height(2.dp))
        Text(
            value,
            style = MaterialTheme.typography.titleSmall,
            color = MaterialTheme.colorScheme.onSurface,
            textAlign = TextAlign.Center
        )
    }
}

@Composable
private fun VerticalDivider() {
    Box(
        modifier = Modifier
            .width(1.dp)
            .height(28.dp)
            .background(MaterialTheme.colorScheme.outline)
    )
}

/**
 * Pill that tells a shooter at a glance how serious a match is. Colour
 * and label come from the backend `level` string (Club → neutral,
 * Regional → amber, National → red, International → purple). Mirrors
 * the iOS `difficultyTag` helper so a Racemappr-style "reasons" chip
 * language is consistent between the apps.
 */
@Composable
private fun DifficultyTag(level: String, modifier: Modifier = Modifier) {
    val lowered = level.lowercase()
    val (label, colour) = when {
        lowered.contains("international") -> "International" to Color(0xFF7C3AED)
        lowered.contains("national") -> "National" to Color(0xFFB91C1C)
        lowered.contains("regional") -> "Regional" to Color(0xFFD97706)
        lowered.contains("novice") || lowered.contains("beginner") -> "Beginner-friendly" to Color(0xFF0D9488)
        else -> "Club match" to Forest
    }
    val prose = when (label) {
        "International" -> "Top-tier match. Expect international shooters and tight cuts."
        "National" -> "Serious field, large squads and national-standard stages."
        "Regional" -> "Competitive but welcoming — great goal match for the season."
        "Beginner-friendly" -> "Newcomers welcome. Stages built so first-timers can shoot safely and finish."
        else -> "Relaxed club day. Perfect practice and a reason to burn some ammo."
    }
    Row(verticalAlignment = Alignment.CenterVertically, modifier = modifier) {
        Box(
            modifier = Modifier
                .background(colour.copy(alpha = 0.12f), RoundedCornerShape(999.dp))
                .border(1.dp, colour.copy(alpha = 0.6f), RoundedCornerShape(999.dp))
                .padding(horizontal = 10.dp, vertical = 4.dp)
        ) {
            Text(
                label.uppercase(),
                style = MaterialTheme.typography.labelSmall,
                color = colour
            )
        }
        Spacer(Modifier.width(10.dp))
        Text(
            prose,
            style = MaterialTheme.typography.bodySmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
    }
}

/**
 * Collapsible "About this match" block. The first paragraph is always
 * visible, with a chevron to expand the rest. Mirrors iOS
 * `collapsibleAbout` so the detail screen doesn't open at a wall of text.
 */
@Composable
private fun CollapsibleAbout(description: String, modifier: Modifier = Modifier) {
    var expanded by remember { mutableStateOf(false) }
    Column(modifier = modifier) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .clickable { expanded = !expanded },
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text(
                "ABOUT THIS MATCH",
                style = MaterialTheme.typography.labelMedium,
                color = MaterialTheme.colorScheme.secondary,
                modifier = Modifier.weight(1f)
            )
            Icon(
                if (expanded) Icons.Outlined.ExpandLess else Icons.Outlined.ExpandMore,
                contentDescription = if (expanded) "Collapse" else "Expand",
                tint = MaterialTheme.colorScheme.secondary
            )
        }
        Spacer(Modifier.height(8.dp))
        val visible = if (expanded) description else description.take(220).let {
            if (description.length > 220) "$it…" else it
        }
        Text(
            visible,
            style = MaterialTheme.typography.bodyLarge,
            color = MaterialTheme.colorScheme.onSurface
        )
    }
}

/**
 * Meta row that doubles as a navigation handle. Looks like the plain
 * [MetaText] rows above it, but the whole surface is clickable with a
 * 44 dp tap target and a "Open" affordance on the right so a shooter
 * can see it's interactive.
 */
@Composable
private fun LinkRow(label: String, onClick: () -> Unit) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(vertical = 6.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Text(
            label,
            style = MaterialTheme.typography.labelSmall,
            color = MaterialTheme.colorScheme.secondary,
            modifier = Modifier.padding(end = 6.dp)
        )
        Icon(
            Icons.Outlined.OpenInNew,
            contentDescription = null,
            tint = MaterialTheme.colorScheme.secondary,
            modifier = Modifier.size(14.dp)
        )
    }
}

