package com.shootingsports.android

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.core.splashscreen.SplashScreen.Companion.installSplashScreen

import com.shootingsports.android.ui.nav.RootNavigation
import com.shootingsports.android.ui.theme.ShootingSportsTheme

/**
 * Single activity hosting the Compose tree. The splash screen is
 * handed off to the system SplashScreen API so cold-launch paints the
 * forest background + lime crosshair before Compose settles.
 *
 * `enableEdgeToEdge()` draws under the system bars so our forest-themed
 * HeroBand can extend behind the status bar on native (BUILD_SPEC
 * §3.1 — iOS equivalent) without the OS painting its own band on top.
 */
class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        installSplashScreen()
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContent {
            ShootingSportsTheme {
                RootNavigation()
            }
        }
    }
}
