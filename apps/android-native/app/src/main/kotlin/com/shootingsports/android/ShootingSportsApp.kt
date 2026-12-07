package com.shootingsports.android

import android.app.Application

/**
 * Application root. Wiring points (DI container, RevenueCat
 * initialisation, OkHttp client, logging) hang off here as the real
 * features land. See the brief at
 * /cursor/stores/self/docs/android-native-brief.md for the dependency
 * stack this file eventually owns.
 */
class ShootingSportsApp : Application() {
    override fun onCreate() {
        super.onCreate()
    }
}
