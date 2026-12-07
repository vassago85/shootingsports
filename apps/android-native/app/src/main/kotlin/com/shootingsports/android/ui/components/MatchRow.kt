package com.shootingsports.android.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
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
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import com.shootingsports.android.data.dto.EventCardDto
import com.shootingsports.android.domain.splitMatchDate
import com.shootingsports.android.ui.theme.Lime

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
    changed: Boolean = false
) {
    val date = splitMatchDate(event.startsAt, event.endsAt)
    val isRange = date.day.contains('–')
    val location = event.locationLabel
    val discipline = event.disciplines.firstOrNull()?.name
    val hostName = event.host?.organisation?.shortName ?: event.host?.name ?: ""
    val hostAndDiscipline = if (discipline != null) "$hostName · $discipline" else hostName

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
            DateBlock(day = date.day, month = date.month, compact = isRange)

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
            }
        }
    }
    HorizontalDivider(color = MaterialTheme.colorScheme.outline, thickness = 1.dp)
}

@Composable
private fun DateBlock(day: String, month: String, compact: Boolean) {
    Box(
        modifier = Modifier
            .size(width = 52.dp, height = 56.dp)
            .background(MaterialTheme.colorScheme.secondaryContainer, RoundedCornerShape(6.dp)),
        contentAlignment = Alignment.Center
    ) {
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            Text(
                day,
                style = if (compact) MaterialTheme.typography.titleMedium
                else MaterialTheme.typography.displayMedium,
                color = MaterialTheme.colorScheme.onBackground
            )
            Text(
                month,
                style = MaterialTheme.typography.labelMedium,
                color = MaterialTheme.colorScheme.secondary
            )
        }
    }
}

@Composable
private fun ChangedBadge() {
    Box(
        modifier = Modifier
            .background(MaterialTheme.colorScheme.primary, RoundedCornerShape(999.dp))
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
                compact = splitMatchDate(event.startsAt, event.endsAt).day.contains('–')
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
