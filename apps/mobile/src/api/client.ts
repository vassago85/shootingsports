import Constants from 'expo-constants';
import { Platform } from 'react-native';

import { clearAuthToken, getAuthToken } from '@/auth/store';

const NATIVE_DEV_BASE_URL = 'http://127.0.0.1:8000';

/**
 * Resolves the API base URL.
 *
 * Precedence:
 *   1. EXPO_PUBLIC_API_URL (inlined at bundle time by Expo). An empty
 *      string is respected and means "same origin" — that's the shape
 *      the Dockerfile `pwa` stage sets so the installed PWA issues
 *      relative /api/v1/* URLs that the browser resolves against
 *      https://shootingsports.co.za (same host as the API).
 *   2. Constants.expoConfig.extra.apiUrl for app.json overrides.
 *   3. Platform-aware default. On web (dev server or any PWA build
 *      where someone forgot to set the env var), fall back to the
 *      current origin — the only value that could possibly work from a
 *      phone's browser. On native, keep the Laragon default so
 *      `npm run ios / android` against a dev build still boots without
 *      extra config.
 */
function resolveBaseUrl(): string {
  const configured =
    process.env.EXPO_PUBLIC_API_URL ??
    (Constants.expoConfig?.extra as { apiUrl?: string } | undefined)?.apiUrl;

  if (typeof configured === 'string') {
    return configured.replace(/\/+$/, '');
  }

  if (Platform.OS === 'web') {
    return '';
  }

  return NATIVE_DEV_BASE_URL;
}

export class ApiError extends Error {
  constructor(
    public status: number,
    message: string,
    public body?: unknown,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

export type RequestInitJson = Omit<RequestInit, 'body' | 'headers'> & {
  body?: unknown;
  headers?: Record<string, string>;
  auth?: boolean;
};

/**
 * Thin JSON fetch wrapper. Bearer token is injected when `auth: true`
 * (or when omitted on `/me/*` calls). Throws ApiError on non-2xx so
 * screens can `.catch()` in one place.
 */
export async function apiFetch<T>(path: string, init: RequestInitJson = {}): Promise<T> {
  const base = resolveBaseUrl();
  const url = `${base}/api/v1${path.startsWith('/') ? path : `/${path}`}`;
  const needsAuth = init.auth ?? path.startsWith('/me');

  const headers: Record<string, string> = {
    Accept: 'application/json',
    ...(init.headers ?? {}),
  };

  if (init.body !== undefined && !(init.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
  }

  let sentToken = false;
  if (needsAuth) {
    const token = await getAuthToken();
    if (token) {
      headers.Authorization = `Bearer ${token}`;
      sentToken = true;
    }
  }

  // `fetch` on React Native throws for every transport-level failure
  // (airplane mode, DNS failure, server unreachable, connection reset)
  // long before it returns a Response. Those are the moments the user
  // most wants a human-readable explanation, so we convert the raw
  // TypeError into an ApiError with status 0 and the exact copy the
  // spec requires for M1d (offline / network).
  let response: Response;
  try {
    response = await fetch(url, {
      ...init,
      headers,
      body:
        init.body === undefined
          ? undefined
          : init.body instanceof FormData
            ? init.body
            : JSON.stringify(init.body),
    });
  } catch {
    throw new ApiError(
      0,
      "Can't reach the server. Check your connection, then try again.",
    );
  }

  const raw = await response.text();
  const parsed: unknown = raw.length > 0 ? safeJsonParse(raw) : undefined;

  if (!response.ok) {
    // A rejected token is dead: drop it so every screen falls back to
    // the signed-out state (M5a) instead of retrying with it forever.
    if (response.status === 401 && sentToken) {
      await clearAuthToken();
    }
    throw new ApiError(response.status, friendlyErrorMessage(response.status, path, parsed), parsed);
  }

  return parsed as T;
}

/**
 * Preferred error source order:
 *   1. The first validation error on any field (`errors.<field>[0]`) —
 *      Laravel's 422 shape, best-fit copy for a form submission.
 *   2. The top-level `message` string — Laravel's default shape for
 *      ValidationException and most authentication exceptions.
 *   3. A hand-written fallback keyed on the HTTP status so the user
 *      never sees `API 500` or `undefined` on a 500/401/403.
 */
function friendlyErrorMessage(status: number, path: string, body: unknown): string {
  if (body !== null && typeof body === 'object') {
    const bag = body as { message?: unknown; errors?: unknown };

    if (bag.errors !== null && typeof bag.errors === 'object') {
      for (const value of Object.values(bag.errors as Record<string, unknown>)) {
        if (Array.isArray(value) && value.length > 0 && typeof value[0] === 'string') {
          return value[0];
        }
      }
    }

    if (typeof bag.message === 'string' && bag.message.length > 0) {
      return bag.message;
    }
  }

  switch (status) {
    case 401:
      return 'Your session has ended. Sign in again.';
    case 403:
      return 'You are not allowed to do that.';
    case 404:
      return 'That page or record is gone.';
    case 429:
      return 'Too many attempts. Wait a moment and try again.';
    case 500:
    case 502:
    case 503:
      return 'The server is having a bad moment. Try again shortly.';
    default:
      return `Something went wrong on ${path}. Try again shortly.`;
  }
}

function safeJsonParse(text: string): unknown {
  try {
    return JSON.parse(text) as unknown;
  } catch {
    return text;
  }
}
