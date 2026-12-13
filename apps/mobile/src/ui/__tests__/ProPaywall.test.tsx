import { fireEvent, render, screen, waitFor } from '@testing-library/react-native';

import type { MeProfile, SubscriptionSource } from '@/api/me';

import ProPaywall from '../ProPaywall';

/* ------------------------------------------------------------------ *
 * Mock the billing module. We don't want real SDK calls (or network)
 * in the UI tests — the paywall's job is to pick the right variant
 * based on `me`, call the right billing method on tap, and reload
 * when billing says we're entitled.
 * ------------------------------------------------------------------ */

// Jest hoists jest.mock() above imports but only lets the factory
// reference names prefixed with `mock`. We expose nicer aliases below
// for the test body to use.
const mockConfigurePurchases = jest.fn();
const mockGetProOffering = jest.fn();
const mockPurchasePro = jest.fn();
const mockRestorePurchases = jest.fn();

jest.mock('@/billing/revenuecat', () => ({
  configurePurchases: (...args: unknown[]) => mockConfigurePurchases(...args),
  getProOffering: () => mockGetProOffering(),
  purchasePro: (...args: unknown[]) => mockPurchasePro(...args),
  restorePurchases: () => mockRestorePurchases(),
}));

const configurePurchases = mockConfigurePurchases;
const getProOffering = mockGetProOffering;
const purchasePro = mockPurchasePro;
const restorePurchases = mockRestorePurchases;

jest.mock('expo-web-browser', () => ({
  openBrowserAsync: jest.fn().mockResolvedValue(undefined),
}));

jest.mock('react-native/Libraries/Linking/Linking', () => ({
  openURL: jest.fn().mockResolvedValue(undefined),
}));

function makeMe(overrides: Omit<Partial<MeProfile>, 'subscription'> & {
  subscription?: Partial<MeProfile['subscription']>;
} = {}): MeProfile {
  const { subscription: subOverrides, ...meOverrides } = overrides;

  return {
    id: 1,
    name: 'Shooter',
    email: 'shooter@example.test',
    calendar_slug: null,
    home_province: null,
    home_province_slug: null,
    travel_radius_km: null,
    plan: 'free',
    is_pro: false,
    on_trial: false,
    trial_days_remaining: 0,
    subscription: {
      source: null,
      store_product_id: null,
      manage_url: null,
      cancelled_at: null,
      expires_at: null,
      ...(subOverrides ?? {}),
    },
    capabilities: [],
    has_desk_access: false,
    limits: {
      follows: 3,
      saved_searches: 1,
      attended_events_slots: 3,
      history_months: 6,
      export: false,
      household_profiles: 0,
    },
    usage: { follows: 0, saved_searches: 0, attended_events_slots: 0 },
    remaining: { follows: 3, saved_searches: 1, attended_events_slots: 3 },
    pro_features: [
      {
        key: 'saved_events',
        label: 'Saved matches',
        pro_summary: 'Unlimited saved matches',
        free: '3',
        pro: 'Unlimited',
        used: 1,
        limit: 3,
        at_limit: false,
        every_plan: false,
      },
    ],
    email_prefs: { marketing: false, match_alerts: false, weekly_digest: false, product_updates: false },
    ...meOverrides,
  };
}

function withSource(source: SubscriptionSource, overrides: Partial<MeProfile> = {}): MeProfile {
  return makeMe({
    ...overrides,
    is_pro: true,
    plan: 'pro',
    subscription: { source },
  });
}

beforeEach(() => {
  jest.clearAllMocks();
});

describe('ProPaywall — Free user', () => {
  it('falls back to the website link when IAP is disabled server-side', async () => {
    configurePurchases.mockResolvedValue({ ok: false, reason: 'disabled' });

    await render(<ProPaywall me={makeMe()} onEntitlementChanged={jest.fn()} />);

    await waitFor(() => {
      expect(screen.getByText('Open Pro on the website')).toBeTruthy();
    });
    // The "Subscribe — R45 per month" button must NOT render when RC
    // is disabled; this is what keeps dev builds (Expo Go, web) from
    // crashing on a missing native module.
    expect(screen.queryByText(/Subscribe/)).toBeNull();
  });

  it('falls back to the website link when the RC SDK is unavailable', async () => {
    configurePurchases.mockResolvedValue({ ok: false, reason: 'unavailable' });

    await render(<ProPaywall me={makeMe()} onEntitlementChanged={jest.fn()} />);

    await waitFor(() => {
      expect(screen.getByText('Open Pro on the website')).toBeTruthy();
    });
  });

  it('shows what Pro adds next to the Free usage', async () => {
    configurePurchases.mockResolvedValue({ ok: false, reason: 'disabled' });

    await render(<ProPaywall me={makeMe()} onEntitlementChanged={jest.fn()} />);

    await waitFor(() => {
      expect(screen.getByText('Free: 1 of 3 used')).toBeTruthy();
    });
    expect(screen.getByText('Pro: Unlimited')).toBeTruthy();
  });

  it('shows the Subscribe + Restore buttons when the SDK returns an offering', async () => {
    configurePurchases.mockResolvedValue({ ok: true });
    getProOffering.mockResolvedValue({
      identifier: '$rc_monthly',
      priceString: 'R45.00',
      periodLabel: 'per month',
      productId: 'ss_pro_monthly',
      raw: { id: 'pkg' },
    });

    await render(<ProPaywall me={makeMe()} onEntitlementChanged={jest.fn()} />);

    await waitFor(() => {
      expect(screen.getByText('Subscribe — R45.00 per month')).toBeTruthy();
    });
    expect(screen.getByText('Restore purchases')).toBeTruthy();
  });

  it('reloads the profile after a successful purchase', async () => {
    const onReload = jest.fn();
    configurePurchases.mockResolvedValue({ ok: true });
    getProOffering.mockResolvedValue({
      identifier: '$rc_monthly',
      priceString: 'R45.00',
      periodLabel: 'per month',
      productId: 'ss_pro_monthly',
      raw: { id: 'pkg' },
    });
    purchasePro.mockResolvedValue({ ok: true, entitled: true });

    await render(<ProPaywall me={makeMe()} onEntitlementChanged={onReload} />);

    await waitFor(() => {
      expect(screen.getByText('Subscribe — R45.00 per month')).toBeTruthy();
    });

    fireEvent.press(screen.getByText('Subscribe — R45.00 per month'));

    await waitFor(() => {
      expect(onReload).toHaveBeenCalledTimes(1);
    });
  });
});

describe('ProPaywall — Pro user', () => {
  it('shows Manage on the App Store for iOS subscribers', async () => {
    await render(
      <ProPaywall me={withSource('ios')} onEntitlementChanged={jest.fn()} />,
    );

    expect(screen.getByText('Manage on the App Store')).toBeTruthy();
    expect(screen.getByText('Unlimited saved matches')).toBeTruthy();
    // No price, no Subscribe — we must not offer to re-sell them
    // Pro they already have.
    expect(screen.queryByText(/Subscribe/)).toBeNull();
    // We also must not call the billing SDK for Pro users — the
    // paywall is a pure render in that case.
    expect(configurePurchases).not.toHaveBeenCalled();
  });

  it('shows Manage on Google Play for android subscribers', async () => {
    await render(
      <ProPaywall me={withSource('android')} onEntitlementChanged={jest.fn()} />,
    );

    expect(screen.getByText('Manage on Google Play')).toBeTruthy();
  });

  it('points Paystack-web subscribers at the website', async () => {
    await render(
      <ProPaywall me={withSource('paystack')} onEntitlementChanged={jest.fn()} />,
    );

    expect(screen.getByText('Open on the website')).toBeTruthy();
    expect(screen.queryByText(/Subscribe/)).toBeNull();
  });

  it('treats manual grants the same as Paystack (website-managed)', async () => {
    await render(
      <ProPaywall me={withSource('manual')} onEntitlementChanged={jest.fn()} />,
    );

    expect(screen.getByText('Open on the website')).toBeTruthy();
  });
});

describe('ProPaywall — trial', () => {
  it('shows the Subscribe buttons during a trial (trial users are still is_pro:false)', async () => {
    configurePurchases.mockResolvedValue({ ok: true });
    getProOffering.mockResolvedValue({
      identifier: '$rc_monthly',
      priceString: 'R45.00',
      periodLabel: 'per month',
      productId: 'ss_pro_monthly',
      raw: { id: 'pkg' },
    });

    // The server marks trialists with on_trial:true but is_pro:false
    // until they actually pay, so the paywall treats them like Free
    // users who happen to see a countdown elsewhere.
    const trialMe = makeMe({ on_trial: true, trial_days_remaining: 7 });

    await render(<ProPaywall me={trialMe} onEntitlementChanged={jest.fn()} />);

    await waitFor(() => {
      expect(screen.getByText('Subscribe — R45.00 per month')).toBeTruthy();
    });
  });
});
