package za.co.shootingsports.ui.supplier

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
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Call
import androidx.compose.material.icons.outlined.Directions
import androidx.compose.material.icons.outlined.Email
import androidx.compose.material.icons.outlined.Language
import androidx.compose.material.icons.outlined.OpenInNew
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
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
import za.co.shootingsports.data.dto.ProviderDetailDto
import za.co.shootingsports.ui.components.DetailHero
import za.co.shootingsports.ui.components.GhostButton
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.components.MetaText
import za.co.shootingsports.ui.components.MonoChip
import za.co.shootingsports.ui.components.SectionTitle
import za.co.shootingsports.ui.util.openEmail
import za.co.shootingsports.ui.util.openMaps
import za.co.shootingsports.ui.util.openPhoneDial
import za.co.shootingsports.ui.util.openUrl

/**
 * Native Supplier detail — replaces the Custom Tab fallback that
 * used to open the shop's website when a Shops row was tapped on
 * Find.
 *
 * Renders the forest DetailHero (logo circle + eyebrow + name + town
 * meta), a tagline block, an action grid (Call / WhatsApp / Email /
 * Website / Directions — only those the supplier actually filled in),
 * the primary + secondary category chips, and the long description.
 * The website link stays as a secondary GhostButton at the bottom
 * so advanced users can still jump to the full web page.
 */
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun SupplierDetailScreen(
    slug: String,
    onBack: () -> Unit,
    vm: SupplierDetailViewModel = viewModel(factory = SupplierDetailViewModel.Factory(slug))
) {
    val state by vm.state.collectAsStateWithLifecycle()
    val context = LocalContext.current

    when {
        state.loading -> LoadingIndicator("Loading supplier")
        state.detail == null -> ErrorState(
            message = state.error ?: "Couldn't load this supplier.",
            onBack = onBack,
            onRetry = vm::refresh
        )
        else -> {
            val detail = state.detail!!
            LazyColumn(
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(bottom = 32.dp)
            ) {
                item {
                    DetailHero(
                        eyebrow = detail.categoryLabel ?: "Supplier",
                        title = detail.name,
                        subtitle = listOfNotNull(detail.town, detail.province)
                            .joinToString(" · ")
                            .ifBlank { null },
                        logoUrl = detail.logoUrl,
                        initials = detail.initials,
                        onBack = onBack
                    )
                }

                if (!detail.tagline.isNullOrBlank()) {
                    item {
                        Text(
                            detail.tagline,
                            style = MaterialTheme.typography.titleMedium,
                            color = MaterialTheme.colorScheme.onSurface,
                            modifier = Modifier.padding(start = 16.dp, end = 16.dp, top = 16.dp)
                        )
                    }
                }

                if (detail.lat != null && detail.lng != null) {
                    item { SupplierMap(detail = detail) }
                }

                item {
                    ActionGrid(detail = detail, context = LocalContext.current)
                }

                if (detail.primaryCategories.isNotEmpty() || detail.serviceCategories.isNotEmpty()) {
                    item {
                        SectionTitle(
                            text = "Offering",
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
                            detail.primaryCategories.forEach { MonoChip(it.label) }
                            detail.serviceCategories.forEach { MonoChip(it.label) }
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

/**
 * Static Google Map pin for the supplier's shop/workshop location.
 * Gestures are locked so a swipe inside the detail page always scrolls
 * the LazyColumn instead of fighting with map panning. Tap-through
 * happens via the "Directions" button in [ActionGrid].
 */
@Composable
private fun SupplierMap(detail: ProviderDetailDto) {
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
private fun ActionGrid(detail: ProviderDetailDto, context: android.content.Context) {
    val anyAction = !detail.phone.isNullOrBlank() ||
        !detail.email.isNullOrBlank() ||
        !detail.websiteUrl.isNullOrBlank() ||
        (detail.lat != null && detail.lng != null)

    if (!anyAction) {
        Spacer(Modifier.height(12.dp))
        return
    }

    Column(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 16.dp, vertical = 16.dp),
        verticalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        detail.phone?.takeIf { it.isNotBlank() }?.let { phone ->
            GhostButton(
                label = "Call $phone",
                onClick = { openPhoneDial(context, phone) },
                leadingIcon = Icons.Outlined.Call,
                modifier = Modifier.fillMaxWidth()
            )
        }
        detail.email?.takeIf { it.isNotBlank() }?.let { email ->
            GhostButton(
                label = "Email $email",
                onClick = { openEmail(context, email, subject = "Enquiry: ${detail.name}") },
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
        if (detail.lat != null && detail.lng != null) {
            GhostButton(
                label = "Directions to ${detail.name}",
                onClick = {
                    openMaps(
                        context = context,
                        lat = detail.lat,
                        lng = detail.lng,
                        label = detail.name,
                        address = null
                    )
                },
                leadingIcon = Icons.Outlined.Directions,
                modifier = Modifier.fillMaxWidth()
            )
        }
        if (detail.town != null || detail.province != null) {
            MetaText(
                listOfNotNull(detail.town, detail.province).joinToString(" · "),
                modifier = Modifier.padding(top = 4.dp)
            )
        }
    }
}

@Composable
private fun ErrorState(message: String, onBack: () -> Unit, onRetry: () -> Unit) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(24.dp),
        verticalArrangement = Arrangement.Center,
        horizontalAlignment = androidx.compose.ui.Alignment.CenterHorizontally
    ) {
        Text(
            message,
            style = MaterialTheme.typography.bodyLarge,
            color = MaterialTheme.colorScheme.onSurface
        )
        Spacer(Modifier.height(12.dp))
        GhostButton(label = "Try again", onClick = onRetry)
        Spacer(Modifier.height(8.dp))
        GhostButton(label = "Back", onClick = onBack)
    }
}
