package com.shootingsports.android.ui.components

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Close
import androidx.compose.material3.FilterChip
import androidx.compose.material3.FilterChipDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.role
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import com.shootingsports.android.ui.theme.ChipBorder
import com.shootingsports.android.ui.theme.Forest
import com.shootingsports.android.ui.theme.Ink
import com.shootingsports.android.ui.theme.OnForest

/**
 * Pill chip used for the Calendar filter row and the Find mode strip.
 *
 * - Resting: card background + hair-rule border.
 * - Selected: forest fill + white glyph/label (matches the Calendar
 *   sticky filter chip in BUILD_SPEC §3.1).
 * - Removable: selected chip gains a × affordance on the trailing side
 *   so the user can dismiss the filter without re-opening the sheet.
 *
 * The label is a short string; the chip grows horizontally to fit.
 * Material 3's `FilterChip` gives us the right padding + 32dp height;
 * `heightIn(44.dp)` on the parent Row is what reaches the 44pt tap
 * target when they're arranged horizontally.
 */
@Composable
fun BrandFilterChip(
    label: String,
    selected: Boolean,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    removable: Boolean = false,
    accessibilityLabel: String? = null
) {
    FilterChip(
        selected = selected,
        onClick = onClick,
        modifier = modifier
            .heightIn(min = 36.dp)
            .semantics {
                role = Role.Button
                if (accessibilityLabel != null) contentDescription = accessibilityLabel
            },
        label = {
            Row(verticalAlignment = androidx.compose.ui.Alignment.CenterVertically) {
                Text(label, style = MaterialTheme.typography.titleSmall)
                if (removable && selected) {
                    Spacer(Modifier.width(6.dp))
                    Icon(
                        Icons.Outlined.Close,
                        contentDescription = null,
                        modifier = Modifier.size(14.dp)
                    )
                }
            }
        },
        shape = RoundedCornerShape(999.dp),
        colors = FilterChipDefaults.filterChipColors(
            containerColor = MaterialTheme.colorScheme.surface,
            labelColor = Ink,
            selectedContainerColor = Forest,
            selectedLabelColor = OnForest,
            selectedLeadingIconColor = OnForest,
            selectedTrailingIconColor = OnForest
        ),
        border = FilterChipDefaults.filterChipBorder(
            enabled = true,
            selected = selected,
            borderColor = ChipBorder,
            selectedBorderColor = Forest,
            borderWidth = 1.dp,
            selectedBorderWidth = 1.dp
        )
    )
}

/**
 * Exposes an unselectable chip that behaves as a one-way removal
 * affordance (a currently applied filter). Styled the same as
 * [BrandFilterChip] in its selected state so it reads as "this is on".
 */
@Composable
fun RemovableChip(
    label: String,
    onRemove: () -> Unit,
    modifier: Modifier = Modifier,
    accessibilityLabel: String? = null
) {
    BrandFilterChip(
        label = label,
        selected = true,
        onClick = onRemove,
        modifier = modifier,
        removable = true,
        accessibilityLabel = accessibilityLabel ?: "Clear $label filter"
    )
}

/** An outlined chip with no selection state — used for the mono tag strips. */
@Composable
fun MonoChip(label: String, modifier: Modifier = Modifier) {
    androidx.compose.material3.SuggestionChip(
        onClick = {},
        modifier = modifier,
        label = { Text(label, style = MaterialTheme.typography.labelSmall) },
        shape = RoundedCornerShape(999.dp),
        border = BorderStroke(1.dp, ChipBorder)
    )
}
