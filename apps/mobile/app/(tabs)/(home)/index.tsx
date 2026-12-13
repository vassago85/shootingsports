import { Ionicons } from '@expo/vector-icons';
import { useFocusEffect, useRouter } from 'expo-router';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';

import homeHero from '../../../assets/images/home-hero.jpg';
import { Discipline, featuredSports, listDisciplines } from '@/api/disciplines';
import { bucketEvents } from '@/api/event-buckets';
import { EventCard, listEvents } from '@/api/events';
import { fetchMeFeed, FeedEntry, FeedReason, MeFeedResponse } from '@/api/me-feed';
import { PROVINCES, provinceNameFromSlug } from '@/api/provinces';
import { getAuthToken } from '@/auth/store';
import { isHomePersonalisedEnabled } from '@/flags';
import { greetingFor } from '@/home/greeting';
import { getHomeProvince, setHomeProvince } from '@/prefs/home';
import { colors, fonts, radius } from '@/theme';
import {
  BottomSheet,
  EmptyState,
  ErrorRow,
  FilterChip,
  GhostButton,
  HeroBand,
  MatchRow,
  SectionTitle,
  Spinner,
  SportTile,
} from '@/ui';

/**
 * M2 Home.
 *
 * Two branches, chosen by whether a Sanctum token lives in SecureStore:
 *
 * 1. Signed OUT or signed in with zero follows
 *    → the classic generic layout (M2a–M2d from BUILD_SPEC §3.2):
 *      "National calendar / Upcoming matches" with two carousels
 *      pulled from /events?limit=60 and bucketed client-side.
 *
 * 2. Signed IN with at least one follow
 *    → the personalised layout (M2e):
 *      "For you / What's on" with three sections from /me/feed:
 *        · Saved (incl. a "Changed" badge when the server flagged
 *          the match as materially edited since the shooter saved it)
 *        · From clubs you follow (this_weekend + next_30_days)
 *      Each personalised card carries a reasons strip beneath it so
 *      the shooter can see why that match surfaced ("SAPRF · Gauteng").
 *
 * The "no follows yet" state keeps the generic layout but puts a
 * single nudge card on top of it so the user has a path to make the
 * feed useful. The "has follows but no province set" state keeps the
 * personalised layout and nudges toward settings.
 *
 * Signed-out behaviour deliberately matches the spec's rule: "Copy
 * stays generic and national in the MVP, so users don't infer
 * personalisation that isn't there."
 */

type ViewState =
  | { kind: 'loading' }
  | { kind: 'generic'; events: EventCard[]; error: string | null; signedIn: boolean }
  | {
      kind: 'personalised';
      feed: MeFeedResponse;
      error: string | null;
    };

export default function HomeScreen() {
  const router = useRouter();
  const [state, setState] = useState<ViewState>({ kind: 'loading' });
  const [refreshing, setRefreshing] = useState(false);
  // Home-screen province preference drives the generic /events fetch
  // and the "SEE ALL →" deep link. The signed-in personalised branch
  // reads its province from the server profile instead (via /me/feed),
  // so this picker is intentionally hidden there.
  const [homeProvince, setHomeProvinceState] = useState<string | null>(null);
  const [provinceSheetOpen, setProvinceSheetOpen] = useState(false);
  // "Explore by sport" tiles. A failed fetch just hides the section;
  // the match list is what Home is for.
  const [sports, setSports] = useState<Discipline[]>([]);

  useEffect(() => {
    let cancelled = false;
    listDisciplines()
      .then((all) => {
        if (!cancelled) {
          setSports(featuredSports(all));
        }
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, []);

  // Hydrate the picker from SecureStore on first render. The read is
  // async so the initial fetch below runs with homeProvince=null and
  // the second fetch (once the pref lands) picks up the saved value.
  // Normalise undefined (web SecureStore shim, test mocks) to null so
  // downstream guards only have one empty sentinel to check.
  useEffect(() => {
    let cancelled = false;
    void getHomeProvince().then((slug) => {
      if (!cancelled) {
        setHomeProvinceState(slug ?? null);
      }
    });
    return () => {
      cancelled = true;
    };
  }, []);

  const load = useCallback(async () => {
    // Fresh token check on every load — SecureStore reads are cheap
    // and the alternative (track signedIn in state) races with
    // useFocusEffect in the mounted-but-not-yet-settled window.
    const token = await getAuthToken();
    const signedIn = token !== null;
    // M2e lives behind a flag defaulting off (BUILD_SPEC §3.2 marks
    // it "Future"). When the flag is off the signed-in experience
    // falls back to the generic national calendar, same as a signed
    // out visitor — zero behavioural drift until we flip the flag.
    const usePersonalised = signedIn && isHomePersonalisedEnabled();

    try {
      if (usePersonalised) {
        const feed = await fetchMeFeed();
        setState({ kind: 'personalised', feed, error: null });
      } else {
        const { events } = await listEvents({ limit: 60, province: homeProvince });
        setState({ kind: 'generic', events, error: null, signedIn });
      }
    } catch (err) {
      const message = err instanceof Error ? err.message : 'Could not load matches.';

      // On a signed-in failure fall through to a generic view with
      // the error shown — the user still gets *something* on Home
      // instead of a bare error screen.
      if (usePersonalised) {
        try {
          const { events } = await listEvents({ limit: 60, province: homeProvince });
          setState({ kind: 'generic', events, error: message, signedIn: true });
        } catch {
          setState({ kind: 'generic', events: [], error: message, signedIn: true });
        }
      } else {
        setState({ kind: 'generic', events: [], error: message, signedIn });
      }
    } finally {
      setRefreshing(false);
    }
  }, [homeProvince]);

  useFocusEffect(
    useCallback(() => {
      void load();
    }, [load]),
  );

  const openCalendar = useCallback(() => {
    const params: Record<string, string> = {};
    if (homeProvince !== null) params.province = homeProvince;
    router.push({ pathname: '/calendar', params });
  }, [router, homeProvince]);
  // "SEE ALL →" on each Home section opens the full Calendar with the
  // right date range preset — plus the Home province picker if the
  // shooter set one. Earlier builds dropped the shooter on an
  // unfiltered /calendar and made them re-pick "This weekend" + their
  // province, which the 1 Dec retest flagged as a trust problem.
  const openWeekendCalendar = useCallback(() => {
    const params: Record<string, string> = { date: 'this-weekend' };
    if (homeProvince !== null) params.province = homeProvince;
    router.push({ pathname: '/calendar', params });
  }, [router, homeProvince]);
  const openNext30Calendar = useCallback(() => {
    const params: Record<string, string> = { date: 'next-30' };
    if (homeProvince !== null) params.province = homeProvince;
    router.push({ pathname: '/calendar', params });
  }, [router, homeProvince]);
  const openMatch = useCallback(
    (slug: string) =>
      router.push({ pathname: '/match/[slug]', params: { slug } }),
    [router],
  );
  const openSport = useCallback(
    (slug: string) => {
      const params: Record<string, string> = { discipline: slug };
      if (homeProvince !== null) params.province = homeProvince;
      router.push({ pathname: '/calendar', params });
    },
    [router, homeProvince],
  );
  const openFind = useCallback(() => router.push('/find'), [router]);
  const openMe = useCallback(() => router.push('/me'), [router]);

  const refresh = useCallback(() => {
    setRefreshing(true);
    void load();
  }, [load]);

  const chooseProvince = useCallback(async (slug: string | null) => {
    setHomeProvinceState(slug);
    await setHomeProvince(slug);
    setProvinceSheetOpen(false);
    // load() fires via the useCallback dep on homeProvince. We don't
    // call it directly here to avoid a double-fetch when the state
    // update and the SecureStore write both resolve.
  }, []);

  const homeProvinceLabel = useMemo(
    () => (homeProvince !== null ? provinceNameFromSlug(homeProvince) : 'Anywhere in SA'),
    [homeProvince],
  );

  return (
    <>
      <ScrollView
        style={styles.container}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={refresh} tintColor={colors.link} />
        }
      >
        {renderHero(state)}

        {/* Province picker is only shown on the generic branch. The
            personalised branch pulls province from the signed-in
            profile, so a second picker here would just confuse the
            source of truth. Loading state hides it to avoid a chip
            flash before we know which branch we're rendering. */}
        {(state.kind === 'generic') && (
          <View style={styles.provinceRow}>
            <Text style={styles.provinceLabel}>Shooting in</Text>
            <Pressable
              onPress={() => setProvinceSheetOpen(true)}
              accessibilityRole="button"
              accessibilityLabel={`Change home province, currently ${homeProvinceLabel}`}
              style={({ pressed }) => [styles.provinceChip, pressed && styles.provinceChipPressed]}
            >
              <Ionicons name="location-outline" size={14} color={colors.link} />
              <Text style={styles.provinceChipText}>{homeProvinceLabel}</Text>
              <Ionicons name="chevron-down" size={14} color={colors.link} />
            </Pressable>
          </View>
        )}

        <View style={styles.body}>
          {state.kind === 'loading' ? (
            <Spinner label="Loading matches" />
          ) : state.kind === 'personalised' ? (
            <PersonalisedBody
              feed={state.feed}
              error={state.error}
              onMatchPress={openMatch}
              onOpenCalendar={openCalendar}
              onOpenMe={openMe}
              onOpenFind={openFind}
            />
          ) : (
            <GenericBody
              events={state.events}
              error={state.error}
              signedIn={state.signedIn}
              onMatchPress={openMatch}
              onOpenCalendar={openCalendar}
              onOpenWeekendCalendar={openWeekendCalendar}
              onOpenNext30Calendar={openNext30Calendar}
              onOpenFind={openFind}
              sports={sports}
              onSportPress={openSport}
            />
          )}
        </View>
      </ScrollView>

      {/* Province picker sheet — rendered outside the ScrollView so
          the overlay sits above the full page, matching the Calendar
          sheet pattern. */}
      <BottomSheet
        visible={provinceSheetOpen}
        title="Where do you shoot?"
        onClose={() => setProvinceSheetOpen(false)}
      >
        <View style={styles.sheetChipWrap}>
          <FilterChip
            label="Anywhere in SA"
            selected={homeProvince === null}
            onPress={() => void chooseProvince(null)}
          />
          {PROVINCES.map((p) => (
            <FilterChip
              key={p.slug}
              label={p.name}
              selected={homeProvince === p.slug}
              onPress={() => void chooseProvince(homeProvince === p.slug ? null : p.slug)}
              accessibilityLabel={p.name}
            />
          ))}
        </View>
      </BottomSheet>
    </>
  );
}

function renderHero(state: ViewState) {
  if (state.kind === 'personalised') {
      return <HeroBand eyebrow="For you" title="What's on" image={homeHero} imageIsIllustrative />;
  }
  return (
      <HeroBand eyebrow="National calendar" title="Upcoming matches" image={homeHero} imageIsIllustrative>
      <Text style={styles.heroGreeting}>
        {greetingFor(new Date())}. Here's what's on across South Africa.
      </Text>
    </HeroBand>
  );
}

/* ============================================================
 * Personalised branch — signed in with follows
 * ========================================================= */

function PersonalisedBody({
  feed,
  error,
  onMatchPress,
  onOpenCalendar,
  onOpenMe,
  onOpenFind,
}: {
  feed: MeFeedResponse;
  error: string | null;
  onMatchPress: (slug: string) => void;
  onOpenCalendar: () => void;
  onOpenMe: () => void;
  onOpenFind: () => void;
}) {
  // Defaulting lets the client keep working against an older backend
  // (pre-near_you deploy) where `near_you` and `has_home_venue` are
  // absent. `has_home_venue` defaults to `true` on an older server
  // so the "Pick a home range" nudge stays silent until the server
  // can actually accept a home_venue_id.
  const {
    saved = [],
    this_weekend: thisWeekend = [],
    near_you: nearYou = [],
    next_30_days: next30 = [],
  } = feed.data;
  const {
    has_follows: hasFollows,
    needs_province: needsProvince,
    has_home_venue: hasHomeVenue = true,
  } = feed.meta;

  const totalFollowed = thisWeekend.length + next30.length;
  const totalRows = totalFollowed + nearYou.length + saved.length;

  return (
    <>
      {error !== null && (
        <ErrorRow>Couldn't refresh everything. Showing what we had.</ErrorRow>
      )}

      {!hasFollows ? (
        // Shouldn't happen inside the personalised branch — the
        // controller sets has_follows:false, we end up in the
        // generic branch. Guard anyway so a schema drift doesn't
        // leave the user staring at a blank Home.
        <NudgeCard
          icon="business-outline"
          title="Follow a club or discipline"
          body="Your personal home lights up once you follow something."
          actionLabel="Discover clubs"
          onPress={onOpenFind}
        />
      ) : null}

      {needsProvince && (
        <NudgeCard
          icon="location-outline"
          title="Pick your home province"
          body="So matches in the disciplines you follow can show up here."
          actionLabel="Open profile"
          onPress={onOpenMe}
        />
      )}

      {!hasHomeVenue && (
        // Only nudge once per session; low-key copy so it reads as
        // an invite not a demand. If the shooter never picks one,
        // the Near-you section just stays hidden — the other three
        // buckets carry the feed.
        <NudgeCard
          icon="navigate-outline"
          title="Pick a home range"
          body="So nearby matches can show up here, no matter who hosts them."
          actionLabel="Open profile"
          onPress={onOpenMe}
        />
      )}

      {saved.length > 0 && (
        <PersonalisedSection
          title="Saved"
          events={saved.map((e) => ({ ...e, reasons: [] }))}
          onMatchPress={onMatchPress}
          showReasons={false}
          showChangedBadge
        />
      )}

      {thisWeekend.length > 0 && (
        <PersonalisedSection
          title="This weekend"
          events={thisWeekend}
          onMatchPress={onMatchPress}
          showReasons
        />
      )}

      {nearYou.length > 0 && (
        <PersonalisedSection
          title="Near you"
          events={nearYou}
          onMatchPress={onMatchPress}
          showReasons
        />
      )}

      {next30.length > 0 && (
        <PersonalisedSection
          title="Next 30 days"
          events={next30}
          onMatchPress={onMatchPress}
          showReasons
        />
      )}

      {hasFollows && totalRows === 0 && (
        <EmptyState icon="calendar-outline">
          Nothing from your follows in the next 30 days. Browse the full calendar for other matches.
        </EmptyState>
      )}

      <View style={styles.ctaSection}>
        <GhostButton label="Browse the full calendar" onPress={onOpenCalendar} />
      </View>
    </>
  );
}

/* ============================================================
 * Generic branch — signed out, or signed in with no follows yet
 * ========================================================= */

function GenericBody({
  events,
  error,
  signedIn,
  onMatchPress,
  onOpenCalendar,
  onOpenWeekendCalendar,
  onOpenNext30Calendar,
  onOpenFind,
  sports,
  onSportPress,
}: {
  events: EventCard[];
  error: string | null;
  signedIn: boolean;
  onMatchPress: (slug: string) => void;
  onOpenCalendar: () => void;
  onOpenWeekendCalendar: () => void;
  onOpenNext30Calendar: () => void;
  onOpenFind: () => void;
  sports: Discipline[];
  onSportPress: (slug: string) => void;
}) {
  const sections = useMemo(() => bucketEvents(events), [events]);

  // Full-screen error view only when the fallback has nothing to
  // show either. If the generic fetch has data, we show it with an
  // inline error row — losing the personalised feed shouldn't blank
  // the whole screen.
  if (error !== null && events.length === 0) {
    return (
      <>
        <ErrorRow>Couldn't load matches. Pull to refresh, or open the full calendar.</ErrorRow>
        <GhostButton label="Browse the full calendar" onPress={onOpenCalendar} />
      </>
    );
  }

  if (events.length === 0) {
    return (
      <EmptyState icon="calendar-outline">
        No upcoming matches yet. Pull to refresh.
      </EmptyState>
    );
  }

  return (
    <>
      {error !== null && (
        <ErrorRow>Couldn't refresh your personal feed. Showing the national calendar instead.</ErrorRow>
      )}

      {signedIn && (
        // Signed in but no follows yet — the server's /me/feed came
        // back has_follows:false and we're rendering generic. Nudge
        // the user toward Find so the next session can be personal.
        <NudgeCard
          icon="business-outline"
          title="Follow a club or discipline"
          body="Your personal home lights up once you follow something."
          actionLabel="Discover clubs"
          onPress={onOpenFind}
        />
      )}

      {sections.weekend.length > 0 && (
        <GenericSection
          title="This weekend"
          events={sections.weekend}
          onMatchPress={onMatchPress}
          onSeeAll={onOpenWeekendCalendar}
        />
      )}

      {sections.next30.length > 0 && (
        <GenericSection
          title="Next 30 days"
          events={sections.next30}
          onMatchPress={onMatchPress}
          onSeeAll={onOpenNext30Calendar}
        />
      )}

      {sports.length > 0 && <SportsSection sports={sports} onSportPress={onSportPress} />}

      <View style={styles.ctaSection}>
        <GhostButton label="Browse the full calendar" onPress={onOpenCalendar} />
      </View>
    </>
  );
}

/**
 * "Explore by sport": photo tiles for the busiest sports, two per
 * row. A grid rather than a swipe strip, so nothing can push the page
 * wider than the screen.
 */
function SportsSection({
  sports,
  onSportPress,
}: {
  sports: Discipline[];
  onSportPress: (slug: string) => void;
}) {
  const rows: Discipline[][] = [];
  for (let i = 0; i < sports.length; i += 2) {
    rows.push(sports.slice(i, i + 2));
  }

  return (
    <View style={styles.section}>
      <View style={styles.sectionHead}>
        <SectionTitle>Explore by sport</SectionTitle>
      </View>
      <View style={styles.sportGrid}>
        {rows.map((row) => (
          <View key={row.map((d) => d.slug).join('|')} style={styles.sportRow}>
            {row.map((d) => (
              <SportTile
                key={d.slug}
                name={d.name}
                familyLabel={d.family_label}
                upcomingCount={d.upcoming_count}
                photoUrl={d.photo_url ?? null}
                photoIsIllustrative={d.photo_is_illustrative === true}
                onPress={() => onSportPress(d.slug)}
              />
            ))}
            {row.length === 1 && <View style={styles.sportSpacer} />}
          </View>
        ))}
      </View>
    </View>
  );
}

/* ============================================================
 * Shared section renderers
 * ========================================================= */

/**
 * Generic home section — title + "See all →" + a vertical stack of
 * full-width MatchRows.
 *
 * Previously rendered as a horizontal carousel of fixed-width MatchCards,
 * but on narrow phones (and on the installed PWA where react-native-web
 * doesn't clip ScrollView intrinsic width to the viewport) that carousel
 * overflowed the page and introduced horizontal page scroll — the bug the
 * shooter saw as a forest-green band to the right of the content column.
 * Vertical rows match the pattern PersonalisedSection already uses and
 * what the Calendar list uses: scannable, no swiping, no overflow.
 */
function GenericSection({
  title,
  events,
  onMatchPress,
  onSeeAll,
}: {
  title: string;
  events: EventCard[];
  onMatchPress: (slug: string) => void;
  onSeeAll: () => void;
}) {
  return (
    <View style={styles.section}>
      <View style={styles.sectionHead}>
        <SectionTitle>{title}</SectionTitle>
        <GhostButton label="See all →" onPress={onSeeAll} compact />
      </View>
      {/* No wrapper gap: MatchRow draws its own card background +
          bottom divider, so stacking them flush looks like the
          Calendar list rather than a set of floating cards. */}
      <View>
        {events.map((event) => (
          <MatchRow
            key={event.id}
            event={event}
            onPress={() => onMatchPress(event.slug)}
          />
        ))}
      </View>
    </View>
  );
}

/**
 * Carousel section with per-card reasons strips and (optionally) a
 * "Changed" badge on saved matches. Used by the personalised feed.
 */
function PersonalisedSection({
  title,
  events,
  onMatchPress,
  showReasons,
  showChangedBadge = false,
}: {
  title: string;
  events: FeedEntry[];
  onMatchPress: (slug: string) => void;
  showReasons: boolean;
  showChangedBadge?: boolean;
}) {
  // Personalised feed sections render as a vertical stack of
  // full-width rows. Matches the generic home's GenericSection, the
  // Calendar list, and Me > Saved — scannable rows, no swiping, no
  // chance of the horizontal ScrollView bleeding past the viewport
  // (the bug the installed PWA briefly showed on the generic home).
  // The one thing personalised rows add on top of the generic layout
  // is the reasons strip underneath each row.
  return (
    <View style={styles.section}>
      <View style={styles.sectionHead}>
        <SectionTitle>{title}</SectionTitle>
      </View>
      <View style={styles.personalisedList}>
        {events.map((event) => (
          <View key={event.id} style={styles.personalisedRow}>
            {showChangedBadge && event.changed === true && (
              <View style={styles.changedBadge} accessibilityLabel="This match has changed since you saved it">
                <Text style={styles.changedBadgeText}>CHANGED</Text>
              </View>
            )}
            <MatchRow event={event} onPress={() => onMatchPress(event.slug)} />
            {showReasons && event.reasons.length > 0 && (
              <ReasonsStrip reasons={event.reasons} />
            )}
          </View>
        ))}
      </View>
    </View>
  );
}

/**
 * Icon name per reason kind. Centralised so the pill, the nudge
 * cards, and any future "why" surfaces stay visually consistent.
 */
function iconForReason(type: FeedReason['type']): keyof typeof Ionicons.glyphMap {
  switch (type) {
    case 'club':
      return 'business-outline';
    case 'discipline':
      return 'locate-outline';
    case 'near_you':
      return 'navigate-outline';
    default: {
      const _exhaustive: never = type;
      return _exhaustive;
    }
  }
}

/**
 * The per-match reasons strip. Mono tint pills with icon + name.
 * E.g. "🏢 SAPRF · GP" or "⌖ Precision Rifle · GP" or "➤ 42 km from Alberton".
 */
function ReasonsStrip({ reasons }: { reasons: FeedReason[] }) {
  return (
    <View style={styles.reasonsStrip}>
      {reasons.map((reason, i) => (
        <View key={`${reason.type}-${reason.name}-${i}`} style={styles.reasonPill}>
          <Ionicons
            // Three kinds of pill, three glyphs:
            //   business-outline → club/federation follow
            //   locate-outline   → discipline follow (crosshair)
            //   navigate-outline → near-you (compass needle, distance context)
            name={iconForReason(reason.type)}
            size={12}
            color={colors.link}
            style={styles.reasonIcon}
          />
          <Text style={styles.reasonText} numberOfLines={1}>
            {reason.name}
            {reason.province !== null && reason.province !== '' ? ` · ${reason.province}` : ''}
          </Text>
        </View>
      ))}
    </View>
  );
}

/**
 * Thin inline card: icon + title + body + one action. Used for the
 * "follow something" and "pick a province" nudges above the feed.
 */
function NudgeCard({
  icon,
  title,
  body,
  actionLabel,
  onPress,
}: {
  icon: React.ComponentProps<typeof Ionicons>['name'];
  title: string;
  body: string;
  actionLabel: string;
  onPress: () => void;
}) {
  return (
    <Pressable
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={`${title}. ${body}. ${actionLabel}.`}
      style={({ pressed }) => [styles.nudge, pressed && styles.nudgePressed]}
    >
      <Ionicons name={icon} size={22} color={colors.link} style={styles.nudgeIcon} />
      <View style={styles.nudgeBody}>
        <Text style={styles.nudgeTitle}>{title}</Text>
        <Text style={styles.nudgeText}>{body}</Text>
        <Text style={styles.nudgeAction}>{actionLabel} →</Text>
      </View>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: colors.page },

  body: { paddingVertical: 20, gap: 24 },

  section: { gap: 12 },
  sectionHead: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-end',
    paddingHorizontal: 16,
  },
  /* Vertical stack used by PersonalisedSection — full-width rows,
     one per match, with the reasons strip sitting flush under its
     row (indented to line up with the row body, not the date block). */
  personalisedList: { gap: 4 },
  personalisedRow: { gap: 6, paddingBottom: 8 },

  ctaSection: { paddingHorizontal: 16, paddingTop: 4 },

  heroGreeting: {
    fontFamily: fonts.body,
    fontSize: 15,
    lineHeight: 21,
    color: colors.onForest,
  },

  sportGrid: { gap: 10, paddingHorizontal: 16 },
  sportRow: { flexDirection: 'row', gap: 10 },
  sportSpacer: { flex: 1 },

  /* ---- Reasons strip under personalised rows ----
     Left-indented to line up with the MatchRow body (date block
     is 52pt wide + 12pt gap + 16pt row padding = 80pt). This keeps
     the pill visually grouped with the match title it describes. */
  reasonsStrip: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
    paddingLeft: 80,
    paddingRight: 16,
    paddingTop: 2,
  },
  reasonPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.tint,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: radius.chip,
    maxWidth: '100%',
  },
  reasonIcon: { marginRight: 4 },
  reasonText: {
    fontFamily: fonts.mono,
    fontSize: 11,
    color: colors.link,
    flexShrink: 1,
  },

  /* ---- "Changed" badge on saved cards ---- */
  changedBadge: {
    position: 'absolute',
    top: -6,
    right: -4,
    backgroundColor: colors.forest,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: radius.chip,
    zIndex: 2,
  },
  changedBadgeText: {
    fontFamily: fonts.monoSemi,
    fontSize: 10,
    color: colors.onForest,
    letterSpacing: 0.5,
  },

  /* ---- Nudge card ---- */
  nudge: {
    flexDirection: 'row',
    backgroundColor: colors.tint,
    borderRadius: radius.card,
    padding: 14,
    marginHorizontal: 16,
    gap: 12,
    alignItems: 'flex-start',
  },
  nudgePressed: { opacity: 0.7 },
  nudgeIcon: { marginTop: 2 },
  nudgeBody: { flex: 1, gap: 2 },
  nudgeTitle: {
    fontFamily: fonts.bodySemi,
    fontSize: 15,
    color: colors.ink,
  },
  nudgeText: {
    fontFamily: fonts.body,
    fontSize: 13,
    color: colors.muted,
  },
  nudgeAction: {
    fontFamily: fonts.monoSemi,
    fontSize: 12,
    color: colors.link,
    marginTop: 4,
  },

  /* ---- Home province picker row ----
     Sits directly under the HeroBand. Mono "Shooting in" label plus a
     tappable chip that opens the province BottomSheet. The chip stays
     in the generic branch only — personalised uses the signed-in
     profile instead. */
  provinceRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 4,
    flexWrap: 'wrap',
  },
  provinceLabel: {
    fontFamily: fonts.monoSemi,
    fontSize: 11,
    letterSpacing: 1.4,
    textTransform: 'uppercase',
    color: colors.link,
  },
  provinceChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingVertical: 6,
    paddingHorizontal: 10,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: colors.chipBorder,
    backgroundColor: colors.card,
  },
  provinceChipPressed: { opacity: 0.7 },
  provinceChipText: {
    fontFamily: fonts.bodySemi,
    fontSize: 13,
    color: colors.ink,
  },

  /* Chip grid used inside the province picker sheet. */
  sheetChipWrap: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
});
