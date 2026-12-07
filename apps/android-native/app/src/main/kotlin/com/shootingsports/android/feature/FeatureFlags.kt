package com.shootingsports.android.feature

/**
 * Runtime feature flags. Per the global repo rule, anything marked
 * "future" in docs/build-pack/BUILD_SPEC.md must default off.
 *
 * `homePersonalisedFeed` controls M2e (the personalised branch of
 * Home). The iOS client keeps the same flag in apps/mobile/src/flags.ts —
 * flipping both gates the personalised experience across platforms.
 */
object FeatureFlags {
    /** M2e — personalised Home feed. Off by default per BUILD_SPEC §3.2. */
    const val HOME_PERSONALISED_FEED: Boolean = false
}
