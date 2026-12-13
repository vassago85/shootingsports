import { ApiError, apiFetch } from '../client';

/**
 * Spec §3.3: a 401 on an authenticated request clears the stored
 * token so every screen falls back to the signed-out state.
 */

jest.mock('@/auth/store', () => ({
  getAuthToken: jest.fn(),
  clearAuthToken: jest.fn(),
}));

import { clearAuthToken, getAuthToken } from '@/auth/store';

const mockGetAuthToken = jest.mocked(getAuthToken);
const mockClearAuthToken = jest.mocked(clearAuthToken);

function respondWith(status: number, body: unknown) {
  globalThis.fetch = jest.fn().mockResolvedValue({
    ok: status >= 200 && status < 300,
    status,
    text: async () => JSON.stringify(body),
  }) as unknown as typeof fetch;
}

beforeEach(() => {
  mockGetAuthToken.mockReset();
  mockClearAuthToken.mockReset();
});

it('clears the stored token when an authenticated request returns 401', async () => {
  mockGetAuthToken.mockResolvedValue('dead-token');
  respondWith(401, { message: 'Unauthenticated.' });

  await expect(apiFetch('/me')).rejects.toMatchObject({ status: 401 });
  expect(mockClearAuthToken).toHaveBeenCalledTimes(1);
});

it('keeps the token when the 401 came from a request that sent none', async () => {
  mockGetAuthToken.mockResolvedValue(null);
  respondWith(401, { message: 'Unauthenticated.' });

  await expect(apiFetch('/me')).rejects.toBeInstanceOf(ApiError);
  expect(mockClearAuthToken).not.toHaveBeenCalled();
});

it('keeps the token on other errors', async () => {
  mockGetAuthToken.mockResolvedValue('live-token');
  respondWith(500, {});

  await expect(apiFetch('/me')).rejects.toMatchObject({ status: 500 });
  expect(mockClearAuthToken).not.toHaveBeenCalled();
});
