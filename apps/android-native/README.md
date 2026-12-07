# Shooting Sports — Android (native)

Kotlin + Jetpack Compose + Material 3 rebuild of the shooter-facing Android app, sibling to the existing Expo Router iOS app at `apps/mobile/`. Published directly from Android Studio.

The full product and design brief lives in the Project agent store at `/cursor/stores/self/docs/android-native-brief.md` (symlink target `/cursor/stores/bc-6e7eac94-c732-4866-be26-6c5518569196/docs/android-native-brief.md`). The brief wins where this scaffold is silent; the build spec at `/agent/repos/shootingsports/docs/build-pack/BUILD_SPEC.md` wins over the brief.

## What's in this scaffold

- Gradle project (Kotlin DSL) with a version catalog at `gradle/libs.versions.toml`.
- Material 3 theme in `app/src/main/kotlin/com/shootingsports/android/ui/theme/` built from brief §3 — Forest / Lime / Ink / Page palette, Saira Condensed + IBM Plex Sans + IBM Plex Mono via the Google Fonts Compose provider, radii and shapes from `docs/build-pack/design/tokens.json`.
- Root `NavHost` + bottom-bar skeleton with the four fixed tabs: Home, Calendar, Find, Me. Each tab currently hosts a placeholder screen.
- Dependencies pre-declared for Retrofit + OkHttp + kotlinx-serialization, Coil 3, DataStore, security-crypto (Sanctum token store), Google Maps Compose, Custom Tabs browser, RevenueCat, Firebase Messaging. Nothing is wired yet — screens (M1 login, M2 Home, M3 Calendar, M4 Find, M5 Me, R1/R2 match detail) are the next task.
- Launcher icon is a placeholder adaptive icon (vector only) on a Forest background. Swap for the brand mark from `/agent/repos/shootingsports/public/ShootingSports-media-pack/logos/mark/` before release.

## Open in Android Studio

1. In Android Studio pick **File → Open…** and select `apps/android-native/` (the folder containing `settings.gradle.kts`).
2. Android Studio will prompt to generate the Gradle wrapper on first sync — accept it. The wrapper jar is gitignored on purpose.
3. First sync will download dependencies; expect a 2–4 minute cold cache.
4. Add a `local.properties` with `sdk.dir=<your Android SDK path>` if Android Studio doesn't write one for you.

## Known follow-ups (not in this scaffold)

- No wrapper jar committed — Android Studio generates it on first sync.
- No PNG mipmap launcher icons — the adaptive XML icon is the only launcher asset. Generate density-specific PNG fallbacks (or vectors) when the brand mark is dropped in.
- No `google-services.json` — Firebase Cloud Messaging is in the dependency list but not initialised. Add the file from the Firebase console under `app/` when push is turned on.
- No `GOOGLE_MAPS_API_KEY` — put a restricted key in `local.properties` (`MAPS_API_KEY=...`) and wire it into the manifest via `manifestPlaceholders` before building Maps-enabled variants. See the brief §5 for the restriction pattern.
- RevenueCat Android key comes from `/api/v1/mobile/bootstrap` (`android_api_key`); the SDK is declared but not initialised here.

## Package id

`com.shootingsports.android` — chosen to co-exist with the Expo build's `com.shootingsports.app` in Play Console during the transition. Change to `com.shootingsports.app` once the Expo Android build is retired (see brief §6, open question "Package id").
