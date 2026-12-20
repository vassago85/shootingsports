package za.co.shootingsports.ui.me

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Bookmark
import androidx.compose.material.icons.outlined.Person
import androidx.compose.foundation.layout.Row
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import za.co.shootingsports.data.dto.EventCardDto
import za.co.shootingsports.data.dto.MeProfileDto
import za.co.shootingsports.ui.components.CapabilityCard
import za.co.shootingsports.ui.components.EmptyState
import za.co.shootingsports.ui.components.ErrorRow
import za.co.shootingsports.ui.components.GhostButton
import za.co.shootingsports.ui.components.HeroBand
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.components.MatchCard
import za.co.shootingsports.ui.components.PlanPill
import za.co.shootingsports.ui.components.PrimaryButton
import za.co.shootingsports.ui.components.SectionTitle
import za.co.shootingsports.ui.util.openUrl

/**
 * M5 — Me.
 *
 * Section order per BUILD_SPEC §3.2:
 *   HeroBand (My home / name / PlanPill)
 *   Manage          — only when has_desk_access + cards exist
 *   Saved matches   — always
 *   Pro upsell      — Free plan only (never Trial, never Pro)
 *   Log out         — subtle, ghost
 *
 * The reload policy: whenever auth state flips (sign-in / sign-out) the
 * ViewModel refetches, so saving a match on Calendar reflects here on
 * the next tab focus without an explicit pull-to-refresh.
 */
@Composable
fun MeScreen(
    onSignIn: () -> Unit,
    onOpenMatch: (slug: String) -> Unit,
    onOpenEntries: (eventId: Int) -> Unit,
    onOpenEnquiries: () -> Unit,
    onOpenLog: () -> Unit,
    vm: MeViewModel = viewModel(factory = MeViewModel.FACTORY)
) {
    val state by vm.state.collectAsStateWithLifecycle()
    val context = LocalContext.current

    when {
        state.signedIn == false -> SignedOut(onSignIn = onSignIn)
        state.loading && state.profile == null -> LoadingIndicator("Loading your home")
        state.error != null && state.profile == null -> Column(
            modifier = Modifier
                .fillMaxSize()
                .statusBarsPadding()
                .padding(24.dp),
            verticalArrangement = Arrangement.Center,
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            ErrorRow("Couldn't load your home. Try again.")
            Spacer(Modifier.height(12.dp))
            GhostButton(label = "Try again", onClick = vm::refresh)
        }
        state.profile != null -> SignedIn(
            profile = state.profile!!,
            state = state,
            onOpenMatch = onOpenMatch,
            onOpenEntries = onOpenEntries,
            onOpenEnquiries = onOpenEnquiries,
            onOpenLog = onOpenLog,
            onOpenUrl = { openUrl(context, it) },
            onRemoveSaved = vm::removeSaved,
            onChangeStatus = vm::updateManagedStatus,
            onToggleAlerts = vm::setDirectorEntryAlerts,
            onLogout = vm::logout
        )
        else -> Spacer(Modifier.fillMaxSize())
    }
}

@Composable
private fun SignedOut(onSignIn: () -> Unit) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .statusBarsPadding()
            .padding(24.dp),
        verticalArrangement = Arrangement.Center,
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        EmptyState(
            icon = Icons.Outlined.Person,
            message = "Sign in to see your home, save matches, and manage your clubs or business."
        )
        Spacer(Modifier.height(12.dp))
        PrimaryButton(
            label = "Sign in",
            onClick = onSignIn,
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 24.dp)
        )
    }
}

@Composable
private fun SignedIn(
    profile: MeProfileDto,
    state: MeUiState,
    onOpenMatch: (slug: String) -> Unit,
    onOpenEntries: (eventId: Int) -> Unit,
    onOpenEnquiries: () -> Unit,
    onOpenLog: () -> Unit,
    onOpenUrl: (String) -> Unit,
    onRemoveSaved: (Int) -> Unit,
    onChangeStatus: (Int, String) -> Unit,
    onToggleAlerts: (Boolean) -> Unit,
    onLogout: () -> Unit
) {
    var statusEvent by remember { mutableStateOf<EventCardDto?>(null) }
    var pendingCancel by remember { mutableStateOf<EventCardDto?>(null) }
    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(bottom = 32.dp)
    ) {
        item {
            HeroBand(
                eyebrow = "My home",
                title = profile.name,
                trailing = { PlanPill(profile = profile) }
            )
        }

        if (state.error != null) {
            item {
                ErrorRow(
                    "Couldn't refresh. Showing what we had.",
                    modifier = Modifier.padding(16.dp)
                )
            }
        }

        if (profile.capabilities.contains("club")) {
            item {
                SectionTitle(text = "Your matches", modifier = Modifier.padding(start = 16.dp, top = 20.dp))
                Text(
                    "Matches for the clubs you run. Change the status here. Dates, venues, and new matches stay on the desk.",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(start = 16.dp, end = 16.dp, top = 10.dp)
                )
            }
            if (state.managed.isEmpty()) {
                item {
                    EmptyState(
                        icon = Icons.Outlined.Bookmark,
                        message = "No upcoming matches for the clubs you manage."
                    )
                }
            } else {
                items(state.managed, key = { "managed-${it.id}" }) { event ->
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 6.dp),
                        verticalArrangement = Arrangement.spacedBy(6.dp)
                    ) {
                        MatchCard(event = event, onClick = { onOpenMatch(event.slug) })
                        Text(
                            managedStatusLabel(event.status),
                            style = MaterialTheme.typography.labelMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        GhostButton(
                            label = "Change status",
                            onClick = { statusEvent = event }
                        )
                        if (profile.clubEntriesAvailable) {
                            GhostButton(
                                label = "Entries",
                                onClick = { onOpenEntries(event.id) }
                            )
                        }
                    }
                }
            }
            item {
                if (profile.directorEntryAlertsAvailable) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 12.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column(modifier = Modifier.weight(1f).padding(end = 12.dp)) {
                            Text("Signup alerts", style = MaterialTheme.typography.titleMedium)
                            Text(
                                "Email me when someone enters, withdraws, or sends a team entry.",
                                style = MaterialTheme.typography.bodyMedium,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                        Switch(
                            checked = profile.directorEntryAlertsEnabled,
                            onCheckedChange = onToggleAlerts
                        )
                    }
                } else {
                    Text(
                        "Signup alerts and the entries list are part of the club subscription.",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(horizontal = 16.dp, vertical = 12.dp)
                    )
                }
            }
        }

        if (profile.hasDeskAccess) {
            item {
                GhostButton(
                    label = "Enquiries",
                    onClick = onOpenEnquiries,
                    modifier = Modifier.padding(horizontal = 16.dp, vertical = 8.dp)
                )
            }
        }

        if (state.capabilities.isNotEmpty()) {
            item {
                SectionTitle(text = "Manage", modifier = Modifier.padding(start = 16.dp, top = 20.dp))
            }
            item {
                Text(
                    "Light actions live here. Members, invoices, magazine, and billing open on the website.",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(start = 16.dp, end = 16.dp, top = 10.dp)
                )
            }
            items(state.capabilities, key = { it.kind }) { card ->
                CapabilityCard(
                    card = card,
                    onPressAction = onOpenUrl,
                    modifier = Modifier.padding(horizontal = 16.dp, vertical = 8.dp)
                )
            }
        }

        item {
            SectionTitle(text = "Saved matches", modifier = Modifier.padding(start = 16.dp, top = 20.dp))
            Spacer(Modifier.height(10.dp))
        }

        if (state.saved.isEmpty()) {
            item {
                EmptyState(
                    icon = Icons.Outlined.Bookmark,
                    message = "Nothing saved yet. Open the calendar and save a match."
                )
            }
        } else {
            items(state.saved, key = { it.id }) { event ->
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 16.dp, vertical = 6.dp),
                    verticalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    MatchCard(event = event, onClick = { onOpenMatch(event.slug) })
                    GhostButton(
                        label = "Remove from saved",
                        onClick = { onRemoveSaved(event.id) }
                    )
                }
            }
        }

        // Attendance log — the shooter's personal match history. Lives
        // next to Saved matches because both are "my matches" views.
        item {
            GhostButton(
                label = "Attendance log",
                onClick = onOpenLog,
                modifier = Modifier.padding(horizontal = 16.dp, vertical = 8.dp)
            )
        }

        if (!profile.isPro && !profile.onTrial) {
            item {
                ProUpsell(
                    profile = profile,
                    onUpgrade = { onOpenUrl("https://shootingsports.co.za/pro") },
                    modifier = Modifier.padding(16.dp)
                )
            }
        } else {
            item {
                ManageSubscription(
                    profile = profile,
                    onOpen = { url -> onOpenUrl(url) },
                    modifier = Modifier.padding(16.dp)
                )
            }
        }

        item {
            GhostButton(
                label = "Log out",
                onClick = onLogout,
                modifier = Modifier
                    .padding(top = 24.dp, bottom = 12.dp)
                    .fillMaxWidth(0.5f)
            )
        }
    }

    statusEvent?.let { event ->
        AlertDialog(
            onDismissRequest = { statusEvent = null },
            title = { Text("Change status") },
            text = {
                Column {
                    managedStatuses.forEach { (value, label) ->
                        TextButton(
                            onClick = {
                                statusEvent = null
                                if (value == "cancelled") {
                                    pendingCancel = event
                                } else {
                                    onChangeStatus(event.id, value)
                                }
                            }
                        ) { Text(label) }
                    }
                }
            },
            confirmButton = {
                TextButton(onClick = { statusEvent = null }) { Text("Keep current status") }
            }
        )
    }

    pendingCancel?.let { event ->
        AlertDialog(
            onDismissRequest = { pendingCancel = null },
            title = { Text("Cancel this match?") },
            text = { Text(event.title) },
            confirmButton = {
                TextButton(
                    onClick = {
                        pendingCancel = null
                        onChangeStatus(event.id, "cancelled")
                    }
                ) { Text("Cancel match") }
            },
            dismissButton = {
                TextButton(onClick = { pendingCancel = null }) { Text("Keep match") }
            }
        )
    }
}

private val managedStatuses = listOf(
    "planned" to "Planned",
    "confirmed" to "Confirmed",
    "entries_open" to "Entries open",
    "full" to "Full",
    "postponed" to "Postponed",
    "cancelled" to "Cancelled"
)

private fun managedStatusLabel(status: String?): String {
    return managedStatuses.firstOrNull { it.first == status }?.second
        ?: status?.replace('_', ' ')?.replaceFirstChar { it.uppercase() }
        ?: "Status"
}
