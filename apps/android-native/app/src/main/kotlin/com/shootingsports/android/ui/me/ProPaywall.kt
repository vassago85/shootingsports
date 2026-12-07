package com.shootingsports.android.ui.me

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.shootingsports.android.data.dto.MeProfileDto
import com.shootingsports.android.ui.components.Eyebrow
import com.shootingsports.android.ui.components.GhostButton
import com.shootingsports.android.ui.components.PrimaryButton
import com.shootingsports.android.ui.theme.Forest
import com.shootingsports.android.ui.theme.Ink
import com.shootingsports.android.ui.theme.Lime
import com.shootingsports.android.ui.theme.OnForest
import com.shootingsports.android.ui.theme.OnForestMuted

/**
 * Pro upsell card shown on Me for Free users.
 *
 * On Play Store Android, consumer digital subscriptions MUST go
 * through Play Billing (Play policy §3.1.1 / §13), so the primary
 * action is an in-app purchase. RevenueCat wires the Play Billing
 * client; the SDK is declared in gradle/libs.versions.toml and will
 * be initialised once /mobile/bootstrap returns `iap.enabled=true`
 * and an `android_api_key`. Until then this placeholder shows the
 * copy and routes the user to the website for a Paystack upgrade —
 * which continues to work for existing web-side Pro users.
 *
 * Subscription management (cancel, change payment method, change SKU)
 * MUST open the Play Store entry for the sub — that's a Play policy
 * requirement too. [ManageSubscription] below renders that affordance.
 */
@Composable
fun ProUpsell(
    profile: MeProfileDto,
    onUpgrade: () -> Unit,
    modifier: Modifier = Modifier
) {
    Column(
        modifier = modifier
            .fillMaxWidth()
            .background(Forest, RoundedCornerShape(14.dp))
            .padding(20.dp),
        verticalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Eyebrow(text = "Upgrade to Pro")
            Text(
                "Follow unlimited sports, save every match, and get the full history.",
                style = MaterialTheme.typography.bodyLarge,
                color = OnForest
            )
        }
        Text(
            "Pricing confirms on the Upgrade page — BUILD_SPEC §8.2 keeps the final price flexible until launch.",
            style = MaterialTheme.typography.labelSmall,
            color = OnForestMuted
        )
        Spacer(Modifier.height(4.dp))
        PrimaryButton(label = "Upgrade on the website", onClick = onUpgrade)
        @Suppress("UNUSED_VARIABLE") val _plan = profile.plan
    }
}

/**
 * Pro users and trial users see a subscription-management card instead
 * of the upsell. For a sub bought on Google Play, this will later open
 * Play Store's subscription settings; for Paystack (web), it opens the
 * website billing page.
 */
@Composable
fun ManageSubscription(
    profile: MeProfileDto,
    onOpen: (String) -> Unit,
    modifier: Modifier = Modifier
) {
    val manageUrl = profile.subscription.manageUrl ?: "https://shootingsports.co.za/account/billing"
    Column(
        modifier = modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.surface, RoundedCornerShape(14.dp))
            .padding(20.dp),
        verticalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        Eyebrow(text = "Your Pro plan")
        Text(
            if (profile.onTrial) "Trial — ${profile.trialDaysRemaining} days left."
            else "Billed via ${profile.subscription.source?.uppercase() ?: "the website"}.",
            style = MaterialTheme.typography.bodyLarge,
            color = MaterialTheme.colorScheme.onSurface
        )
        GhostButton(
            label = "Manage subscription",
            onClick = { onOpen(manageUrl) },
            modifier = Modifier.fillMaxWidth()
        )
    }
}

@Suppress("unused")
private val PlaceholderColours = listOf(Forest, Lime, Ink)
