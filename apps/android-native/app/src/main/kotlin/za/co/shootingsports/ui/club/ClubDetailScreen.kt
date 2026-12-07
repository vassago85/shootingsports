package za.co.shootingsports.ui.club

import androidx.compose.foundation.layout.Arrangement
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
import androidx.compose.material.icons.outlined.Email
import androidx.compose.material.icons.outlined.Facebook
import androidx.compose.material.icons.outlined.Language
import androidx.compose.material.icons.outlined.Chat
import androidx.compose.material.icons.outlined.OpenInNew
import androidx.compose.material.icons.outlined.PhotoCamera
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
import za.co.shootingsports.data.dto.OrganisationDetailDto
import za.co.shootingsports.ui.components.DetailHero
import za.co.shootingsports.ui.components.GhostButton
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.components.MetaText
import za.co.shootingsports.ui.components.MonoChip
import za.co.shootingsports.ui.components.SectionTitle
import za.co.shootingsports.ui.util.openEmail
import za.co.shootingsports.ui.util.openPhoneDial
import za.co.shootingsports.ui.util.openUrl
import za.co.shootingsports.ui.util.openWhatsApp

/**
 * Native Club / federation / association detail. Mirrors the website
 * `clubs.show` page but with contact actions wired to the system
 * dialer / mail / WhatsApp intents so a shooter can reach the club
 * secretary in two taps.
 *
 * Phones and emails flagged `private_contact` on the admin desk come
 * back as null from the API; this screen just doesn't render those
 * buttons in that case (BUILD_SPEC §5.4 — never surface a contact the
 * club asked to keep private).
 */
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun ClubDetailScreen(
    slug: String,
    onBack: () -> Unit,
    vm: ClubDetailViewModel = viewModel(factory = ClubDetailViewModel.Factory(slug))
) {
    val state by vm.state.collectAsStateWithLifecycle()
    val context = LocalContext.current

    when {
        state.loading -> LoadingIndicator("Loading club")
        state.detail == null -> Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(24.dp),
            verticalArrangement = Arrangement.Center,
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Text(
                state.error ?: "Couldn't load this club.",
                style = MaterialTheme.typography.bodyLarge
            )
            Spacer(Modifier.height(12.dp))
            GhostButton(label = "Try again", onClick = vm::refresh)
            Spacer(Modifier.height(8.dp))
            GhostButton(label = "Back", onClick = onBack)
        }
        else -> {
            val detail = state.detail!!
            val subtitleParts = listOfNotNull(
                detail.typeLabel,
                detail.town,
                detail.province
            )
            LazyColumn(
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(bottom = 32.dp)
            ) {
                item {
                    DetailHero(
                        eyebrow = detail.typeLabel ?: "Club",
                        title = detail.name,
                        subtitle = subtitleParts.joinToString(" · ").ifBlank { null },
                        badge = if (detail.visitorsWelcome == true) "VISITORS" else null,
                        logoUrl = detail.logoUrl,
                        initials = clubInitials(detail),
                        onBack = onBack
                    )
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
private fun ActionGrid(detail: OrganisationDetailDto, context: android.content.Context) {
    val hasAnything = !detail.phone.isNullOrBlank() ||
        !detail.email.isNullOrBlank() ||
        !detail.websiteUrl.isNullOrBlank() ||
        !detail.whatsappUrl.isNullOrBlank() ||
        !detail.facebookUrl.isNullOrBlank() ||
        !detail.instagramUrl.isNullOrBlank()

    if (!hasAnything && !detail.privateContact) {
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
        detail.whatsappUrl?.takeIf { it.isNotBlank() }?.let { wa ->
            GhostButton(
                label = "WhatsApp",
                onClick = { openWhatsApp(context, wa) },
                leadingIcon = Icons.Outlined.Chat,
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
        detail.facebookUrl?.takeIf { it.isNotBlank() }?.let { fb ->
            GhostButton(
                label = "Facebook",
                onClick = { openUrl(context, fb) },
                leadingIcon = Icons.Outlined.Facebook,
                trailingIcon = Icons.Outlined.OpenInNew,
                modifier = Modifier.fillMaxWidth()
            )
        }
        detail.instagramUrl?.takeIf { it.isNotBlank() }?.let { ig ->
            GhostButton(
                label = "Instagram",
                onClick = { openUrl(context, ig) },
                leadingIcon = Icons.Outlined.PhotoCamera,
                trailingIcon = Icons.Outlined.OpenInNew,
                modifier = Modifier.fillMaxWidth()
            )
        }

        if (detail.privateContact && detail.phone.isNullOrBlank() && detail.email.isNullOrBlank()) {
            MetaText(
                "This club keeps its contact details private. Open the website to send a message.",
                modifier = Modifier.padding(top = 4.dp)
            )
        }
    }
}

private fun clubInitials(detail: OrganisationDetailDto): String {
    val source = detail.shortName?.takeIf { it.isNotBlank() } ?: detail.name
    return source
        .split(Regex("\\s+"))
        .filter { it.isNotBlank() }
        .take(2)
        .joinToString("") { it.first().uppercaseChar().toString() }
}
