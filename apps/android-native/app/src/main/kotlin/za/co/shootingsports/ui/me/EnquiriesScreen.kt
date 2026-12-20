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
import androidx.compose.material.icons.outlined.Email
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
import za.co.shootingsports.data.dto.ManagedEnquiryDto
import za.co.shootingsports.data.net.ApiException
import za.co.shootingsports.ui.components.EmptyState
import za.co.shootingsports.ui.components.ErrorRow
import za.co.shootingsports.ui.components.GhostButton
import za.co.shootingsports.ui.components.LoadingIndicator
import za.co.shootingsports.ui.components.SectionTitle

@Composable
fun EnquiriesScreen(onBack: () -> Unit) {
    var enquiries by remember { mutableStateOf<List<ManagedEnquiryDto>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()

    fun reload() {
        scope.launch {
            loading = enquiries.isEmpty()
            error = null
            try {
                enquiries = ServiceLocator.me.managedEnquiries()
            } catch (e: ApiException) {
                error = e.message
            }
            loading = false
        }
    }

    LaunchedEffect(Unit) { reload() }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .statusBarsPadding()
    ) {
        IconButton(onClick = onBack) {
            Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "Back")
        }
        when {
            loading && enquiries.isEmpty() && error == null -> LoadingIndicator("Loading enquiries")
            else -> LazyColumn(
                contentPadding = PaddingValues(bottom = 32.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                item {
                    SectionTitle(text = "Enquiries", modifier = Modifier.padding(horizontal = 16.dp))
                    Text(
                        "Messages about the clubs, ranges, and shops you manage.",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp)
                    )
                }
                if (error != null) {
                    item { ErrorRow(error ?: "Couldn't load enquiries.", modifier = Modifier.padding(16.dp)) }
                }
                if (!loading && enquiries.isEmpty() && error == null) {
                    item { EmptyState(icon = Icons.Outlined.Email, message = "No enquiries yet.") }
                }
                items(enquiries, key = { it.id }) { enquiry ->
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 6.dp),
                        verticalArrangement = Arrangement.spacedBy(4.dp)
                    ) {
                        Text(enquiry.subject ?: "Enquiry", style = MaterialTheme.typography.titleMedium)
                        Text(
                            listOfNotNull(enquiry.fromName, enquiry.fromEmail).joinToString(" · "),
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        enquiry.preview?.let { Text(it, style = MaterialTheme.typography.bodyMedium) }
                        if (enquiry.readAt == null) {
                            GhostButton(
                                label = "Mark read",
                                onClick = {
                                    scope.launch {
                                        try {
                                            ServiceLocator.me.markEnquiryRead(enquiry.id)
                                            enquiries = ServiceLocator.me.managedEnquiries()
                                            error = null
                                        } catch (e: ApiException) {
                                            error = e.message
                                        }
                                    }
                                }
                            )
                        } else {
                            Text("Read", style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                    }
                }
            }
        }
    }
}
