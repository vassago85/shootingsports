package za.co.shootingsports.ui.find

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
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Explore
import androidx.compose.material.icons.outlined.NavigateNext
import androidx.compose.material.icons.outlined.Place
import androidx.compose.material.icons.outlined.Storefront
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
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
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import com.google.android.gms.maps.model.CameraPosition
import com.google.android.gms.maps.model.LatLng
import com.google.maps.android.compose.GoogleMap
import com.google.maps.android.compose.MapProperties
import com.google.maps.android.compose.Marker
import com.google.maps.android.compose.MarkerState
import com.google.maps.android.compose.rememberCameraPositionState
import za.co.shootingsports.R
import za.co.shootingsports.data.dto.MapPayloadDto
import za.co.shootingsports.data.dto.OrganisationDto
import za.co.shootingsports.data.dto.ProviderDto
import za.co.shootingsports.data.dto.VenueDto
import za.co.shootingsports.domain.ProviderCategories
import za.co.shootingsports.domain.Provinces
import za.co.shootingsports.ui.components.BrandFilterChip
import za.co.shootingsports.ui.components.EmptyState
import za.co.shootingsports.ui.components.ErrorRow
import za.co.shootingsports.ui.components.GhostButton
import za.co.shootingsports.ui.components.HeroBand
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.theme.Forest
import za.co.shootingsports.ui.theme.OnForest
import kotlinx.coroutines.launch

/**
 * M4 — Find.
 *
 * Mode chip strip under the HeroBand (Events / Clubs / Ranges / Shops).
 *
 *   • Events  — Google Maps with pins pulled from `/api/v1/map`. A pin
 *               tap hands off to Calendar filtered by that venue.
 *   • Clubs / Ranges / Shops — vertical list of rows backed by
 *               `/organisations`, `/venues`, `/providers`. Each row
 *               opens its page on the website via Custom Tabs.
 *
 * A province filter sheet applies to the three list modes. Events
 * mode renders all pins regardless (the map is a national overview).
 */
@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
fun FindScreen(
    onOpenCalendarForVenue: (slug: String, name: String, province: String?) -> Unit,
    onOpenClub: (slug: String) -> Unit,
    onOpenRange: (slug: String) -> Unit,
    onOpenSupplier: (slug: String) -> Unit,
    vm: FindViewModel = viewModel(factory = FindViewModel.FACTORY)
) {
    val state by vm.state.collectAsStateWithLifecycle()
    var provinceSheetOpen by remember { mutableStateOf(false) }
    val sheetState = rememberModalBottomSheetState()
    val scope = rememberCoroutineScope()

    Column(modifier = Modifier.fillMaxSize()) {
        HeroBand(
            eyebrow = "Discover",
            title = "Find",
            heroImageRes = R.drawable.hero_search
        )

        ModeStrip(
            selected = state.mode,
            onSelect = vm::selectMode,
            showProvinceFilter = state.mode != FindMode.EVENTS,
            activeProvince = state.province,
            onOpenProvincePicker = { provinceSheetOpen = true },
            onClearProvince = { vm.setProvince(null) }
        )

        // Shops-only category chip strip (gunsmith / dealer / ammo / …).
        // Rendered below the mode strip and above the list so it
        // doesn't shift the mode row around when the user switches
        // to Clubs or Ranges.
        if (state.mode == FindMode.SHOPS) {
            CategoryStrip(
                activeSlug = state.shopCategory,
                onPick = vm::setShopCategory
            )
        }

        Box(modifier = Modifier.fillMaxSize()) {
            when {
                state.loading -> LoadingIndicator("Loading ${state.mode.label.lowercase()}")
                state.error != null -> ErrorRow(
                    "Couldn't load ${state.mode.label.lowercase()}. Pull to retry.",
                    modifier = Modifier.padding(16.dp)
                )
                else -> when (state.mode) {
                    FindMode.EVENTS -> EventsMap(payload = state.events, onPin = onOpenCalendarForVenue)
                    FindMode.CLUBS -> ClubsList(items = state.clubs, onOpen = { onOpenClub(it.slug) })
                    FindMode.RANGES -> RangesList(items = state.ranges, onOpen = { onOpenRange(it.slug) })
                    FindMode.SHOPS -> ShopsList(items = state.shops, onOpen = { onOpenSupplier(it.slug) })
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
                    .padding(20.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Text("Filter by province", style = MaterialTheme.typography.titleMedium)
                FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    BrandFilterChip(
                        label = "Any province",
                        selected = state.province == null,
                        onClick = {
                            vm.setProvince(null)
                            scope.launch { sheetState.hide() }.invokeOnCompletion {
                                provinceSheetOpen = false
                            }
                        }
                    )
                    Provinces.ALL.forEach { p ->
                        BrandFilterChip(
                            label = p.name,
                            selected = state.province == p.slug,
                            onClick = {
                                vm.setProvince(if (state.province == p.slug) null else p.slug)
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
private fun ModeStrip(
    selected: FindMode,
    onSelect: (FindMode) -> Unit,
    showProvinceFilter: Boolean,
    activeProvince: String?,
    onOpenProvincePicker: () -> Unit,
    onClearProvince: () -> Unit
) {
    val scroll = rememberScrollState()
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.surface)
            .horizontalScroll(scroll)
            .padding(horizontal = 12.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(8.dp)
    ) {
        FindMode.entries.forEach { mode ->
            BrandFilterChip(
                label = mode.label,
                selected = selected == mode,
                onClick = { onSelect(mode) }
            )
        }
        if (showProvinceFilter) {
            Spacer(Modifier.width(8.dp))
            BrandFilterChip(
                label = activeProvince?.let { Provinces.bySlug(it)?.short ?: it } ?: "Province",
                selected = activeProvince != null,
                onClick = if (activeProvince != null) onClearProvince else onOpenProvincePicker,
                removable = activeProvince != null
            )
        }
    }
    HorizontalDivider(color = MaterialTheme.colorScheme.outline)
}

@Composable
private fun CategoryStrip(
    activeSlug: String?,
    onPick: (String?) -> Unit
) {
    val scroll = rememberScrollState()
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.surface)
            .horizontalScroll(scroll)
            .padding(horizontal = 12.dp, vertical = 8.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(8.dp)
    ) {
        BrandFilterChip(
            label = "All",
            selected = activeSlug == null,
            onClick = { onPick(null) }
        )
        ProviderCategories.ALL.forEach { category ->
            BrandFilterChip(
                label = category.label,
                selected = activeSlug == category.slug,
                onClick = { onPick(if (activeSlug == category.slug) null else category.slug) },
                accessibilityLabel = "${category.label} suppliers"
            )
        }
    }
    HorizontalDivider(color = MaterialTheme.colorScheme.outline)
}

/* --------------- Events / Google Maps --------------- */

private val SOUTH_AFRICA = LatLng(-29.0, 25.0)

@Composable
private fun EventsMap(
    payload: MapPayloadDto?,
    onPin: (slug: String, name: String, province: String?) -> Unit
) {
    if (payload == null) {
        EmptyState(icon = Icons.Outlined.Explore, message = "Map not loaded yet. Pull to refresh.")
        return
    }
    val cameraState = rememberCameraPositionState {
        position = CameraPosition.fromLatLngZoom(SOUTH_AFRICA, 5.5f)
    }
    Box(modifier = Modifier.fillMaxSize()) {
        GoogleMap(
            modifier = Modifier.fillMaxSize(),
            cameraPositionState = cameraState,
            properties = MapProperties(isTrafficEnabled = false)
        ) {
            payload.pins.forEach { pin ->
                Marker(
                    state = MarkerState(position = LatLng(pin.lat, pin.lng)),
                    title = pin.name,
                    snippet = "${pin.count} upcoming · tap to open",
                    onInfoWindowClick = { onPin(pin.slug, pin.name, pin.provinceSlug) }
                )
            }
        }

        Box(
            modifier = Modifier
                .align(Alignment.BottomCenter)
                .fillMaxWidth()
                .background(Forest)
                .padding(vertical = 10.dp, horizontal = 16.dp)
        ) {
            Text(
                "${payload.totalMatches} upcoming ${if (payload.totalMatches == 1) "match" else "matches"} " +
                    "at ${payload.pins.size} pinned ${if (payload.pins.size == 1) "range" else "ranges"}",
                style = MaterialTheme.typography.labelMedium,
                color = OnForest,
                modifier = Modifier.fillMaxWidth(),
                textAlign = androidx.compose.ui.text.style.TextAlign.Center
            )
        }
    }
}

/* --------------- Clubs / Ranges / Shops list --------------- */

@Composable
private fun ClubsList(items: List<OrganisationDto>, onOpen: (OrganisationDto) -> Unit) {
    if (items.isEmpty()) {
        EmptyState(icon = Icons.Outlined.NavigateNext, message = "No clubs match your filter. Clear the filter to see all.")
        return
    }
    LazyColumn(modifier = Modifier.fillMaxSize(), contentPadding = PaddingValues(vertical = 8.dp)) {
        items(items, key = { it.id }) { club ->
            DirectoryRow(
                title = club.name,
                subtitle = listOfNotNull(club.town, club.province).joinToString(" · ").ifBlank { club.type ?: "Club" },
                badge = if (club.visitorsWelcome == true) "VISITORS" else null,
                onClick = { onOpen(club) }
            )
        }
    }
}

@Composable
private fun RangesList(items: List<VenueDto>, onOpen: (VenueDto) -> Unit) {
    if (items.isEmpty()) {
        EmptyState(icon = Icons.Outlined.Place, message = "No ranges match your filter. Clear the filter to see all.")
        return
    }
    LazyColumn(modifier = Modifier.fillMaxSize(), contentPadding = PaddingValues(vertical = 8.dp)) {
        items(items, key = { it.id }) { venue ->
            DirectoryRow(
                title = venue.name,
                subtitle = listOfNotNull(venue.town, venue.province).joinToString(" · "),
                badge = venue.upcomingCount.takeIf { it > 0 }?.let { "$it UPCOMING" },
                onClick = { onOpen(venue) }
            )
        }
    }
}

@Composable
private fun ShopsList(items: List<ProviderDto>, onOpen: (ProviderDto) -> Unit) {
    if (items.isEmpty()) {
        EmptyState(icon = Icons.Outlined.Storefront, message = "No shops match your filter. Clear the filter to see all.")
        return
    }
    LazyColumn(modifier = Modifier.fillMaxSize(), contentPadding = PaddingValues(vertical = 8.dp)) {
        items(items, key = { it.id }) { shop ->
            DirectoryRow(
                title = shop.name,
                subtitle = listOfNotNull(shop.categoryLabel, shop.town, shop.province).joinToString(" · "),
                badge = null,
                onClick = { onOpen(shop) }
            )
        }
    }
}

@Composable
private fun DirectoryRow(
    title: String,
    subtitle: String,
    badge: String?,
    onClick: () -> Unit
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(horizontal = 16.dp, vertical = 14.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Column(modifier = Modifier.weight(1f)) {
            Text(title, style = MaterialTheme.typography.titleMedium, color = MaterialTheme.colorScheme.onSurface, maxLines = 2, overflow = TextOverflow.Ellipsis)
            if (subtitle.isNotBlank()) {
                Text(subtitle, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1, overflow = TextOverflow.Ellipsis)
            }
        }
        if (badge != null) {
            Spacer(Modifier.width(10.dp))
            Box(
                modifier = Modifier
                    .background(MaterialTheme.colorScheme.secondaryContainer, RoundedCornerShape(999.dp))
                    .padding(horizontal = 8.dp, vertical = 4.dp)
            ) {
                Text(badge, style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.secondary)
            }
        }
        Spacer(Modifier.width(8.dp))
        Icon(
            Icons.Outlined.NavigateNext,
            null,
            tint = MaterialTheme.colorScheme.secondary,
            modifier = Modifier.size(20.dp)
        )
    }
    HorizontalDivider(color = MaterialTheme.colorScheme.outline)
}
