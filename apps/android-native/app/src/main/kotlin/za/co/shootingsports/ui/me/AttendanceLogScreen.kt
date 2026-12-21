package za.co.shootingsports.ui.me

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material.icons.outlined.Bookmark
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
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
import kotlinx.coroutines.launch
import za.co.shootingsports.data.ServiceLocator
import za.co.shootingsports.data.dto.AttendedEventDto
import za.co.shootingsports.data.dto.MeLogResponseDto
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.ui.components.BrandFilterChip
import za.co.shootingsports.ui.components.EmptyState
import za.co.shootingsports.ui.components.ErrorRow
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.components.SectionTitle
import za.co.shootingsports.ui.theme.ChipBorder
import za.co.shootingsports.ui.theme.Forest
import za.co.shootingsports.ui.theme.Lime
import za.co.shootingsports.ui.theme.Link
import za.co.shootingsports.ui.theme.OnForest
import java.time.LocalDate
import java.time.format.DateTimeFormatter
import java.util.Locale

/**
 * Shooter attendance log — mirror of the web `/me/log` list. Pulls
 * from GET /api/v1/me/log and groups by year via a chip strip.
 *
 * Rows render from the snapshot columns, so a match whose linked
 * Event has since been deleted still displays cleanly. Tapping a
 * row with an `event_slug` pushes match detail; rows without one
 * are inert (the match page is gone).
 *
 * Export routes (CSV, SAPS-dedicated print) remain on the website.
 */
@Composable
fun AttendanceLogScreen(
    onBack: () -> Unit,
    onOpenMatch: (slug: String) -> Unit,
) {
    var payload by remember { mutableStateOf<MeLogResponseDto?>(null) }
    var selectedYear by remember { mutableStateOf<Int?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()

    fun load(year: Int?) {
        scope.launch {
            loading = payload == null
            error = null
            try {
                val response = ServiceLocator.me.attendanceLog(year)
                payload = response
                // First load: default the chip strip to the newest
                // year the shooter has logged a match in, or the
                // current year for brand-new accounts.
                if (selectedYear == null) {
                    selectedYear = response.meta.years.firstOrNull() ?: response.meta.currentYear
                }
            } catch (e: ApiException) {
                error = e.message
            }
            loading = false
        }
    }

    LaunchedEffect(Unit) { load(null) }

    Column(
        modifier = Modifier.fillMaxSize()
    ) {
        IconButton(onClick = onBack) {
            Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "Back")
        }

        when {
            loading && payload == null -> LoadingIndicator("Loading your log")
            else -> {
                val response = payload
                val entries = response?.data.orEmpty()
                LazyColumn(
                    contentPadding = PaddingValues(bottom = 32.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    item {
                        HeroStats(entries = entries, totalCount = response?.meta?.count ?: entries.size)
                    }
                    item {
                        Text(
                            "Every match you've attended. Taps open the match page when it's still on the site. Exports and the SAPS activity record stay on the website.",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp)
                        )
                    }

                    if (error != null) {
                        item {
                            ErrorRow(
                                error ?: "Couldn't load your log.",
                                modifier = Modifier.padding(16.dp)
                            )
                        }
                    }

                    val years = response?.meta?.years.orEmpty()
                    if (years.isNotEmpty()) {
                        item {
                            YearChipStrip(
                                years = years,
                                selectedYear = selectedYear,
                                onSelect = { year ->
                                    if (year != selectedYear) {
                                        selectedYear = year
                                        load(year)
                                    }
                                }
                            )
                        }
                    }

                    if (!loading && entries.isEmpty() && error == null) {
                        item {
                            EmptyState(
                                icon = Icons.Outlined.Bookmark,
                                message = if (selectedYear == response?.meta?.currentYear) {
                                    "No logged matches yet. Attend a match and it shows up here."
                                } else {
                                    "No logged matches in $selectedYear."
                                }
                            )
                        }
                    }

                    items(entries, key = { it.id }) { entry ->
                        AttendanceLogRow(
                            entry = entry,
                            onOpen = { slug ->
                                if (slug != null) onOpenMatch(slug)
                            }
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun YearChipStrip(
    years: List<Int>,
    selectedYear: Int?,
    onSelect: (Int) -> Unit,
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .heightIn(min = 44.dp)
            .horizontalScroll(rememberScrollState())
            .padding(horizontal = 12.dp, vertical = 4.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(8.dp)
    ) {
        years.forEach { year ->
            BrandFilterChip(
                label = year.toString(),
                selected = year == selectedYear,
                onClick = { onSelect(year) },
                accessibilityLabel = "Show log for $year"
            )
        }
    }
}

@Composable
private fun AttendanceLogRow(
    entry: AttendedEventDto,
    onOpen: (slug: String?) -> Unit,
) {
    val tappable = entry.eventSlug != null
    val rowModifier = Modifier
        .fillMaxWidth()
        .padding(horizontal = 16.dp, vertical = 4.dp)
        .background(MaterialTheme.colorScheme.surface, RoundedCornerShape(12.dp))
        .border(1.dp, MaterialTheme.colorScheme.outline, RoundedCornerShape(12.dp))
        .let { base ->
            if (tappable) base.clickable { onOpen(entry.eventSlug) } else base
        }
        .padding(horizontal = 14.dp, vertical = 12.dp)

    Column(
        modifier = rowModifier,
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text(
                text = formatDate(entry.eventDate),
                style = MaterialTheme.typography.labelMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
            if (entry.directorConfirmed) {
                ConfirmedPill()
            }
        }
        Text(
            text = entry.eventName ?: "Match",
            style = MaterialTheme.typography.titleMedium,
            color = MaterialTheme.colorScheme.onBackground
        )
        val subtitle = listOfNotNull(
            entry.disciplineName,
            entry.hostName,
            entry.venueName
        ).joinToString(" · ").ifBlank { null }
        if (subtitle != null) {
            Text(
                text = subtitle,
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
        val result = buildResultLine(entry)
        if (result != null) {
            Text(
                text = result,
                style = MaterialTheme.typography.labelSmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

@Composable
private fun ConfirmedPill() {
    Row(
        verticalAlignment = Alignment.CenterVertically,
        modifier = Modifier
            .background(Lime.copy(alpha = 0.18f), RoundedCornerShape(999.dp))
            .border(1.dp, ChipBorder, RoundedCornerShape(999.dp))
            .padding(horizontal = 10.dp, vertical = 4.dp)
    ) {
        Text(
            text = "CONFIRMED",
            style = MaterialTheme.typography.labelSmall,
            color = Link
        )
    }
}

/**
 * Strava-style hero at the top of the Me → Attendance log: a huge
 * total count with three small cells underneath for Confirmed matches,
 * unique ranges and unique disciplines. Values are derived locally from
 * the entries list the backend already returned so we don't need a new
 * endpoint.
 */
@Composable
private fun HeroStats(entries: List<AttendedEventDto>, totalCount: Int) {
    val confirmed = entries.count { it.directorConfirmed }
    val ranges = entries.mapNotNull { it.venueName?.takeIf { v -> v.isNotBlank() } }.toSet().size
    val disciplines = entries.mapNotNull { it.disciplineName?.takeIf { d -> d.isNotBlank() } }.toSet().size
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 16.dp, vertical = 12.dp)
            .background(Forest, RoundedCornerShape(16.dp))
            .padding(horizontal = 18.dp, vertical = 20.dp),
        horizontalAlignment = Alignment.Start
    ) {
        Text(
            "MATCHES ATTENDED",
            style = MaterialTheme.typography.labelMedium,
            color = Lime
        )
        Text(
            totalCount.toString(),
            style = MaterialTheme.typography.displayLarge,
            color = OnForest
        )
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(top = 12.dp),
            horizontalArrangement = Arrangement.SpaceBetween
        ) {
            HeroStatCell(label = "Confirmed", value = confirmed.toString())
            HeroStatCell(label = "Ranges", value = ranges.toString())
            HeroStatCell(label = "Disciplines", value = disciplines.toString())
        }
    }
}

@Composable
private fun HeroStatCell(label: String, value: String) {
    Column(horizontalAlignment = Alignment.Start) {
        Text(
            value,
            style = MaterialTheme.typography.headlineSmall,
            color = OnForest
        )
        Text(
            label.uppercase(),
            style = MaterialTheme.typography.labelSmall,
            color = OnForest.copy(alpha = 0.75f)
        )
    }
}

private fun formatDate(raw: String?): String {
    if (raw.isNullOrBlank()) return "—"
    return try {
        LocalDate.parse(raw).format(DateTimeFormatter.ofPattern("dd MMM yyyy", Locale.ENGLISH))
    } catch (_: Exception) {
        raw
    }
}

private fun buildResultLine(entry: AttendedEventDto): String? {
    val parts = buildList {
        entry.division?.let { add(it) }
        entry.classification?.let { add(it) }
        if (entry.placing != null) {
            val fieldSize = entry.fieldSize
            if (fieldSize != null && fieldSize > 0) {
                add("Placed ${entry.placing} of $fieldSize")
            } else {
                add("Placed ${entry.placing}")
            }
        }
        entry.score?.let { add("Score $it") }
    }
    return if (parts.isEmpty()) null else parts.joinToString(" · ")
}
