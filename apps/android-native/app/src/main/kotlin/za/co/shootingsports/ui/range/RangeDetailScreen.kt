package za.co.shootingsports.ui.range

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.CalendarMonth
import androidx.compose.material.icons.outlined.Directions
import androidx.compose.material.icons.outlined.Email
import androidx.compose.material.icons.outlined.Language
import androidx.compose.material.icons.outlined.OpenInNew
import androidx.compose.material.icons.outlined.Place
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import com.google.android.gms.maps.model.CameraPosition
import com.google.android.gms.maps.model.LatLng
import com.google.maps.android.compose.GoogleMap
import com.google.maps.android.compose.MapProperties
import com.google.maps.android.compose.MapUiSettings
import com.google.maps.android.compose.Marker
import com.google.maps.android.compose.MarkerState
import com.google.maps.android.compose.rememberCameraPositionState
import za.co.shootingsports.data.dto.VenueDetailDto
import za.co.shootingsports.ui.components.DetailHero
import za.co.shootingsports.ui.components.EmptyState
import za.co.shootingsports.ui.components.GhostButton
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.components.MatchRow
import za.co.shootingsports.ui.components.MonoChip
import za.co.shootingsports.ui.components.SectionTitle
import za.co.shootingsports.ui.util.openEmail
import za.co.shootingsports.ui.util.openMaps
import za.co.shootingsports.ui.util.openUrl

/**
 * Native Range (venue) detail. Replaces the Custom Tab fallback that
 * used to open the venue's website when a Ranges row was tapped on
 * Find.
 *
 * Highlights (in order):
 *   • Forest DetailHero with the range name + town / province meta.
 *   • Static Google Map pin when lat/lng are set, with a Directions
 *     button underneath. The map is locked (no gestures) so a swipe
 *     inside the venue page scrolls the LazyColumn and never fights
 *     with map panning.
 *   • Address + contact ghost buttons (Email, Website).
 *   • Discipline chips and the long description from the admin desk.
 *   • Inline "Upcoming matches" list (max ten) — each row opens the
 *     existing MatchDetailScreen via [onOpenMatch].
 */
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun RangeDetailScreen(
    slug: String,
    onBack: () -> Unit,
    onOpenMatch: (slug: String) -> Unit,
    vm: RangeDetailViewModel = viewModel(factory = RangeDetailViewModel.Factory(slug))
) {
    val state by vm.state.collectAsStateWithLifecycle()
    val context = LocalContext.current

    when {
        state.loading -> LoadingIndicator("Loading range")
        state.detail == null -> Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(24.dp),
            verticalArrangement = Arrangement.Center,
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Text(
                state.error ?: "Couldn't load this range.",
                style = MaterialTheme.typography.bodyLarge
            )
            Spacer(Modifier.height(12.dp))
            GhostButton(label = "Try again", onClick = vm::refresh)
            Spacer(Modifier.height(8.dp))
            GhostButton(label = "Back", onClick = onBack)
        }
        else -> {
            val detail = state.detail!!
            LazyColumn(
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(bottom = 32.dp)
            ) {
                item {
                    DetailHero(
                        eyebrow = "Range",
                        title = detail.name,
                        subtitle = listOfNotNull(detail.town, detail.province)
                            .joinToString(" · ")
                            .ifBlank { null },
                        logoUrl = detail.logoUrl,
                        initials = rangeInitials(detail.name),
                        onBack = onBack
                    )
                }

                if (detail.lat != null && detail.lng != null) {
                    item { RangeMap(detail = detail) }
                }

                item {
                    ActionGrid(detail = detail, context = context)
                }

                if (detail.disciplines.isNotEmpty()) {
                    item {
                        SectionTitle(
                            text = "Disciplines",
                            modifier = Modifier.padding(start = 16.dp, top = 8.dp)
                        )
                        Spacer(Modifier.height(10.dp))
                        FlowRow(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 16.dp),
                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            detail.disciplines.forEach { MonoChip(it.name) }
                        }
                    }
                }

                if (!detail.description.isNullOrBlank()) {
                    item {
                        SectionTitle(
                            text = "About",
                            modifier = Modifier.padding(start = 16.dp, top = 24.dp)
                        )
                        Spacer(Modifier.height(10.dp))
                        Text(
                            detail.description,
                            style = MaterialTheme.typography.bodyLarge,
                            color = MaterialTheme.colorScheme.onSurface,
                            modifier = Modifier.padding(horizontal = 16.dp)
                        )
                    }
                }

                item {
                    SectionTitle(
                        text = "Upcoming matches",
                        modifier = Modifier.padding(start = 16.dp, top = 24.dp)
                    )
                    Spacer(Modifier.height(10.dp))
                }

                if (detail.upcomingEvents.isEmpty()) {
                    item {
                        EmptyState(
                            icon = Icons.Outlined.CalendarMonth,
                            message = "No upcoming matches at ${detail.name} yet."
                        )
                    }
                } else {
                    items(detail.upcomingEvents, key = { it.id }) { event ->
                        MatchRow(
                            event = event,
                            onClick = { onOpenMatch(event.slug) }
                        )
                    }
                }

                item {
                    Spacer(Modifier.height(24.dp))
                    GhostButton(
                        label = "Open on the website",
                        onClick = { openUrl(context, detail.url) },
                        trailingIcon = Icons.Outlined.OpenInNew,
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
private fun RangeMap(detail: VenueDetailDto) {
    val lat = detail.lat ?: return
    val lng = detail.lng ?: return
    val camera = rememberCameraPositionState {
        position = CameraPosition.fromLatLngZoom(LatLng(lat, lng), 13f)
    }
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .height(180.dp)
            .padding(horizontal = 16.dp, vertical = 12.dp)
    ) {
        GoogleMap(
            modifier = Modifier.fillMaxSize(),
            cameraPositionState = camera,
            properties = MapProperties(isTrafficEnabled = false),
            uiSettings = MapUiSettings(
                compassEnabled = false,
                zoomControlsEnabled = false,
                scrollGesturesEnabled = false,
                zoomGesturesEnabled = false,
                tiltGesturesEnabled = false,
                rotationGesturesEnabled = false,
                mapToolbarEnabled = false
            )
        ) {
            Marker(
                state = MarkerState(position = LatLng(lat, lng)),
                title = detail.name
            )
        }
    }
}

@Composable
private fun ActionGrid(detail: VenueDetailDto, context: android.content.Context) {
    val hasAny = (detail.lat != null && detail.lng != null) ||
        !detail.address.isNullOrBlank() ||
        !detail.email.isNullOrBlank() ||
        !detail.websiteUrl.isNullOrBlank()
    if (!hasAny) return

    Column(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 16.dp, vertical = 8.dp),
        verticalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        if (detail.lat != null && detail.lng != null) {
            GhostButton(
                label = "Directions to ${detail.name}",
                onClick = {
                    openMaps(
                        context = context,
                        lat = detail.lat,
                        lng = detail.lng,
                        label = detail.name,
                        address = detail.address
                    )
                },
                leadingIcon = Icons.Outlined.Directions,
                modifier = Modifier.fillMaxWidth()
            )
        }
        if (!detail.address.isNullOrBlank()) {
            GhostButton(
                label = detail.address,
                onClick = {
                    openMaps(
                        context = context,
                        lat = detail.lat,
                        lng = detail.lng,
                        label = detail.name,
                        address = detail.address
                    )
                },
                leadingIcon = Icons.Outlined.Place,
                modifier = Modifier.fillMaxWidth()
            )
        }
        detail.email?.takeIf { it.isNotBlank() }?.let { email ->
            GhostButton(
                label = "Email $email",
                onClick = { openEmail(context, email, subject = "Range enquiry: ${detail.name}") },
                leadingIcon = Icons.Outlined.Email,
                modifier = Modifier.fillMaxWidth()
            )
        }
        detail.websiteUrl?.takeIf { it.isNotBlank() }?.let { site ->
            GhostButton(
                label = "Website",
                onClick = { openUrl(context, site) },
                leadingIcon = Icons.Outlined.Language,
                trailingIcon = Icons.Outlined.OpenInNew,
                modifier = Modifier.fillMaxWidth()
            )
        }
    }
}

private fun rangeInitials(name: String): String =
    name.split(Regex("\\s+"))
        .filter { it.isNotBlank() }
        .take(2)
        .joinToString("") { it.first().uppercaseChar().toString() }
