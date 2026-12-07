package com.shootingsports.android.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.shootingsports.android.data.dto.MeProfileDto
import com.shootingsports.android.ui.theme.ChipBorder
import com.shootingsports.android.ui.theme.Ink
import com.shootingsports.android.ui.theme.Lime
import com.shootingsports.android.ui.theme.OnForest

/**
 * Pill shown inside the Me HeroBand that tells the shooter which
 * plan they're on. Three visual states:
 *   • Free  — hair-rule outline, lime text on forest.
 *   • Trial — lime fill, ink text, label "TRIAL · {n}d LEFT".
 *   • Pro   — lime fill, ink text, label "PRO".
 */
@Composable
fun PlanPill(
    profile: MeProfileDto,
    modifier: Modifier = Modifier
) {
    val (label, filled) = planDescriptor(profile)
    val base = Modifier.background(
        color = if (filled) Lime else androidx.compose.ui.graphics.Color.Transparent,
        shape = RoundedCornerShape(999.dp)
    )
    val withBorder = if (filled) base else base.border(1.dp, ChipBorder, RoundedCornerShape(999.dp))
    androidx.compose.foundation.layout.Box(
        modifier = modifier
            .then(withBorder)
            .padding(horizontal = 10.dp, vertical = 4.dp)
    ) {
        Text(
            text = label,
            style = MaterialTheme.typography.labelMedium,
            color = if (filled) Ink else OnForest
        )
    }
}

private fun planDescriptor(profile: MeProfileDto): Pair<String, Boolean> {
    return when {
        profile.onTrial -> "TRIAL · ${profile.trialDaysRemaining}D LEFT" to true
        profile.isPro -> "PRO" to true
        else -> "FREE" to false
    }
}
