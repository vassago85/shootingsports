package com.shootingsports.android.ui.components

import androidx.annotation.DrawableRes
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.alpha
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.unit.dp
import com.shootingsports.android.ui.theme.Forest
import com.shootingsports.android.ui.theme.Lime
import com.shootingsports.android.ui.theme.OnForest
import com.shootingsports.android.ui.theme.OnForestMuted

/**
 * Forest HeroBand — mono eyebrow + Saira H1 title + optional pill
 * (right-aligned) and subtitle lines beneath. Repeated on every root
 * tab per BUILD_SPEC §3.1; also used by match detail.
 *
 * The band paints under the status bar via [statusBarsPadding] so the
 * forest colour extends behind the system chrome on edge-to-edge
 * builds. An optional [heroImageRes] drops a page-hero JPEG into the
 * background at 18% opacity, matching the website's hero treatment.
 */
@Composable
fun HeroBand(
    eyebrow: String,
    title: String,
    modifier: Modifier = Modifier,
    @DrawableRes heroImageRes: Int? = null,
    subtitle: String? = null,
    trailing: (@Composable () -> Unit)? = null
) {
    Box(
        modifier = modifier
            .fillMaxWidth()
            .background(Forest)
    ) {
        if (heroImageRes != null) {
            Image(
                painter = painterResource(heroImageRes),
                contentDescription = null,
                contentScale = ContentScale.Crop,
                modifier = Modifier
                    .matchParentSize()
                    .alpha(0.18f)
            )
            // Darken the lower band so text contrast stays above 4.5:1
            // even over the lightest page heroes (home.jpg).
            Box(
                modifier = Modifier
                    .matchParentSize()
                    .background(
                        Brush.verticalGradient(
                            0f to Forest.copy(alpha = 0.55f),
                            1f to Forest.copy(alpha = 0.95f)
                        )
                    )
            )
        }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .statusBarsPadding()
                .padding(start = 20.dp, end = 20.dp, top = 20.dp, bottom = 24.dp),
            verticalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            androidx.compose.foundation.layout.Row(
                verticalAlignment = Alignment.CenterVertically,
                modifier = Modifier.fillMaxWidth()
            ) {
                Text(
                    text = eyebrow.uppercase(),
                    style = MaterialTheme.typography.labelMedium,
                    color = Lime,
                    modifier = Modifier.weight(1f)
                )
                if (trailing != null) {
                    trailing()
                }
            }
            Text(
                text = title.uppercase(),
                style = MaterialTheme.typography.displayMedium,
                color = OnForest
            )
            if (!subtitle.isNullOrBlank()) {
                Spacer(Modifier.height(2.dp))
                Text(
                    text = subtitle,
                    style = MaterialTheme.typography.labelSmall,
                    color = OnForestMuted
                )
            }
        }
    }
}
