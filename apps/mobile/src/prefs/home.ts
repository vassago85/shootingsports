import * as SecureStore from 'expo-secure-store';

/**
 * Non-secret shooter preferences we want to keep across sessions.
 *
 * SecureStore is overkill for preferences, but it is already a
 * project dependency (used by auth tokens) and works on native and
 * web alike, so we use it to avoid pulling in a second KV library
 * just for one field. The values are short (<20 chars) so the
 * keychain limit never comes close.
 *
 * Current entries:
 *   - home_province: Paul's "home" SA province, picked once on the
 *     Home screen and carried into /events fetches + the "SEE ALL →"
 *     deep link to /calendar. Null means "no preference / nationwide".
 */

const HOME_PROVINCE_KEY = 'ss.pref.home_province';

export async function getHomeProvince(): Promise<string | null> {
  try {
    return await SecureStore.getItemAsync(HOME_PROVINCE_KEY);
  } catch {
    // SecureStore can throw if the keychain is unavailable (very
    // rare, but it has happened in past Expo versions on the web
    // target). Treat as "no preference set" so the UI falls back to
    // nationwide instead of crashing the Home screen.
    return null;
  }
}

export async function setHomeProvince(slug: string | null): Promise<void> {
  try {
    if (slug === null || slug === '') {
      await SecureStore.deleteItemAsync(HOME_PROVINCE_KEY);
      return;
    }
    await SecureStore.setItemAsync(HOME_PROVINCE_KEY, slug);
  } catch {
    // Non-fatal: Home still works, the choice just won't survive the
    // next cold start.
  }
}
