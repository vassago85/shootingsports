import { useFocusEffect, useRouter } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { useCallback, useState } from 'react';
import { Alert, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';

import { logout } from '@/api/auth';
import { ApiError } from '@/api/client';
import { EventCard } from '@/api/events';
import { CapabilityCard as CapabilityCardPayload, fetchCapabilities, fetchMe, MeProfile } from '@/api/me';
import { listSavedEvents, unsaveEvent } from '@/api/saved-events';
import { getAuthToken } from '@/auth/store';
import { colors, fonts } from '@/theme';
import {
  CapabilityCard,
  EmptyState,
  ErrorRow,
  GhostButton,
  HeroBand,
  MatchCard,
  PlanPill,
  PrimaryButton,
  ProFeatureList,
  ProPaywall,
  SectionTitle,
  Spinner,
} from '@/ui';

/**
 * M5 Me — the shooter's home inside the app.
 *
 * Section order per BUILD_SPEC §3.2:
 *   HeroBand (My home / name / PlanPill)
 *   Manage          — only when `has_desk_access` + cards exist
 *   Saved matches   — always
 *   Pro upsell      — Free plan only (never Trial, never Pro)
 *   Log out         — subtle, ghost
 *
 * Covers M5a–M5h:
 *   M5a Signed-out  M5b Free + 0 caps  M5c Free + 1 cap  M5d Pro
 *   M5e Trial       M5f Free + 4 caps  M5g Loading       M5h Error
 *
 * Reload policy: {@link useFocusEffect} re-runs on every tab focus so
 * saving a match on Calendar makes the saved list fresh here without
 * pull-to-refresh.
 *
 * In-app Pro purchase runs through RevenueCat on iOS / Android (per
 * Apple App Store Guideline 3.1.1 and Google Play's subscription
 * policy — consumer digital goods must use IAP). Pro bought on the
 * website (Paystack) is honoured here too — the paywall component
 * shows a "manage on the website" message in that case. Capability
 * actions still open in an in-app browser (SFSafariViewController on
 * iOS, Custom Tabs on Android) via `expo-web-browser`.
 *
 * Spec open questions (§8) still unresolved and reflected in copy:
 *   - §8.1 CapabilityCard item contents  → rendered generically from payload
 *   - §8.5 Desk hand-off session carry   → opens in in-app browser; user may
 *                                          need to sign in on first open
 */

type Plan = 'free' | 'pro' | 'trial';

function derivePlan(me: MeProfile | null): Plan {
  if (me === null) {
    return 'free';
  }

  if (me.on_trial) {
    return 'trial';
  }

  return me.is_pro ? 'pro' : 'free';
}

async function openInAppBrowser(url: string): Promise<void> {
  try {
    await WebBrowser.openBrowserAsync(url);
  } catch {
    Alert.alert('Could not open', 'Try opening shootingsports.co.za in your browser.');
  }
}

export default function MeScreen() {
  const router = useRouter();
  const [signedIn, setSignedIn] = useState<boolean | null>(null);
  const [me, setMe] = useState<MeProfile | null>(null);
  const [cards, setCards] = useState<CapabilityCardPayload[]>([]);
  const [saved, setSaved] = useState<EventCard[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    setError(null);
    try {
      const profile = await fetchMe();
      setMe(profile);

      if (profile.has_desk_access) {
        setCards(await fetchCapabilities());
      } else {
        setCards([]);
      }

      setSaved(await listSavedEvents());
    } catch (err) {
      // apiFetch already cleared the dead token; show M5a, not an error.
      if (err instanceof ApiError && err.status === 401) {
        setSignedIn(false);
        setMe(null);
        setCards([]);
        setSaved([]);
        return;
      }
      setError(err instanceof Error ? err.message : 'Could not load your home.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      let cancelled = false;

      void (async () => {
        const token = await getAuthToken();
        if (cancelled) {
          return;
        }

        const hasToken = token !== null;
        setSignedIn(hasToken);

        if (hasToken) {
          await load();
        } else {
          setLoading(false);
        }
      })();

      return () => {
        cancelled = true;
      };
    }, [load]),
  );

  const openMatch = useCallback(
    (slug: string) =>
      router.push({ pathname: '/me/match/[slug]', params: { slug } }),
    [router],
  );

  // M5a — Signed out. Centred icon + copy + Sign in button. No HeroBand
  // because there's no user data yet, and no tab-bar-only focus so the
  // user can still browse Home/Calendar/Find anonymously.
  if (signedIn === false) {
    return (
      <View style={styles.centerStage}>
        <EmptyState icon="person-circle-outline">
          Sign in to see your home, save matches, and manage your clubs or business.
        </EmptyState>
        <View style={styles.stageAction}>
          <PrimaryButton label="Sign in" onPress={() => router.push('/login')} />
        </View>
      </View>
    );
  }

  // M5g — First-load loading. Full-screen spinner (tab bar stays visible
  // because it lives above this screen).
  if (loading && me === null) {
    return (
      <View style={styles.centerStage}>
        <Spinner label="Loading your home" />
      </View>
    );
  }

  // M5h (hard variant) — First load failed, nothing cached. Full-screen
  // error + retry. The soft variant (error banner above cached content)
  // is handled below the HeroBand.
  if (error !== null && me === null) {
    return (
      <View style={styles.centerStage}>
        <ErrorRow>Couldn't load your home. Pull to retry.</ErrorRow>
        <View style={styles.stageAction}>
          <GhostButton
            label="Try again"
            onPress={() => {
              setLoading(true);
              void load();
            }}
          />
        </View>
      </View>
    );
  }

  const plan = derivePlan(me);

  return (
    <ScrollView
      style={styles.container}
      refreshControl={
        <RefreshControl
          tintColor={colors.link}
          refreshing={refreshing}
          onRefresh={() => {
            setRefreshing(true);
            void load();
          }}
        />
      }
    >
      {me !== null && (
        <HeroBand
          eyebrow="My home"
          title={me.name}
          pill={
            <PlanPill
              plan={plan}
              trialDaysRemaining={me.trial_days_remaining}
              onForest
            />
          }
        />
      )}

      <View style={styles.body}>
        {/* M5h soft variant — refresh failed but cached data is still shown. */}
        {error !== null && me !== null && (
          <ErrorRow>Couldn't refresh your home. Pull down to try again.</ErrorRow>
        )}

        {/* Manage — only when capabilities exist (M5c / M5f). Order
         * follows the spec: Club, Shop, Range, Media. Backend returns
         * them in that order so no client-side sort is needed. */}
        {cards.length > 0 && (
          <View style={styles.section}>
            <SectionTitle>Manage</SectionTitle>
            <Text style={styles.sectionLead}>
              Light actions live here. Members, invoices, magazine, and billing open on the website.
            </Text>
            <View style={styles.stack}>
              {cards.map((card) => (
                <CapabilityCard
                  key={card.kind}
                  card={card}
                  onPressAction={(url) => {
                    void openInAppBrowser(url);
                  }}
                />
              ))}
            </View>
          </View>
        )}

        {/* Saved matches — always shown. Empty state copy is distinct
         * from "feature not available" per spec §7. */}
        <View style={styles.section}>
          <SectionTitle>Saved matches</SectionTitle>
          {saved.length === 0 ? (
            <EmptyState icon="bookmark-outline">
              Nothing saved yet. Open the calendar and save a match.
            </EmptyState>
          ) : (
            <View style={styles.stack}>
              {saved.map((event) => (
                <View key={event.id} style={styles.savedWrap}>
                  <MatchCard event={event} onPress={() => openMatch(event.slug)} />
                  <GhostButton
                    label="Remove from saved"
                    onPress={async () => {
                      await unsaveEvent(event.id);
                      await load();
                    }}
                  />
                </View>
              ))}
            </View>
          )}
        </View>

        {/* Pro paywall — picks between "Subscribe + Restore" (Free
         * users on iOS/Android with the SDK ready), "Manage in store"
         * (Pro bought via IAP), and "Manage on website" (Pro bought
         * via Paystack / admin). Falls back to a plain website link
         * when the SDK is unavailable (web, Expo Go, kill-switched).
         */}
        {/* Trial (and Pro with no billing source) has no paywall card,
         * so list what the plan includes here instead. */}
        {me !== null && me.is_pro && me.subscription.source === null && (
          <View style={styles.section}>
            <SectionTitle>{me.on_trial ? 'Your Pro trial includes' : 'Your Pro features'}</SectionTitle>
            <ProFeatureList features={me.pro_features} owned />
          </View>
        )}

        {me !== null && (
          <ProPaywall
            me={me}
            onEntitlementChanged={() => {
              setRefreshing(true);
              void load();
            }}
          />
        )}

        {/* Log out — subtle on purpose per spec. Clears SecureStore
         * (handled inside `logout()`) and resets local state to M5a. */}
        <View style={styles.logoutWrap}>
          <GhostButton
            label="Log out"
            onPress={async () => {
              await logout();
              setSignedIn(false);
              setMe(null);
              setCards([]);
              setSaved([]);
              setError(null);
            }}
          />
        </View>
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: colors.page },

  /* M5a / M5g / M5h share this centred stage. */
  centerStage: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.page,
    padding: 24,
    gap: 16,
  },
  stageAction: { width: '100%', maxWidth: 260 },

  /* Signed-in content below the HeroBand. */
  body: { padding: 16, gap: 24 },
  section: { gap: 12 },
  sectionLead: {
    fontFamily: fonts.body,
    fontSize: 14,
    lineHeight: 20,
    color: colors.muted,
  },
  stack: { gap: 12 },
  savedWrap: { gap: 8 },

  /* Logout — small, centred ghost. */
  logoutWrap: { marginTop: 8, alignSelf: 'center' },
});
