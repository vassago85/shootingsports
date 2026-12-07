// Root build file. Only declares plugins; apply=false keeps them
// available to subprojects without applying them to the root.

plugins {
    alias(libs.plugins.android.application) apply false
    // Kotlin itself comes from AGP 9's built-in Kotlin. Compose and
    // serialization stay as compiler plugins and pin the Kotlin version.
    alias(libs.plugins.kotlin.compose) apply false
    alias(libs.plugins.kotlin.serialization) apply false
    alias(libs.plugins.google.services) apply false
}
