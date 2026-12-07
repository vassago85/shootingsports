package com.shootingsports.android.ui.common

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp

import com.shootingsports.android.ui.theme.Forest
import com.shootingsports.android.ui.theme.Lime
import com.shootingsports.android.ui.theme.OnForest
import com.shootingsports.android.ui.theme.Page

/**
 * Minimal forest-hero + body-copy scaffold used by the per-tab
 * placeholders until each screen (M2/M3/M4/M5) is implemented.
 *
 * This is **not** the final HeroBand component — that lives in a
 * `ui/components/HeroBand.kt` once the first real screen lands. Keep
 * this file around only as long as it is referenced.
 */
@Composable
fun ScreenPlaceholder(
    eyebrow: String,
    title: String,
    body: String
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(Page)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .background(Forest)
                .statusBarsPadding()
                .padding(horizontal = 20.dp, vertical = 24.dp),
            verticalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            Text(
                text = eyebrow.uppercase(),
                style = MaterialTheme.typography.labelMedium,
                color = Lime
            )
            Text(
                text = title.uppercase(),
                style = MaterialTheme.typography.displayMedium,
                color = OnForest
            )
        }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(20.dp),
            verticalArrangement = Arrangement.Center,
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Text(
                text = body,
                style = MaterialTheme.typography.bodyLarge,
                color = MaterialTheme.colorScheme.onBackground
            )
        }
    }
}
