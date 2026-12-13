import { fireEvent, render, screen } from '@testing-library/react-native';
import { Alert } from 'react-native';

import { ApiError } from '@/api/client';

import MatchDetail from '../MatchDetail';

/**
 * R1 / R2: a signed-out shooter tapping Save is sent to Sign in with
 * the match id so the save completes after signing in; a signed-in
 * shooter saves in place.
 */

const mockPush = jest.fn();

jest.mock('expo-router', () => {
  const React = require('react');
  return {
    useRouter: () => ({ push: mockPush, back: jest.fn(), replace: jest.fn(), canGoBack: () => true }),
    useLocalSearchParams: () => ({ slug: 'test-match' }),
    useFocusEffect: (cb: () => void) => React.useEffect(cb, []),
    Stack: { Screen: () => null },
  };
});

jest.mock('@/api/events', () => ({ fetchEvent: jest.fn() }));
jest.mock('@/api/saved-events', () => ({
  listSavedEvents: jest.fn(),
  saveEvent: jest.fn(),
  unsaveEvent: jest.fn(),
}));
jest.mock('@/auth/store', () => ({ getAuthToken: jest.fn() }));
jest.mock('expo-web-browser', () => ({ openBrowserAsync: jest.fn() }));
jest.mock('expo-linking', () => ({ openURL: jest.fn() }));
jest.mock('react-native-safe-area-context', () => ({
  useSafeAreaInsets: () => ({ top: 44, bottom: 34, left: 0, right: 0 }),
}));

import { fetchEvent } from '@/api/events';
import { listSavedEvents, saveEvent } from '@/api/saved-events';
import { getAuthToken } from '@/auth/store';

const mockFetchEvent = jest.mocked(fetchEvent);
const mockListSavedEvents = jest.mocked(listSavedEvents);
const mockSaveEvent = jest.mocked(saveEvent);
const mockGetAuthToken = jest.mocked(getAuthToken);

const fakeEvent = {
  id: 7,
  slug: 'test-match',
  title: 'Test Match Title',
  url: 'https://example.test/events/test-match',
  starts_at: '2027-02-06T00:00:00+02:00',
  ends_at: null,
  location_label: 'Test Range, Test Province',
  description: null,
  banner_url: null,
  disciplines: [],
  venue: null,
  venues: [],
  host: null,
};

beforeEach(() => {
  jest.clearAllMocks();
  mockFetchEvent.mockResolvedValue(fakeEvent as never);
  mockListSavedEvents.mockResolvedValue([]);
  mockSaveEvent.mockResolvedValue(undefined);
});

it('sends a signed-out shooter to Sign in with the match to save', async () => {
  mockGetAuthToken.mockResolvedValue(null);
  await render(<MatchDetail parentTitle="Calendar" parentHref="/calendar" />);

  await fireEvent.press(await screen.findByRole('button', { name: 'Save match' }));

  expect(mockPush).toHaveBeenCalledWith({ pathname: '/login', params: { saveEventId: '7' } });
  expect(mockSaveEvent).not.toHaveBeenCalled();
});

it('saves in place for a signed-in shooter', async () => {
  mockGetAuthToken.mockResolvedValue('token');
  await render(<MatchDetail parentTitle="Home" parentHref="/" />);

  await fireEvent.press(await screen.findByRole('button', { name: 'Save match' }));

  expect(mockSaveEvent).toHaveBeenCalledWith(7);
  expect(mockPush).not.toHaveBeenCalled();
});

const sportWithPhoto = {
  id: 3,
  slug: 'ipsc-practical',
  name: 'IPSC',
  photo_url: 'https://example.test/images/disciplines/ipsc-practical.jpg',
};

it('puts the sport photo behind the title when the match has no poster', async () => {
  mockGetAuthToken.mockResolvedValue(null);
  mockFetchEvent.mockResolvedValue({ ...fakeEvent, disciplines: [sportWithPhoto] } as never);
  await render(<MatchDetail parentTitle="Calendar" parentHref="/calendar" />);

  expect(await screen.findByTestId('hero-band-photo')).toBeTruthy();
  expect(screen.getByText('Test Match Title')).toBeTruthy();
  expect(screen.queryByText('Illustrative photo', { includeHiddenElements: true })).toBeNull();
});

it('labels the borrowed sport photo when it is one of our AI photos', async () => {
  mockGetAuthToken.mockResolvedValue(null);
  mockFetchEvent.mockResolvedValue({
    ...fakeEvent,
    disciplines: [{ ...sportWithPhoto, photo_is_illustrative: true }],
  } as never);
  await render(<MatchDetail parentTitle="Calendar" parentHref="/calendar" />);

  expect(await screen.findByText('Illustrative photo', { includeHiddenElements: true })).toBeTruthy();
});

it('keeps the plain hero when the match has its own poster', async () => {
  mockGetAuthToken.mockResolvedValue(null);
  mockFetchEvent.mockResolvedValue({
    ...fakeEvent,
    banner_url: 'https://example.test/poster.jpg',
    disciplines: [sportWithPhoto],
  } as never);
  await render(<MatchDetail parentTitle="Calendar" parentHref="/calendar" />);

  expect(await screen.findByText('Test Match Title')).toBeTruthy();
  expect(screen.queryByTestId('hero-band-photo')).toBeNull();
});

it('tells the shooter that Shooting Sports does not confirm match dates', async () => {
  mockGetAuthToken.mockResolvedValue(null);
  await render(<MatchDetail parentTitle="Calendar" parentHref="/calendar" />);

  expect(
    await screen.findByText(/Match dates and details come from the organisers\. Shooting Sports does not confirm them\./),
  ).toBeTruthy();
});

it('explains the Free saved-match limit and offers the Pro list', async () => {
  const alertSpy = jest.spyOn(Alert, 'alert').mockImplementation(() => undefined);
  mockGetAuthToken.mockResolvedValue('token');
  mockSaveEvent.mockRejectedValue(
    new ApiError(403, 'Saved match limit reached on your current plan.', { code: 'saved_events_limit' }),
  );
  await render(<MatchDetail parentTitle="Home" parentHref="/" />);

  await fireEvent.press(await screen.findByRole('button', { name: 'Save match' }));

  expect(alertSpy).toHaveBeenCalledWith(
    'Free saved-match limit reached',
    'Pro removes the limit. See what Pro adds on the Me tab.',
    expect.arrayContaining([expect.objectContaining({ text: 'See Pro' })]),
  );
  alertSpy.mockRestore();
});
