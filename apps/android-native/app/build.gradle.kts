import java.io.File
import java.util.Properties

plugins {
    alias(libs.plugins.android.application)
    // AGP 9 registers the kotlin extension itself. Applying
    // org.jetbrains.kotlin.android on top of that fails configuration
    // with "extension already registered with that name".
    alias(libs.plugins.kotlin.compose)
    alias(libs.plugins.kotlin.serialization)
    // Firebase (google-services) is pre-wired but kept OFF until a
    // google-services.json lands under app/. The plugin block below
    // is intentionally commented out so a fresh checkout builds
    // without the Firebase config file — flip it on when push ships.
    // alias(libs.plugins.google.services)
}

android {
    namespace = "za.co.shootingsports"
    // Compose BOM 2026.12 resolves animation / foundation / ui 1.13.1
    // which demand compileSdk 37.1 (API 37 minor release 1).
    compileSdk = 37
    compileSdkMinor = 1

    defaultConfig {
        // Reverse-DNS of the production domain shootingsports.co.za,
        // matching the platform owner's convention (e.g. za.co.deadcenter).
        applicationId = "za.co.shootingsports"
        minSdk = 26
        targetSdk = 37
        versionCode = 1
        versionName = "0.1.0"

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"
        vectorDrawables { useSupportLibrary = true }

        // Manifest placeholder for the Google Maps API key. Read, in
        // order, from:
        //   1. local.properties ← MAPS_API_KEY (the per-dev checkout file)
        //   2. the Gradle property MAPS_API_KEY (passed via -P or in
        //      gradle.properties — handy for GitHub Actions secrets)
        //   3. the env var GOOGLE_MAPS_ANDROID_API_KEY (EAS / generic CI)
        // See apps/android-native/README.md for the step-by-step.
        val mapsKey: String = run {
            val localPropsFile = rootProject.file("local.properties")
            val localProps = Properties().apply {
                if (localPropsFile.exists()) {
                    localPropsFile.inputStream().use { load(it) }
                }
            }
            localProps.getProperty("MAPS_API_KEY")
                ?: (project.findProperty("MAPS_API_KEY") as String?)
                ?: System.getenv("GOOGLE_MAPS_ANDROID_API_KEY")
                ?: ""
        }
        manifestPlaceholders["MAPS_API_KEY"] = mapsKey

        // Per-dev API override. Leave unset to hit production
        // (https://shootingsports.co.za). Set DEV_API_BASE_URL in
        // local.properties to point the debug build at Laragon or an
        // ngrok tunnel — the release build always uses production.
        //   DEV_API_BASE_URL=http://10.0.2.2:8000
        // (10.0.2.2 is the emulator's loopback to the host.)
        val devApiBaseUrl: String = run {
            val localPropsFile = rootProject.file("local.properties")
            val localProps = Properties().apply {
                if (localPropsFile.exists()) {
                    localPropsFile.inputStream().use { load(it) }
                }
            }
            localProps.getProperty("DEV_API_BASE_URL").orEmpty()
        }
        buildConfigField("String", "DEV_API_BASE_URL", "\"$devApiBaseUrl\"")
    }

    // Release signing: opt-in via local.properties so the shippable
    // AAB is NEVER accidentally signed with the public debug keystore.
    // Set these four properties in apps/android-native/local.properties
    // (or inject them in CI) to produce a Play-upload-signed release:
    //
    //   RELEASE_KEYSTORE_FILE=/abs/path/to/keystore.jks
    //   RELEASE_KEYSTORE_PASSWORD=...
    //   RELEASE_KEY_ALIAS=upload
    //   RELEASE_KEY_PASSWORD=...
    //
    // Without them, `assembleRelease` fails with a clear message; the
    // debug build type is unaffected.
    val releaseSigning = loadReleaseSigningProperties(rootProject.file("local.properties"))
    if (releaseSigning != null) {
        signingConfigs {
            create("release") {
                storeFile = releaseSigning.keystore
                storePassword = releaseSigning.storePassword
                keyAlias = releaseSigning.keyAlias
                keyPassword = releaseSigning.keyPassword
            }
        }
    }

    buildTypes {
        release {
            isMinifyEnabled = true
            isShrinkResources = true
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
            // Apply the release signing config only when the
            // local.properties entries are present. When they're not,
            // `signingConfig` stays null and AGP fails `assembleRelease`
            // / `bundleRelease` at build time with a clear message.
            // See apps/android-native/README.md → Release signing.
            if (releaseSigning != null) {
                signingConfig = signingConfigs.getByName("release")
            }
            // Ship native debug symbols for any NDK code we ship so
            // Play Console crash / ANR reports deobfuscate frames
            // instead of showing hex offsets. "SYMBOL_TABLE" keeps
            // function names; "FULL" also keeps debug info (larger
            // AAB, deeper stacks).
            //
            // NOTE: this only affects native code THIS project compiles
            // via the NDK. Transitive AAR .so files (androidx.graphics.
            // path, datastore_shared_counter) ship pre-stripped by
            // their publisher, so Play Console may still warn about
            // missing symbols for those libs — informational only,
            // non-blocking, and nothing the build can do about it.
            ndk {
                debugSymbolLevel = "SYMBOL_TABLE"
            }
        }
        debug {
            applicationIdSuffix = ".debug"
            versionNameSuffix = "-debug"
        }
    }

    // Fail fast and loud when a Release task runs without a configured
    // upload keystore, rather than letting AGP produce an unsigned APK.
    gradle.taskGraph.whenReady {
        val requestsRelease = allTasks.any { task ->
            val n = task.name
            n == "assembleRelease" || n == "bundleRelease" || n == ":app:assembleRelease" || n == ":app:bundleRelease"
        }
        if (requestsRelease && releaseSigning == null) {
            throw GradleException(
                "Release signing is not configured. Add RELEASE_KEYSTORE_FILE, " +
                    "RELEASE_KEYSTORE_PASSWORD, RELEASE_KEY_ALIAS and RELEASE_KEY_PASSWORD " +
                    "to apps/android-native/local.properties (or inject them in CI). See " +
                    "apps/android-native/README.md for the step-by-step."
            )
        }
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    // Kotlin's jvmTarget is set via `kotlin { jvmToolchain(17) }` below
    // (AGP 9.x deprecates the inline `android.kotlinOptions {}` block).

    buildFeatures {
        compose = true
        buildConfig = true
    }

    packaging {
        resources {
            excludes += "/META-INF/{AL2.0,LGPL2.1}"
        }
    }

    sourceSets {
        named("main") {
            java.srcDirs("src/main/kotlin")
        }
        named("test") {
            java.srcDirs("src/test/kotlin")
        }
        named("androidTest") {
            java.srcDirs("src/androidTest/kotlin")
        }
    }
}

// Pin Java and Kotlin compile tasks to JDK 17 regardless of the JDK
// used to launch Gradle. Combined with
// org.gradle.java.installations.auto-download=true (gradle.properties)
// and the Foojay resolver plugin (settings.gradle.kts), Gradle will
// download a matching JDK on first sync if the machine lacks one.
java {
    toolchain {
        languageVersion.set(JavaLanguageVersion.of(17))
    }
}

kotlin {
    jvmToolchain(17)
}

dependencies {
    // Core + lifecycle + activity
    implementation(libs.androidx.core.ktx)
    implementation(libs.androidx.lifecycle.runtime.ktx)
    implementation(libs.androidx.lifecycle.viewmodel.compose)
    implementation(libs.androidx.lifecycle.runtime.compose)
    implementation(libs.androidx.activity.compose)
    implementation(libs.androidx.splashscreen)

    // Compose BOM aligns every androidx.compose:* version in one place.
    implementation(platform(libs.androidx.compose.bom))
    implementation(libs.androidx.compose.ui)
    implementation(libs.androidx.compose.ui.graphics)
    implementation(libs.androidx.compose.ui.tooling.preview)
    implementation(libs.androidx.compose.ui.text.google.fonts)
    implementation(libs.androidx.compose.material3)
    implementation(libs.androidx.compose.material.icons.extended)
    debugImplementation(libs.androidx.compose.ui.tooling)

    // Navigation
    implementation(libs.androidx.navigation.compose)

    // Coroutines + JSON
    implementation(libs.kotlinx.coroutines.android)
    implementation(libs.kotlinx.serialization.json)

    // Retrofit + OkHttp
    implementation(libs.retrofit)
    implementation(libs.retrofit.kotlinx.serialization)
    implementation(libs.okhttp)
    implementation(libs.okhttp.logging.interceptor)

    // Images
    implementation(libs.coil.compose)
    implementation(libs.coil.network.okhttp)

    // Storage
    implementation(libs.androidx.datastore.preferences)
    implementation(libs.androidx.security.crypto)

    // External pages (Custom Tabs)
    implementation(libs.androidx.browser)

    // Maps
    implementation(libs.maps.compose)
    implementation(libs.play.services.maps)

    // In-app purchases
    implementation(libs.revenuecat)

    // Push — declared but not initialised until google-services.json lands.
    implementation(platform(libs.firebase.bom))
    implementation(libs.firebase.messaging.ktx)

    // Tests
    testImplementation(libs.junit)
    androidTestImplementation(libs.androidx.junit)
    androidTestImplementation(libs.androidx.espresso.core)
    androidTestImplementation(platform(libs.androidx.compose.bom))
    androidTestImplementation(libs.androidx.compose.ui.test.junit4)
    debugImplementation(libs.androidx.compose.ui.test.manifest)
}

/**
 * Parsed release-signing configuration or null when `local.properties`
 * doesn't declare one. Keeping this as a plain helper (rather than an
 * inline runCatching) makes the build script easier to read.
 */
private data class ReleaseSigning(
    val keystore: File,
    val storePassword: String,
    val keyAlias: String,
    val keyPassword: String
)

private fun loadReleaseSigningProperties(localPropsFile: File): ReleaseSigning? {
    if (!localPropsFile.exists()) return null
    val props = Properties().apply {
        localPropsFile.inputStream().use { load(it) }
    }
    val keystorePath = props.getProperty("RELEASE_KEYSTORE_FILE") ?: return null
    val keystore = File(keystorePath)
    if (!keystore.exists()) return null
    val storePassword = props.getProperty("RELEASE_KEYSTORE_PASSWORD") ?: return null
    val keyAlias = props.getProperty("RELEASE_KEY_ALIAS") ?: return null
    val keyPassword = props.getProperty("RELEASE_KEY_PASSWORD") ?: return null
    return ReleaseSigning(keystore, storePassword, keyAlias, keyPassword)
}
