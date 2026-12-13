import * as WebBrowser from 'expo-web-browser';
import { useEffect, useState } from 'react';
import { Alert, Linking, Platform, StyleSheet, Text, View } from 'react-native';

import type { MeProfile } from '@/api/me';
import {
  configurePurchases,
  getProOffering,
  purchasePro,
  restorePurchases,
  type ProOffering,
} from '@/billing/revenuecat';
import { colors, fonts } from '@/theme';

import GhostButton from './GhostButton';
import PrimaryButton from './PrimaryButton';
import ProFeatureList from './ProFeatureList';

/**
 * Pro paywall, M5 §3.2.
 *
 * Decides between three mutually-exclusive UIs:
 *
 *   A. **Pro, bought in-app** — show "Manage subscription" that
 *      deep-links to the App Store / Play Store subscription screen.
 *      No price, no Subscribe button.
 *   B. **Pro, bought on the website (Paystack)** — show "Manage on
 *      shootingsports.co.za". We cannot cross-store manage a
 *      web-Paystack sub from inside the app, and Apple/Google would
 *      reject a billing button here anyway.
 *   C. **Free** — show in-app Subscribe + Restore. If RevenueCat is
 *      disabled server-side, or the SDK isn't linked (web / Expo
 *      Go), we fall back to the website upgrade link.
 *
 * The `me` prop is the server's view of the user's current state.
 * The paywall re-reads the RevenueCat SDK only to pull the current
 * offering (price string + period label) — the entitlement truth
 * stays with /api/v1/me.
 */

type Props = {
  me: MeProfile;
  /** Called after a successful purchase / restore so the Me screen reloads. */
  onEntitlementChanged: () => void;
};

type OfferingState =
  | { status: 'loading' }
  | { status: 'ready'; offering: ProOffering }
  | { status: 'unavailable'; reason: 'disabled' | 'no-key' | 'unavailable' | 'no-offering' | 'error' };

async function openInAppBrowser(url: string): Promise<void> {
  try {
    await WebBrowser.openBrowserAsync(url);
  } catch {
    Alert.alert('Could not open', 'Try opening shootingsports.co.za in your browser.');
  }
}

export default function ProPaywall({ me, onEntitlementChanged }: Props): React.JSX.Element | null {
  const subscription = me.subscription;
  const source = subscription.source;
  const isPro = me.is_pro;
  const needsPaywall = !isPro;

  // Hooks must run unconditionally on every render. Guard the SDK
  // calls on `needsPaywall` inside the effect instead of skipping
  // the hook itself.
  const [offeringState, setOfferingState] = useState<OfferingState>({ status: 'loading' });
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (!needsPaywall) {
      return;
    }

    let cancelled = false;

    void (async () => {
      const configureResult = await configurePurchases(me.id);
      if (cancelled) {
        return;
      }

      if (!configureResult.ok) {
        setOfferingState({ status: 'unavailable', reason: configureResult.reason });
        return;
      }

      const offering = await getProOffering();
      if (cancelled) {
        return;
      }

      if (offering === null) {
        setOfferingState({ status: 'unavailable', reason: 'no-offering' });
        return;
      }

      setOfferingState({ status: 'ready', offering });
    })();

    return () => {
      cancelled = true;
    };
  }, [me.id, needsPaywall]);

  /* ------------------------------------------------------------------ *
   * Variant A: Pro, bought in-app (iOS or Android). Show manage.
   * ------------------------------------------------------------------ */
  if (isPro && (source === 'ios' || source === 'android')) {
    const manageUrl = subscription.manage_url
      ?? (source === 'ios'
        ? 'https://apps.apple.com/account/subscriptions'
        : 'https://play.google.com/store/account/subscriptions');

    return (
      <View style={styles.card}>
        <Text style={styles.eyebrow}>Pro</Text>
        <Text style={styles.title}>You're on Pro</Text>
        <Text style={styles.body}>
          Billed through {source === 'ios' ? 'the App Store' : 'Google Play'}. You can
          cancel or change payment method from your store account.
        </Text>
        <ProFeatureList features={me.pro_features} owned onForest />
        <PrimaryButton
          label={`Manage on ${source === 'ios' ? 'the App Store' : 'Google Play'}`}
          onPress={() => {
            // Linking.openURL deep-links into the store's native
            // subscription management on both platforms. WebBrowser
            // would open an in-app Safari view instead, which Apple
            // explicitly asks us *not* to do for this flow.
            void Linking.openURL(manageUrl);
          }}
          style={styles.action}
        />
      </View>
    );
  }

  /* ------------------------------------------------------------------ *
   * Variant B: Pro, but bought outside the app (Paystack or manual).
   * We can't manage that sub from here. Point the user at the website.
   * ------------------------------------------------------------------ */
  if (isPro && (source === 'paystack' || source === 'manual')) {
    return (
      <View style={styles.card}>
        <Text style={styles.eyebrow}>Pro</Text>
        <Text style={styles.title}>You're on Pro</Text>
        <Text style={styles.body}>
          Your subscription is managed on shootingsports.co.za. Open the website
          to change your plan or cancel.
        </Text>
        <ProFeatureList features={me.pro_features} owned onForest />
        <GhostButton
          label="Open on the website"
          onPress={() => {
            void openInAppBrowser('https://shootingsports.co.za/me/billing');
          }}
          style={styles.action}
        />
      </View>
    );
  }

  // Covers isPro && source === null (shouldn't happen — a Pro row
  // should always have a source) but nothing to render here either.
  if (isPro) {
    return null;
  }

  /* ------------------------------------------------------------------ *
   * Variant C: Free. Show in-app Subscribe + Restore where possible,
   * fall back to website link otherwise.
   * ------------------------------------------------------------------ */
  const onSubscribe = async () => {
    if (offeringState.status !== 'ready') {
      return;
    }

    setBusy(true);
    const result = await purchasePro(offeringState.offering);
    setBusy(false);

    if (!result.ok) {
      if (result.reason === 'cancelled') {
        return;
      }
      Alert.alert(
        'Subscription failed',
        result.reason === 'already-owned'
          ? "You already have this subscription on this account. Tap Restore to link it."
          : "We couldn't complete the purchase. Try again.",
      );
      return;
    }

    // The RevenueCat webhook flips users.plan server-side; re-fetch
    // /me so this screen shows the Pro variant on next render.
    onEntitlementChanged();
  };

  const onRestore = async () => {
    setBusy(true);
    const result = await restorePurchases();
    setBusy(false);

    if (!result.ok || !result.entitled) {
      Alert.alert(
        'Nothing to restore',
        "We couldn't find an active Pro subscription on this account.",
      );
      return;
    }

    onEntitlementChanged();
  };

  // Fallback: the SDK is down, IAP is disabled, or there's no offering
  // configured yet. Show the website upgrade link so the user still
  // has a route to Pro.
  if (offeringState.status === 'unavailable' || offeringState.status === 'loading') {
    const loading = offeringState.status === 'loading';
    return (
      <View style={styles.card}>
        <Text style={styles.eyebrow}>Pro</Text>
        <Text style={styles.title}>Go Pro</Text>
        <Text style={styles.body}>
          Pro lifts the Free plan limits. Open shootingsports.co.za to see the
          current plans.
        </Text>
        <ProFeatureList features={me.pro_features} onForest />
        <PrimaryButton
          label="Open Pro on the website"
          onPress={() => {
            void openInAppBrowser('https://shootingsports.co.za/upgrade');
          }}
          style={styles.action}
          disabled={loading}
        />
      </View>
    );
  }

  // Happy path on iOS/Android: in-app Subscribe + Restore.
  const { offering } = offeringState;
  return (
    <View style={styles.card}>
      <Text style={styles.eyebrow}>Pro</Text>
      <Text style={styles.title}>Go Pro</Text>
      <Text style={styles.body}>
        Pro lifts the Free plan limits. {offering.priceString} {offering.periodLabel},
        cancel anytime from {Platform.OS === 'ios' ? 'the App Store' : 'Google Play'}.
      </Text>
      <ProFeatureList features={me.pro_features} onForest />
      <PrimaryButton
        label={busy ? 'Working…' : `Subscribe — ${offering.priceString} ${offering.periodLabel}`}
        onPress={() => {
          void onSubscribe();
        }}
        style={styles.action}
        disabled={busy}
      />
      <GhostButton
        label="Restore purchases"
        onPress={() => {
          void onRestore();
        }}
        disabled={busy}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    backgroundColor: colors.forest,
    borderRadius: 14,
    padding: 18,
    gap: 10,
  },
  eyebrow: {
    fontFamily: fonts.monoSemi,
    fontSize: 11,
    letterSpacing: 1.6,
    textTransform: 'uppercase',
    color: colors.lime,
  },
  title: {
    fontFamily: fonts.display,
    fontSize: 26,
    textTransform: 'uppercase',
    letterSpacing: 0.5,
    color: colors.onForest,
  },
  body: {
    fontFamily: fonts.body,
    fontSize: 14,
    lineHeight: 20,
    color: colors.onForestMuted,
  },
  action: { alignSelf: 'flex-start', marginTop: 4 },
});
