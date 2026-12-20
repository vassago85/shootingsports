package za.co.shootingsports.data.preferences

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map

private val Context.userPrefsStore: DataStore<Preferences> by preferencesDataStore(
    name = "user_prefs"
)

/**
 * App-side preferences the shooter owns on-device (NOT secrets).
 * Currently just the Home-screen province picker; feature flags for
 * the personalised Home branch live in [za.co.shootingsports.feature.FeatureFlags].
 */
class UserPreferences(context: Context) {
    private val store = context.applicationContext.userPrefsStore

    val homeProvinceSlug: Flow<String?> = store.data.map { prefs ->
        prefs[KEY_HOME_PROVINCE]?.takeIf { it.isNotBlank() }
    }

    val guestInterestSlug: Flow<String?> = store.data.map { prefs ->
        prefs[KEY_GUEST_INTEREST]?.takeIf { it.isNotBlank() }
    }

    suspend fun setHomeProvince(slug: String?) {
        store.edit { prefs ->
            if (slug.isNullOrBlank()) {
                prefs.remove(KEY_HOME_PROVINCE)
            } else {
                prefs[KEY_HOME_PROVINCE] = slug
            }
        }
    }

    suspend fun setGuestInterest(slug: String?) {
        store.edit { prefs ->
            if (slug.isNullOrBlank()) {
                prefs.remove(KEY_GUEST_INTEREST)
            } else {
                prefs[KEY_GUEST_INTEREST] = slug
            }
        }
    }

    private companion object {
        val KEY_HOME_PROVINCE = stringPreferencesKey("home_province_slug")
        val KEY_GUEST_INTEREST = stringPreferencesKey("guest_interest_slug")
    }
}
