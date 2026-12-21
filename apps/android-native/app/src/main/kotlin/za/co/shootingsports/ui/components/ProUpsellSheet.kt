package za.co.shootingsports.ui.components

import androidx.compose.foundation.background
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
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.CalendarMonth
import androidx.compose.material.icons.outlined.Notifications
import androidx.compose.material.icons.outlined.WorkspacePremium
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.rememberModalBottomSheetState
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.unit.dp
import za.co.shootingsports.ui.theme.Forest
import za.co.shootingsports.ui.theme.Lime
import za.co.shootingsports.ui.theme.OnForest

/**
 * Pro upsell sheet used across the app wherever a shooter taps a
 * Pro-only feature (Save to phone calendar, follow a sport, saved-match
 * cap). Matches the iOS `ProUpsellSheet` so the two apps feel the same.
 *
 * Three benefit rows kept short and benefit-led, not feature-led.
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProUpsellSheet(
    headline: String = "Go Pro to save matches to your calendar",
    onSeePro: () -> Unit,
    onDismiss: () -> Unit
) {
    val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
    ModalBottomSheet(
        onDismissRequest = onDismiss,
        sheetState = sheetState,
        containerColor = MaterialTheme.colorScheme.surface
    ) {
        Column(modifier = Modifier.fillMaxWidth()) {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(160.dp)
                    .background(Forest)
                    .padding(horizontal = 20.dp, vertical = 16.dp),
                contentAlignment = Alignment.CenterStart
            ) {
                Column {
                    Text(
                        "PRO SHOOTER".uppercase(),
                        style = MaterialTheme.typography.labelMedium,
                        color = Lime
                    )
                    Spacer(Modifier.height(6.dp))
                    Text(
                        headline,
                        style = MaterialTheme.typography.headlineSmall,
                        color = OnForest
                    )
                }
            }
            Column(
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 20.dp),
                verticalArrangement = Arrangement.spacedBy(16.dp)
            ) {
                BenefitRow(
                    icon = Icons.Outlined.CalendarMonth,
                    title = "Sync matches to your phone calendar",
                    detail = "One tap and the match sits beside work, family and training."
                )
                BenefitRow(
                    icon = Icons.Outlined.Notifications,
                    title = "Follow clubs, ranges and sports",
                    detail = "Get a nudge when new matches land or details change."
                )
                BenefitRow(
                    icon = Icons.Outlined.WorkspacePremium,
                    title = "Unlimited saves and attendance log",
                    detail = "Track every shoot of your season, not just the next three."
                )
                Spacer(Modifier.height(4.dp))
                PrimaryButton(
                    label = "See Pro",
                    onClick = onSeePro,
                    modifier = Modifier.fillMaxWidth()
                )
                TextButton(
                    onClick = onDismiss,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text("Not now", color = MaterialTheme.colorScheme.secondary)
                }
            }
        }
    }
}

@Composable
private fun BenefitRow(icon: ImageVector, title: String, detail: String) {
    Row(verticalAlignment = Alignment.Top) {
        Box(
            modifier = Modifier
                .size(36.dp)
                .background(Forest.copy(alpha = 0.08f), RoundedCornerShape(10.dp)),
            contentAlignment = Alignment.Center
        ) {
            Icon(icon, contentDescription = null, tint = Forest)
        }
        Spacer(Modifier.width(12.dp))
        Column(modifier = Modifier.fillMaxWidth()) {
            Text(
                title,
                style = MaterialTheme.typography.titleSmall,
                color = MaterialTheme.colorScheme.onSurface
            )
            Spacer(Modifier.height(2.dp))
            Text(
                detail,
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

@Suppress("UnusedPrivateMember")
private val previewPlaceholder = Color.Transparent
