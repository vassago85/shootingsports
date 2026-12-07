package com.shootingsports.android.data.net

import android.content.Context
import android.util.Log
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey
import kotlinx.coroutines.CoroutineDispatcher
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.withContext

/**
 * Sanctum bearer-token store, backed by EncryptedSharedPreferences so
 * the token is encrypted at rest with a key from the Android Keystore.
 *
 * The companion `ss.secure.prefs.xml` file is excluded from cloud
 * backup and device-to-device transfer (`res/xml/backup_rules.xml`
 * and `res/xml/data_extraction_rules.xml`) so a token that went through
 * Backup Service or Smart Switch can't be used off-device.
 *
 * All disk I/O runs on [Dispatchers.IO]. Callers can observe the
 * current token through [tokenFlow] — Compose screens use
 * `collectAsState()` to flip between signed-in and signed-out shells
 * without a manual refresh.
 */
class TokenStore(
    context: Context,
    private val io: CoroutineDispatcher = Dispatchers.IO
) {
    private val appContext = context.applicationContext

    private val prefs by lazy {
        val masterKey = MasterKey.Builder(appContext)
            .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
            .build()

        try {
            EncryptedSharedPreferences.create(
                appContext,
                PREFS_NAME,
                masterKey,
                EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
                EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
            )
        } catch (e: Exception) {
            // Keystore corruption between upgrades is a known AOSP
            // failure mode: nuke the prefs file and recreate so the
            // user can sign back in instead of being locked out.
            Log.w(TAG, "Resetting encrypted token store after keystore error", e)
            appContext.deleteSharedPreferences(PREFS_NAME)
            EncryptedSharedPreferences.create(
                appContext,
                PREFS_NAME,
                masterKey,
                EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
                EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
            )
        }
    }

    private val _tokenFlow = MutableStateFlow(readToken())
    val tokenFlow: StateFlow<String?> = _tokenFlow.asStateFlow()

    private fun readToken(): String? = runCatching { prefs.getString(KEY_TOKEN, null) }.getOrNull()

    suspend fun current(): String? = withContext(io) { readToken() }

    suspend fun save(token: String) {
        withContext(io) {
            prefs.edit().putString(KEY_TOKEN, token).commit()
        }
        _tokenFlow.value = token
    }

    suspend fun clear() {
        withContext(io) {
            prefs.edit().remove(KEY_TOKEN).commit()
        }
        _tokenFlow.value = null
    }

    companion object {
        /**
         * Public so backup_rules.xml / data_extraction_rules.xml
         * stay in sync with the actual prefs filename.
         */
        const val PREFS_NAME = "ss.secure.prefs"
        private const val KEY_TOKEN = "sanctum_token"
        private const val TAG = "TokenStore"
    }
}
