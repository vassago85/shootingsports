package za.co.shootingsports.ui.me

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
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
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import kotlinx.coroutines.launch
import za.co.shootingsports.data.ServiceLocator
import za.co.shootingsports.data.dto.ManagedEntriesPayloadDto
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.ui.components.EmptyState
import za.co.shootingsports.ui.components.ErrorRow
import za.co.shootingsports.ui.components.GhostButton
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.components.SectionTitle

@Composable
fun ManagedEntriesScreen(
    eventId: Int,
    onBack: () -> Unit
) {
    var payload by remember { mutableStateOf<ManagedEntriesPayloadDto?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var confirmingId by remember { mutableStateOf<Int?>(null) }
    val scope = rememberCoroutineScope()

    fun reload() {
        scope.launch {
            loading = payload == null
            error = null
            try {
                payload = ServiceLocator.me.managedEntries(eventId)
            } catch (e: ApiException) {
                error = e.message
            }
            loading = false
        }
    }

    LaunchedEffect(eventId) { reload() }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .statusBarsPadding()
    ) {
        IconButton(onClick = onBack) {
            Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "Back")
        }
        when {
            loading && payload == null -> LoadingIndicator("Loading entries")
            else -> LazyColumn(
                contentPadding = PaddingValues(bottom = 32.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                item {
                    SectionTitle(
                        text = payload?.title ?: "Entries",
                        modifier = Modifier.padding(horizontal = 16.dp)
                    )
                    Text(
                        "Shooters and teams who signed up on this site. ID numbers stay on the desk.",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp)
                    )
                }
                if (error != null) {
                    item { ErrorRow(error ?: "Couldn't load entries.", modifier = Modifier.padding(16.dp)) }
                }
                item {
                    SectionTitle(text = "Entries", modifier = Modifier.padding(start = 16.dp, top = 8.dp))
                }
                val entries = payload?.entries.orEmpty()
                if (entries.isEmpty() && error == null && !loading) {
                    item {
                        EmptyState(
                            icon = Icons.Outlined.Bookmark,
                            message = "No shooters have entered this match on the site yet."
                        )
                    }
                }
                items(entries, key = { "entry-${it.id}" }) { entry ->
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 6.dp),
                        verticalArrangement = Arrangement.spacedBy(4.dp)
                    ) {
                        Text(entry.shooterName ?: "Shooter", style = MaterialTheme.typography.titleMedium)
                        entry.shooterEmail?.let {
                            Text(it, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        Text(
                            listOfNotNull(entry.division, entry.statusLabel, entry.paymentLabel).joinToString(" · "),
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        if (entry.attendanceConfirmed) {
                            Text("Attended", style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.secondary)
                        } else {
                            GhostButton(
                                label = if (confirmingId == entry.id) "Saving…" else "Confirm attended",
                                enabled = confirmingId == null,
                                onClick = {
                                    scope.launch {
                                        confirmingId = entry.id
                                        try {
                                            ServiceLocator.me.confirmAttendance(eventId, entry.id)
                                            payload = ServiceLocator.me.managedEntries(eventId)
                                            error = null
                                        } catch (e: ApiException) {
                                            error = e.message
                                        }
                                        confirmingId = null
                                    }
                                }
                            )
                        }
                    }
                }
                item {
                    SectionTitle(text = "Team entries", modifier = Modifier.padding(start = 16.dp, top = 12.dp))
                }
                val teams = payload?.teamEntries.orEmpty()
                if (teams.isEmpty() && error == null && !loading) {
                    item { EmptyState(icon = Icons.Outlined.Bookmark, message = "No team entries for this match.") }
                }
                items(teams, key = { "team-${it.id}" }) { team ->
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 6.dp),
                        verticalArrangement = Arrangement.spacedBy(4.dp)
                    ) {
                        Text(team.teamName, style = MaterialTheme.typography.titleMedium)
                        Text("${team.memberCount} shooters", style = MaterialTheme.typography.bodyMedium)
                        team.captainName?.let { Text(it, style = MaterialTheme.typography.bodyMedium) }
                        team.captainEmail?.let {
                            Text(it, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        team.captainPhone?.let {
                            Text(it, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        if (team.hasProofOfPayment) {
                            Text(
                                "Proof of payment is on the desk.",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                    }
                }
            }
        }
    }
}
