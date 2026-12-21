package za.co.shootingsports.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.alpha
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import coil3.compose.AsyncImage
import za.co.shootingsports.data.dto.EventCardDto
import za.co.shootingsports.data.dto.FeedReasonDto
import za.co.shootingsports.domain.splitMatchDate
import za.co.shootingsports.ui.theme.Forest
import za.co.shootingsports.ui.theme.Lime
import za.co.shootingsports.ui.theme.sportColour
import za.co.shootingsports.ui.theme.sportTint

/**
 * Dense Calendar/Home list row.
 *
 * Layout per BUILD_SPEC §3.1:
 *   [52×56 tint date block] [title                  ]
 *   [  day in Saira      ]  [range · province       ]
 *   [  month in mono link]  [host · discipline      ]
 *
 * Multi-day same-month matches show "7–8" in the date block so
 * shooters don't plan for the wrong day. The whole row is one tap
 * target backed by a lime-tinted ripple to match the brand press
 * state.
 */
@Composable
fun MatchRow(
    event: EventCardDto,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    changed: Boolean = false,
    reasons: List<FeedReasonDto> = emptyList()
) {
    val date = splitMatchDate(event.startsAt, event.endsAt)
    val isRange = date.day.contains('–')
    val location = event.locationLabel
    val discipline = event.disciplines.firstOrNull()
    val family = discipline?.family
    val hostName = event.host?.organisation?.shortName ?: event.host?.name ?: ""
    val hostAndDiscipline = if (discipline != null) "$hostName · ${discipline.name}" else hostName

    Column(
        modifier = modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.surface)
            .clickable(onClick = onClick)
            .semantics {
                contentDescription =
                    "${event.title}, ${date.day} ${date.month}, $location, $hostAndDiscipline"
            }
            .padding(horizontal = 16.dp, vertical = 12.dp)
    ) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            DateBlock(day = date.day, month = date.month, compact = isRange, family = family)

            Spacer(Modifier.width(12.dp))

            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        text = event.title,
                        style = MaterialTheme.typography.titleMedium,
                        color = MaterialTheme.colorScheme.onSurface,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis,
                        modifier = Modifier.weight(1f)
                    )
                    if (changed) {
                        Spacer(Modifier.width(6.dp))
                        ChangedBadge()
                    }
                }
                if (location.isNotBlank()) {
                    Text(
                        location,
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis
                    )
                }
                if (hostAndDiscipline.isNotBlank()) {
                    Text(
                        hostAndDiscipline,
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis
                    )
                }
                if (reasons.isNotEmpty()) {
                    Spacer(Modifier.height(4.dp))
                    ReasonChips(reasons = reasons, family = family)
                }
            }
        }
    }
    HorizontalDivider(color = MaterialTheme.colorScheme.outline, thickness = 1.dp)
}

/** Small labelled chips that tell a shooter WHY this match is in their
 * feed ("Saved by 3 friends", "Handgun — your sport", "25 km away",
 * "Your home range"). Pulled from the per-event `reasons` array that
 * the /api/v1/me/feed endpoint already returns. */
@Composable
private fun ReasonChips(reasons: List<FeedReasonDto>, family: String?) {
    Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        reasons.take(2).forEach { reason ->
            val label = when (reason.type) {
                "sport" -> reason.name
                "distance" -> reason.distanceKm?.let { "~${it} km away" } ?: reason.name
                "club", "home_venue" -> reason.name
                "saved_search" -> reason.name
                else -> reason.name
            }
            Box(
                modifier = Modifier
                    .background(sportTint(family), RoundedCornerShape(999.dp))
                    .padding(horizontal = 8.dp, vertical = 2.dp)
            ) {
                Text(
                    label.uppercase(),
                    style = MaterialTheme.typography.labelSmall,
                    color = sportColour(family)
                )
            }
        }
    }
}

@Composable
private fun DateBlock(day: String, month: String, compact: Boolean, family: String? = null) {
    val tint = if (family != null) sportTint(family) else MaterialTheme.colorScheme.secondaryContainer
    val accent: Color = if (family != null) sportColour(family) else MaterialTheme.colorScheme.secondary
    Box(
        modifier = Modifier
            .size(width = 52.dp, height = 56.dp)
            .background(tint, RoundedCornerShape(6.dp)),
        contentAlignment = Alignment.Center
    ) {
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            Text(
                day,
                style = if (compact) MaterialTheme.typography.titleMedium
                else MaterialTheme.typography.displayMedium,
                color = accent
            )
            Text(
                month,
                style = MaterialTheme.typography.labelMedium,
                color = accent
            )
        }
    }
}

@Composable
private fun ChangedBadge() {
    Box(
        modifier = Modifier
            .background(Forest, RoundedCornerShape(999.dp))
            .padding(horizontal = 8.dp, vertical = 2.dp)
    ) {
        Text(
            "CHANGED",
            style = MaterialTheme.typography.labelMedium,
            color = Lime
        )
    }
}

/**
 * Sticky month header used in the Calendar's LazyColumn — the
 * "MONTH YEAR" label the user sees between groups of rows.
 */
@Composable
fun MonthHeader(label: String, modifier: Modifier = Modifier) {
    Box(
        modifier = modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.background)
            .padding(horizontal = 16.dp, vertical = 10.dp)
    ) {
        Text(
            text = label,
            style = MaterialTheme.typography.labelMedium,
            color = MaterialTheme.colorScheme.secondary
        )
    }
}

/**
 * Poster-style hero card for the lead match of a section (Saved,
 * This weekend). Full-width 16:11 banner with a dark gradient and the
 * title + discipline-coloured chip overlaid at the bottom (DICE / Muuvlink
 * pattern).
 */
@Composable
fun MatchHeroCard(
    event: EventCardDto,
    onClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    val date = splitMatchDate(event.startsAt, event.endsAt)
    val discipline = event.disciplines.firstOrNull()
    val family = discipline?.family
    Box(
        modifier = modifier
            .fillMaxWidth()
            .height(220.dp)
            .clip(RoundedCornerShape(18.dp))
            .background(Forest)
            .clickable(onClick = onClick)
    ) {
        if (event.bannerUrl != null) {
            AsyncImage(
                model = event.bannerUrl,
                contentDescription = null,
                contentScale = ContentScale.Crop,
                modifier = Modifier
                    .fillMaxSize()
                    .alpha(0.72f)
            )
        }
        Box(
            modifier = Modifier
                .matchParentSize()
                .background(
                    Brush.verticalGradient(
                        0f to Color.Transparent,
                        1f to Color(0xA6000000)
                    )
                )
        )
        Column(
            modifier = Modifier
                .align(Alignment.BottomStart)
                .padding(16.dp)
        ) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                Box(
                    modifier = Modifier
                        .background(sportColour(family), RoundedCornerShape(999.dp))
                        .padding(horizontal = 10.dp, vertical = 4.dp)
                ) {
                    Text(
                        (discipline?.name ?: "Match").uppercase(),
                        style = MaterialTheme.typography.labelSmall,
                        color = Color.White
                    )
                }
                Text(
                    "${date.day} ${date.month}".uppercase(),
                    style = MaterialTheme.typography.labelSmall,
                    color = Color.White.copy(alpha = 0.9f)
                )
            }
            Spacer(Modifier.height(8.dp))
            Text(
                event.title,
                style = MaterialTheme.typography.headlineSmall,
                color = Color.White,
                maxLines = 2,
                overflow = TextOverflow.Ellipsis
            )
            if (event.locationLabel.isNotBlank()) {
                Spacer(Modifier.height(4.dp))
                Text(
                    event.locationLabel,
                    style = MaterialTheme.typography.labelMedium,
                    color = Color.White.copy(alpha = 0.9f)
                )
            }
        }
    }
}

/**
 * Larger "card" style used on the Me / Saved matches list. Same data
 * as [MatchRow], but with a card-like container and a slightly
 * heavier title.
 */
@Composable
fun MatchCard(
    event: EventCardDto,
    onClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    Column(
        modifier = modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.surface, RoundedCornerShape(14.dp))
            .clickable(onClick = onClick)
            .padding(14.dp)
    ) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            DateBlock(
                day = splitMatchDate(event.startsAt, event.endsAt).day,
                month = splitMatchDate(event.startsAt, event.endsAt).month,
                compact = splitMatchDate(event.startsAt, event.endsAt).day.contains('–'),
                family = event.disciplines.firstOrNull()?.family
            )
            Spacer(Modifier.width(14.dp))
            Column(modifier = Modifier.weight(1f)) {
                Text(
                    event.title,
                    style = MaterialTheme.typography.titleMedium,
                    color = MaterialTheme.colorScheme.onSurface
                )
                Spacer(Modifier.height(2.dp))
                Text(
                    event.locationLabel,
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
    }
}
