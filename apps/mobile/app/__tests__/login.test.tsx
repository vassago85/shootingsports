import { fireEvent, render, screen, waitFor } from '@testing-library/react-native';

import LoginScreen from '../login';

/**
 * M1 Sign in, modal behaviour: close dismisses, a successful sign-in
 * completes a pending save and dismisses, and Forgot password opens
 * the website reset page in the in-app browser.
 */

const mockBack = jest.fn();
const mockReplace = jest.fn();
const mockCanGoBack = jest.fn();
let mockParams: { saveEventId?: string } = {};

jest.mock('expo-router', () => ({
  useRouter: () => ({ back: mockBack, replace: mockReplace, canGoBack: mockCanGoBack }),
  useLocalSearchParams: () => mockParams,
  Stack: { Screen: () => null },
}));

jest.mock('@/api/auth', () => ({ login: jest.fn() }));
jest.mock('@/api/saved-events', () => ({ saveEvent: jest.fn() }));
jest.mock('@/push/register', () => ({ registerForPushNotifications: jest.fn().mockResolvedValue(null) }));
jest.mock('expo-web-browser', () => ({ openBrowserAsync: jest.fn().mockResolvedValue(null) }));
jest.mock('react-native-safe-area-context', () => ({
  useSafeAreaInsets: () => ({ top: 44, bottom: 34, left: 0, right: 0 }),
}));

import * as WebBrowser from 'expo-web-browser';

import { login } from '@/api/auth';
import { saveEvent } from '@/api/saved-events';

const mockLogin = jest.mocked(login);
const mockSaveEvent = jest.mocked(saveEvent);

async function signIn() {
  await fireEvent.changeText(screen.getByPlaceholderText('you@example.com'), 'shooter@example.com');
  await fireEvent.changeText(screen.getByPlaceholderText('Your password'), 'secret-password');
  await fireEvent.press(screen.getByRole('button', { name: 'Sign in' }));
}

beforeEach(() => {
  jest.clearAllMocks();
  mockParams = {};
  mockCanGoBack.mockReturnValue(true);
  mockLogin.mockResolvedValue(undefined as never);
  mockSaveEvent.mockResolvedValue(undefined);
});

it('dismisses the modal from the close button', async () => {
  await render(<LoginScreen />);

  await fireEvent.press(screen.getByRole('button', { name: 'Close' }));

  expect(mockBack).toHaveBeenCalledTimes(1);
});

it('completes a pending save and dismisses after signing in', async () => {
  mockParams = { saveEventId: '42' };
  await render(<LoginScreen />);

  await signIn();

  await waitFor(() => expect(mockBack).toHaveBeenCalledTimes(1));
  expect(mockSaveEvent).toHaveBeenCalledWith(42);
});

it('falls back to Me when there is nothing to dismiss to', async () => {
  mockCanGoBack.mockReturnValue(false);
  await render(<LoginScreen />);

  await signIn();

  await waitFor(() => expect(mockReplace).toHaveBeenCalledWith('/me'));
  expect(mockSaveEvent).not.toHaveBeenCalled();
});

it('opens the website forgot-password page in the in-app browser', async () => {
  await render(<LoginScreen />);

  await fireEvent.press(screen.getByRole('link', { name: 'Reset password on the website' }));

  expect(WebBrowser.openBrowserAsync).toHaveBeenCalledWith('https://shootingsports.co.za/forgot-password');
});
