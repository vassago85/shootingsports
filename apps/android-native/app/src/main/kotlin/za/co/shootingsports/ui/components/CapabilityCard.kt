package za.co.shootingsports.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.OpenInNew
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import za.co.shootingsports.data.dto.CapabilityCardDto

/**
 * Single capability card on the Me > Manage hub. Shown only when the
 * backend reports `has_desk_access=true`, one card per kind
 * (club / shop / range / media). The primary action opens an in-app
 * browser tab (handled by the caller via Custom Tabs).
 */
@Composable
fun CapabilityCard(
    card: CapabilityCardDto,
    onPressAction: (url: String) -> Unit,
    modifier: Modifier = Modifier
) {
    Column(
        modifier = modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.surface, RoundedCornerShape(14.dp))
            .border(1.dp, MaterialTheme.colorScheme.outline, RoundedCornerShape(14.dp))
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        Eyebrow(card.kind)
        Text(
            card.title,
            style = MaterialTheme.typography.titleMedium,
            color = MaterialTheme.colorScheme.onSurface
        )
        Text(
            card.summary,
            style = MaterialTheme.typography.bodyMedium,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )

        if (card.items.isNotEmpty()) {
            Spacer(Modifier.height(2.dp))
            Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                card.items.take(3).forEach { item ->
                    Text(
                        "• ${item.name}",
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
        }

        GhostButton(
            label = card.primaryAction.label,
            onClick = { onPressAction(card.primaryAction.url) },
            modifier = Modifier.fillMaxWidth(),
            trailingIcon = Icons.Outlined.OpenInNew
        )
    }
}
