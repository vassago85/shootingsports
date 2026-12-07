package com.shootingsports.android.ui.components

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.unit.dp
import com.shootingsports.android.ui.theme.Ink
import com.shootingsports.android.ui.theme.Lime
import com.shootingsports.android.ui.theme.ShootingSportsShapes

/**
 * Brand button set.
 *
 *   • [PrimaryButton]  — lime filled rectangle, Saira caps label.
 *                        The call-to-action on Login and Save match.
 *   • [GhostButton]    — hair-rule outlined button. Used for the
 *                        secondary actions (Try again, Log out,
 *                        Directions, Share) and the "See all →" links.
 *   • [LinkText]       — plain tappable text (Forgot password, etc.).
 *
 * All sizes meet the 44dp minimum tap target (BUILD_SPEC accessibility
 * requirement).
 */
@Composable
fun PrimaryButton(
    label: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    loading: Boolean = false
) {
    Button(
        onClick = onClick,
        modifier = modifier
            .fillMaxWidth()
            .heightIn(min = 48.dp),
        enabled = enabled && !loading,
        shape = ShootingSportsShapes.small,
        colors = ButtonDefaults.buttonColors(
            containerColor = Lime,
            contentColor = Ink,
            disabledContainerColor = Lime.copy(alpha = 0.5f),
            disabledContentColor = Ink.copy(alpha = 0.5f)
        )
    ) {
        AnimatedVisibility(loading) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(
                    strokeWidth = 2.dp,
                    color = Ink,
                    modifier = Modifier.size(16.dp)
                )
                Spacer(Modifier.width(10.dp))
            }
        }
        Text(label.uppercase(), style = MaterialTheme.typography.labelLarge)
    }
}

@Composable
fun GhostButton(
    label: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    compact: Boolean = false,
    leadingIcon: ImageVector? = null,
    trailingIcon: ImageVector? = null
) {
    OutlinedButton(
        onClick = onClick,
        modifier = modifier
            .heightIn(min = if (compact) 36.dp else 44.dp),
        enabled = enabled,
        shape = ShootingSportsShapes.small,
        colors = ButtonDefaults.outlinedButtonColors(
            contentColor = MaterialTheme.colorScheme.secondary
        )
    ) {
        if (leadingIcon != null) {
            Icon(leadingIcon, contentDescription = null, modifier = Modifier.size(16.dp))
            Spacer(Modifier.width(6.dp))
        }
        Text(label, style = MaterialTheme.typography.labelLarge)
        if (trailingIcon != null) {
            Spacer(Modifier.width(6.dp))
            Icon(trailingIcon, contentDescription = null, modifier = Modifier.size(16.dp))
        }
    }
}

@Composable
fun LinkText(
    label: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true
) {
    TextButton(
        onClick = onClick,
        modifier = modifier.heightIn(min = 44.dp),
        enabled = enabled,
        contentPadding = androidx.compose.foundation.layout.PaddingValues(horizontal = 12.dp, vertical = 8.dp)
    ) {
        Text(
            label,
            style = MaterialTheme.typography.titleSmall,
            color = MaterialTheme.colorScheme.secondary
        )
    }
}

/** Centre-aligned horizontal action strip (used on match detail). */
@Composable
fun ActionRow(modifier: Modifier = Modifier, content: @Composable () -> Unit) {
    Row(
        modifier = modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(10.dp),
        verticalAlignment = Alignment.CenterVertically
    ) { content() }
}
