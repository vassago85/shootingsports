import { fireEvent, render, screen, waitFor } from '@testing-library/react-native';

import HomeScreen from '../index';
import type { EventCard } from '@/api/events';
import type { FeedEntry } from '@/api/me-feed';

/**
 * Home screen state tests — per BUILD_SPEC §3.2 M2 states + M2e.
 *
 * Signed-out branch (M2a–M2d):
 *   M2a Loading   — HeroBand + centred Spinner
 *   M2b Empty     — HeroBand + EmptyState (calendar-outline)
 *   M2c Error     — HeroBand + ErrorRow + "Browse the full calendar"
 *   M2d Populated — HeroBand + sections + ghost button
 *
 * Signed-in branch (M2e):
 *   · "For you / What's on" eyebrow + H1 when has_follows:true
 *   · Nudge card when has_follows:false (still generic layout)
 *   · needs_province nudge when the user follows a discipline but no province
 *   · Reasons strips appear under personalised cards
 *
 * Expo Router hooks and both APIs are mocked. The real useFocusEffect
 * is a no-op outside a tab navigator — we replace it with a plain
 * useEffect so the data fetch still runs when the component mounts.
 */

const mockRouterPush = jest.fn();
const mockRouterReplace = jest.fn();

jest.mock('expo-router', () => {
  const React = require('react');
  return {
    useRouter: () => ({ push: mockRouterPush, replace: mockRouterReplace }),
    useFocusEffect: (cb: () => void) => React.useEffect(cb, []),
  };
});

jest.mock('@/api/events', () => ({
  listEvents: jest.fn(),
}));

jest.mock('@/api/me-feed', () => ({
  fetchMeFeed: jest.fn(),
}));

jest.mock('@/api/disciplines', () => ({
  ...jest.requireActual('@/api/disciplines'),
  listDisciplines: jest.fn(),
}));

jest.mock('@/auth/store', () => ({
  getAuthToken: jest.fn(),
}));

jest.mock('@/flags', () => ({
  isHomePersonalisedEnabled: jest.fn(),
}));

// Home province picker reads/writes SecureStore via src/prefs/home.
// Stub both functions so the tests don't hit the real keychain and
// so a fresh render always starts with no saved preference.
jest.mock('@/prefs/home', () => ({
  getHomeProvince: jest.fn().mockResolvedValue(null),
  setHomeProvince: jest.fn().mockResolvedValue(undefined),
}));

jest.mock('react-native-safe-area-context', () => ({
  useSafeAreaInsets: () => ({ top: 44, bottom: 34, left: 0, right: 0 }),
  SafeAreaProvider: ({ children }: { children: React.ReactNode }) => children,
}));

import { Discipline, listDisciplines } from '@/api/disciplines';
import { listEvents } from '@/api/events';
import { fetchMeFeed } from '@/api/me-feed';
import { getAuthToken } from '@/auth/store';
import { isHomePersonalisedEnabled } from '@/flags';
import { greetingFor } from '@/home/greeting';

const mockListDisciplines = jest.mocked(listDisciplines);
const mockListEvents = jest.mocked(listEvents);
const mockFetchMeFeed = jest.mocked(fetchMeFeed);
const mockGetAuthToken = jest.mocked(getAuthToken);
const mockIsHomePersonalisedEnabled = jest.mocked(isHomePersonalisedEnabled);

beforeEach(() => {
  mockListEvents.mockReset();
  mockFetchMeFeed.mockReset();
  mockGetAuthToken.mockReset();
  mockIsHomePersonalisedEnabled.mockReset();
  mockRouterPush.mockReset();
  mockRouterReplace.mockReset();
  mockListDisciplines.mockReset();
  mockListDisciplines.mockResolvedValue([]);
  // Default off, matching production. Signed-in M2e tests opt in.
  mockIsHomePersonalisedEnabled.mockReturnValue(false);
});

/* ============================================================
 * Signed-out branch (M2a–M2d)
 * ========================================================= */

describe('HomeScreen — signed out', () => {
  beforeEach(() => {
    mockGetAuthToken.mockResolvedValue(null);
  });

  it('M2a: shows the loading spinner while the fetch is in flight', async () => {
    mockListEvents.mockImplementation(() => new Promise(() => {}));

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByLabelText('Loading matches')).toBeTruthy();
    });
  });

  it('M2b: shows the empty state when the API returns zero rows', async () => {
    mockListEvents.mockResolvedValue({ events: [], count: 0, suggestion: null });

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText(/No upcoming matches yet/i)).toBeTruthy();
    });
  });

  it('M2c: shows the error row + Browse ghost when the fetch rejects', async () => {
    mockListEvents.mockRejectedValue(new Error('Network down'));

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText(/Couldn't load matches/i)).toBeTruthy();
    });
    expect(screen.getByText(/Browse the full calendar/i)).toBeTruthy();
  });

  it('uses the generic "National calendar / Upcoming matches" hero copy', async () => {
    mockListEvents.mockResolvedValue({ events: [], count: 0, suggestion: null });

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText('National calendar')).toBeTruthy();
      expect(screen.getByText('Upcoming matches')).toBeTruthy();
    });
  });

  it('greets by time of day under the generic hero', async () => {
    mockListEvents.mockResolvedValue({ events: [], count: 0, suggestion: null });

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText(new RegExp(`^${greetingFor(new Date())}\\. `))).toBeTruthy();
    });
  });

  it('labels the AI header photo as illustrative', async () => {
    mockListEvents.mockResolvedValue({ events: [], count: 0, suggestion: null });

    await render(<HomeScreen />);

    expect(await screen.findByText('Illustrative photo', { includeHiddenElements: true })).toBeTruthy();
  });

  it('shows "Explore by sport" photo tiles that open the Calendar for that sport', async () => {
    mockListEvents.mockResolvedValue({ events: [sampleEvent()], count: 1, suggestion: null });
    mockListDisciplines.mockResolvedValue([
      sampleDiscipline({ slug: 'trap', name: 'Trap', upcoming_count: 46 }),
      sampleDiscipline({ slug: 'ipsc-practical', name: 'IPSC', upcoming_count: 7 }),
    ]);

    await render(<HomeScreen />);

    expect(await screen.findByText('Explore by sport')).toBeTruthy();
    expect(screen.getAllByTestId('sport-tile-photo')).toHaveLength(2);

    fireEvent.press(screen.getByRole('button', { name: 'IPSC, 7 upcoming' }));
    expect(mockRouterPush).toHaveBeenCalledWith({
      pathname: '/calendar',
      params: { discipline: 'ipsc-practical' },
    });
  });

  it('leaves the sports section out when no sport has a photo', async () => {
    mockListEvents.mockResolvedValue({ events: [sampleEvent()], count: 1, suggestion: null });
    mockListDisciplines.mockResolvedValue([
      sampleDiscipline({ slug: 'trap', name: 'Trap', upcoming_count: 46, photo_url: null }),
    ]);

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText('WC Provincial')).toBeTruthy();
    });
    expect(screen.queryByText('Explore by sport')).toBeNull();
  });

  it('does NOT show the "Follow a club" nudge when signed out', async () => {
    mockListEvents.mockResolvedValue({ events: [sampleEvent()], count: 1, suggestion: null });

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.queryByText(/Follow a club or discipline/i)).toBeNull();
    });
  });
});

/* ============================================================
 * Signed-in branch with the M2e flag OFF (production default)
 * ========================================================= */

describe('HomeScreen — signed in with M2e flag OFF (default)', () => {
  beforeEach(() => {
    mockGetAuthToken.mockResolvedValue('mock-token');
    // Flag defaults to false in the top-level beforeEach, kept
    // explicit here for the reader.
    mockIsHomePersonalisedEnabled.mockReturnValue(false);
  });

  it('does not call /me/feed when the flag is off', async () => {
    mockListEvents.mockResolvedValue({ events: [sampleEvent()], count: 1, suggestion: null });

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText('WC Provincial')).toBeTruthy();
    });
    expect(mockFetchMeFeed).not.toHaveBeenCalled();
  });

  it('still uses the generic "National calendar" hero when signed in but flag off', async () => {
    mockListEvents.mockResolvedValue({ events: [sampleEvent()], count: 1, suggestion: null });

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText('National calendar')).toBeTruthy();
      expect(screen.queryByText('For you')).toBeNull();
    });
  });
});

/* ============================================================
 * Signed-in branch (M2e)
 * ========================================================= */

describe('HomeScreen — signed in with M2e flag ON', () => {
  beforeEach(() => {
    mockGetAuthToken.mockResolvedValue('mock-token');
    mockIsHomePersonalisedEnabled.mockReturnValue(true);
  });

  it('shows the "For you / What\'s on" hero when has_follows is true', async () => {
    mockFetchMeFeed.mockResolvedValue(
      makeFeed({ next_30_days: [sampleFeedEntry()] }, { has_follows: true, has_home_venue: true }),
    );

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText('For you')).toBeTruthy();
      expect(screen.getByText("What's on")).toBeTruthy();
    });
  });

  it('renders the Saved section (with a Changed badge when flagged)', async () => {
    mockFetchMeFeed.mockResolvedValue(
      makeFeed(
        { saved: [{ ...sampleEvent(), id: 42, title: 'Steel Sunday', changed: true }] },
        { has_follows: true, has_home_venue: true },
      ),
    );

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText('Saved')).toBeTruthy();
      expect(screen.getByText('Steel Sunday')).toBeTruthy();
      expect(screen.getByText('CHANGED')).toBeTruthy();
    });
  });

  it('renders reasons strips under personalised cards', async () => {
    mockFetchMeFeed.mockResolvedValue(
      makeFeed({ next_30_days: [sampleFeedEntry()] }, { has_follows: true, has_home_venue: true }),
    );

    await render(<HomeScreen />);

    await waitFor(() => {
      // Reason text is `${name} · ${province}` — matches "SAPRF · Gauteng".
      expect(screen.getByText(/SAPRF · Gauteng/i)).toBeTruthy();
    });
  });

  it('renders the Near-you section with distance pills when near_you has entries', async () => {
    const nearYouEntry = {
      ...sampleEvent(),
      id: 99,
      title: 'Local Steel Challenge',
      reasons: [
        {
          type: 'near_you' as const,
          name: '42 km from Alberton Range',
          province: null,
          distance_km: 42,
        },
      ],
    };
    mockFetchMeFeed.mockResolvedValue(
      makeFeed({ near_you: [nearYouEntry] }, { has_follows: true, has_home_venue: true }),
    );

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText('Near you')).toBeTruthy();
      expect(screen.getByText('Local Steel Challenge')).toBeTruthy();
      expect(screen.getByText(/42 km from Alberton Range/i)).toBeTruthy();
    });
  });

  it('shows the "Pick a home range" nudge when has_home_venue is false', async () => {
    mockFetchMeFeed.mockResolvedValue(
      makeFeed({}, { has_follows: true, has_home_venue: false }),
    );

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText(/Pick a home range/i)).toBeTruthy();
    });
  });

  it('shows the "Pick your home province" nudge when needs_province is true', async () => {
    mockFetchMeFeed.mockResolvedValue(
      makeFeed({}, { has_follows: true, needs_province: true, has_home_venue: true }),
    );

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText(/Pick your home province/i)).toBeTruthy();
    });
  });

  it('falls back to the generic layout + nudge when has_follows is false', async () => {
    mockFetchMeFeed.mockResolvedValue(
      makeFeed({}, { has_follows: false, has_home_venue: true }),
    );
    mockListEvents.mockResolvedValue({ events: [sampleEvent()], count: 1, suggestion: null });

    await render(<HomeScreen />);

    // has_follows=false lands in the personalised branch's guard
    // (which also renders the nudge). The server returns empty
    // buckets so we just see the nudge + the "Browse" CTA.
    await waitFor(() => {
      expect(screen.getByText(/Follow a club or discipline/i)).toBeTruthy();
    });
  });

  it('falls back to generic events + inline error when /me/feed fails', async () => {
    mockFetchMeFeed.mockRejectedValue(new Error('server glitch'));
    mockListEvents.mockResolvedValue({ events: [sampleEvent()], count: 1, suggestion: null });

    await render(<HomeScreen />);

    await waitFor(() => {
      // The generic layout should appear with our sample event.
      expect(screen.getByText('WC Provincial')).toBeTruthy();
    });
  });
});

/* ============================================================
 * Fixtures
 * ========================================================= */

function sampleEvent(): EventCard {
  // Dynamic start date keeps the event inside bucketEvents's
  // next-30-days window regardless of when the test runs — the
  // earlier hard-coded 2026-10-31 silently fell out of the window
  // on 1 Nov 2026 and the generic-render assertions started
  // reporting "WC Provincial not in the DOM" through no fault of
  // the code under test.
  const futureStart = new Date();
  futureStart.setDate(futureStart.getDate() + 20);
  futureStart.setHours(10, 0, 0, 0);

  return {
    id: 1,
    slug: 'wc-provincial',
    title: 'WC Provincial',
    starts_at: futureStart.toISOString(),
    ends_at: null,
    all_day: true,
    level: 'provincial',
    status: 'entries_open',
    entry_url: null,
    entry_fee_cents: 80000,
    member_fee_cents: null,
    location_label: 'Atlantis · WC',
    banner_url: null,
    url: 'https://example.test/events/x',
    novice_friendly: false,
    venue: null,
    host: {
      name: 'SAPRF',
      organisation: {
        slug: 'saprf',
        name: 'South African Precision Rifle Federation',
        short_name: 'SAPRF',
        logo_url: null,
      },
    },
    disciplines: [],
    last_material_change_at: null,
  };
}

function sampleDiscipline(partial: Partial<Discipline>): Discipline {
  return {
    id: 1,
    slug: 'x',
    name: 'X',
    display_name: 'X',
    family: 'shotgun',
    family_label: 'Shotgun',
    short_blurb: null,
    parent_id: null,
    upcoming_count: 1,
    url: 'https://example.test/disciplines/x',
    photo_url: 'https://example.test/images/disciplines/x.jpg',
    ...partial,
  };
}

function sampleFeedEntry(): FeedEntry {
  return {
    ...sampleEvent(),
    reasons: [{ type: 'club', name: 'SAPRF', province: 'Gauteng' }],
  };
}

/* ============================================================
 * SEE ALL → shortcuts carry the matching date filter
 * (regression for 1 Dec 2026 retest: tapping "SEE ALL" under
 * "This weekend" previously dropped the user on an unfiltered
 * calendar — now it deep-links to ?date=this-weekend so the
 * calendar reproduces the Home section.)
 * ========================================================= */

/**
 * Build an EventCard with `starts_at` set to the supplied day offset
 * from today at 10:00 UTC. Lets the See-all tests populate the
 * weekend and next-30-days buckets without caring what day the test
 * actually runs on.
 */
function eventAtDayOffset(id: number, slug: string, title: string, daysFromToday: number): EventCard {
  const d = new Date();
  d.setDate(d.getDate() + daysFromToday);
  d.setHours(10, 0, 0, 0);
  return {
    ...sampleEvent(),
    id,
    slug,
    title,
    starts_at: d.toISOString(),
    ends_at: null,
  };
}

describe('HomeScreen — See all shortcuts carry the right date filter', () => {
  beforeEach(() => {
    mockGetAuthToken.mockResolvedValue(null);
  });

  it('pushes /calendar?date=this-weekend when "SEE ALL" under This weekend is tapped', async () => {
    // Saturday of this week + a match 10 days out so both sections
    // render. bucketEvents reads today's Fri–Sun window dynamically,
    // so building dates from `now` keeps the test stable regardless
    // of the day CI runs it.
    const now = new Date();
    const dayOfWeek = now.getDay(); // 0 Sun … 6 Sat
    const daysToSaturday = (6 - dayOfWeek + 7) % 7 || 7;

    mockListEvents.mockResolvedValue({
      events: [
        eventAtDayOffset(1, 'weekend-event', 'Weekend Match', daysToSaturday),
        eventAtDayOffset(2, 'next30-event', 'Future Match', 20),
      ],
      count: 2,
      suggestion: null,
    });

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText('This weekend')).toBeTruthy();
    });

    // There are two "See all →" buttons on the page (one per
    // section). getAllByText + index: the first lives under the
    // This weekend section because bucketEvents emits weekend first.
    const seeAllButtons = screen.getAllByText('See all →');
    fireEvent.press(seeAllButtons[0]);

    expect(mockRouterPush).toHaveBeenCalledWith({
      pathname: '/calendar',
      params: { date: 'this-weekend' },
    });
  });

  it('pushes /calendar?date=next-30 when "SEE ALL" under Next 30 days is tapped', async () => {
    const now = new Date();
    const dayOfWeek = now.getDay();
    const daysToSaturday = (6 - dayOfWeek + 7) % 7 || 7;

    mockListEvents.mockResolvedValue({
      events: [
        eventAtDayOffset(1, 'weekend-event', 'Weekend Match', daysToSaturday),
        eventAtDayOffset(2, 'next30-event', 'Future Match', 20),
      ],
      count: 2,
      suggestion: null,
    });

    await render(<HomeScreen />);

    await waitFor(() => {
      expect(screen.getByText('Next 30 days')).toBeTruthy();
    });

    const seeAllButtons = screen.getAllByText('See all →');
    // Second "See all →" belongs to the Next 30 days section.
    fireEvent.press(seeAllButtons[1]);

    expect(mockRouterPush).toHaveBeenCalledWith({
      pathname: '/calendar',
      params: { date: 'next-30' },
    });
  });
});

/**
 * Full `/me/feed` response shape. Each test overrides only the
 * buckets / meta flags it cares about; everything else is set to
 * the "nothing to show" neutral default.
 */
function makeFeed(
  dataOverrides: Partial<{
    saved: EventCard[];
    this_weekend: FeedEntry[];
    near_you: FeedEntry[];
    next_30_days: FeedEntry[];
  }> = {},
  metaOverrides: Partial<{
    has_follows: boolean;
    needs_province: boolean;
    has_home_venue: boolean;
  }> = {},
) {
  return {
    data: {
      saved: [],
      this_weekend: [],
      near_you: [],
      next_30_days: [],
      ...dataOverrides,
    },
    meta: {
      has_follows: false,
      needs_province: false,
      has_home_venue: false,
      ...metaOverrides,
    },
  };
}
