# Shooting Sports — Android (native)

Kotlin + Jetpack Compose + Material 3 rebuild of the shooter-facing Android app, sibling to the existing Expo Router iOS app at `apps/mobile/`. Published directly from Android Studio.

The full product and design brief lives in the Project agent store at `/cursor/stores/self/docs/android-native-brief.md` (symlink target `/cursor/stores/bc-6e7eac94-c732-4866-be26-6c5518569196/docs/android-native-brief.md`). The brief wins where this scaffold is silent; the build spec at `/agent/repos/shootingsports/docs/build-pack/BUILD_SPEC.md` wins over the brief.

## What's shipped

- Gradle project (Kotlin DSL) with a version catalog at `gradle/libs.versions.toml`.
- Material 3 theme in `app/src/main/kotlin/za/co/shootingsports/ui/theme/` built from brief §3 — Forest / Lime / Ink / Page palette (light) plus a hand-tuned dark palette (Lime stays primary, Forest becomes `primaryContainer`, `InkNightBg #0B1F19` is the deepest background). Saira Condensed + IBM Plex Sans + IBM Plex Mono via the Google Fonts Compose provider; radii and shapes from `docs/build-pack/design/tokens.json`.
- Root navigation (`ui/nav/RootNavigation.kt`) with one nested `NavHost` per tab so each tab preserves its own back stack. Home · Calendar · Find · Me are the four fixed tabs.
- Full set of screens wired to the live API at `https://shootingsports.co.za/api/v1/*`:
  - **M1 — Login** (Sanctum personal access tokens, bearer auth, password reset / register on the website via Custom Tabs).
  - **M2 — Home** (generic branch: `GET /events?limit=60` bucketed into This weekend + Next 30 days; province picker persisted in DataStore; personalised branch kept behind `FeatureFlags.HOME_PERSONALISED_FEED`).
  - **M3 — Calendar** (single filter sheet with Sport / Discipline / Province / Date / Beginner; sticky chip-strip preview; sticky month headers; filter-copilot suggestions when the combo is empty).
  - **M4 — Find** (Google Maps with pins from `/map` for Events; vertical list rows for Clubs / Ranges / Shops with the province filter).
  - **M5 — Me** (Hero + PlanPill + Manage cards from `/me/capabilities` for desk users + Saved matches + Pro upsell for Free users / subscription management for Pro + Log out).
  - **M3h — Match Detail** (banner image, HeroBand overlay, Save toggle, Directions, Website, Share).
- API client in `data/net/*`: Retrofit + OkHttp + kotlinx-serialization with lenient JSON parsing, Sanctum bearer via `AuthInterceptor`, encrypted token store, error mapping that mirrors the iOS copy.
- Coil 3 image loader wired to the shared OkHttp socket pool in `ShootingSportsApp`.
- Android App Links intent filters (`autoVerify=true`) on the production domain for `/matches/`, `/calendar`, `/clubs`, `/ranges`. The deep-link routing is already in `RootNavigation`.
- Launcher icon is the brand's monochrome mark (`drawable/ic_launcher_mark.png`, copied from `public/ShootingSports-media-pack/logos/mark/`) over the Forest background, shipped as an adaptive icon in `mipmap-anydpi-v26/`.
- Hero band JPEGs bundled under `drawable-nodpi/hero_*.jpg` for Home, Calendar, Find, and the venue pages that use them.

## Open in Android Studio

1. In Android Studio pick **File → Open…** and select `apps/android-native/` (the folder containing `settings.gradle.kts`).
2. Android Studio will prompt to generate the Gradle wrapper on first sync — accept it. The wrapper jar is gitignored on purpose.
3. First sync will download dependencies; expect a 2–4 minute cold cache.
4. Add a `local.properties` with `sdk.dir=<your Android SDK path>` if Android Studio doesn't write one for you.

### JDK / "Incompatible Gradle JVM version"

The project targets **Gradle 9.9.3** (via the wrapper) and **compiles against JDK 17** (via the Kotlin + Java toolchain). The launcher JDK can be anything in Gradle 9.9.3's supported range (**JDK 17 → 27**), so Android Studio Narwhal (JBR 21) through 2026.2+ (JBR 25 / 26 / 27) all work.

Two safety nets are checked in so a fresh clone just works:

- `.idea/gradle.xml` sets **Gradle JVM = `#JAVA_INTERNAL`**, which tells Android Studio to launch Gradle with its own bundled JetBrains Runtime. No `JAVA_HOME` tweak needed.
- `app/build.gradle.kts` declares a **Java 17 toolchain** (`java { toolchain { languageVersion = 17 } }` + `kotlin { jvmToolchain(17) }`), and `settings.gradle.kts` enables the Foojay toolchain resolver. Paired with `org.gradle.java.installations.auto-download=true` in `gradle.properties`, Gradle will auto-download a JDK 17 if the machine has none.

If sync still complains about **"Incompatible Gradle JVM version"** or **"Unsupported class file major version"**: `File → Settings → Build, Execution, Deployment → Build Tools → Gradle → Gradle JDK` and pick `jbr-21` or newer (any LTS from 21 onward).
5. **Paste your Maps key** into `local.properties` (see below) before Find → Events will render tiles.
6. **Host your assetlinks.json** on `shootingsports.co.za` (see below) to make App Links verify automatically.

## Google Maps API key

The Maps SDK needs a restricted Android API key at manifest-merge time. The key is **not** committed; it is read from `local.properties` or an environment variable and spliced into the manifest.

1. In Google Cloud Console → **APIs & Services → Credentials**, create an **API key**.
2. Click the key and set **Application restrictions → Android apps**, then add one entry per signing certificate:
   - Package name: `za.co.shootingsports` (and `.debug` for the debug variant).
   - SHA-1 certificate fingerprint: your debug keystore's SHA-1 for dev, the Play Signing SHA-1 for production (Play Console → Setup → App signing).
3. Under **API restrictions**, limit the key to **Maps SDK for Android** only.
4. Paste the key into `apps/android-native/local.properties`:

   ```properties
   sdk.dir=/Users/you/Library/Android/sdk
   MAPS_API_KEY=AIza...your_key_here...
   ```

   Alternatively, export `GOOGLE_MAPS_ANDROID_API_KEY` in the CI environment — `app/build.gradle.kts` falls back to that env var.
5. Sync Gradle and run the app. The Find tab's Events map should now render tiles.

If the key is missing or wrong the tiles come up grey but every other screen still works.

## Release signing

`buildTypes.release` is **not** wired to the debug keystore. To build a Play-upload AAB you have to supply your own upload keystore in `local.properties` (or inject the same four properties in CI):

```properties
RELEASE_KEYSTORE_FILE=/absolute/path/to/shootingsports-upload.jks
RELEASE_KEYSTORE_PASSWORD=...
RELEASE_KEY_ALIAS=upload
RELEASE_KEY_PASSWORD=...
```

Without them, `./gradlew :app:assembleRelease` (or `bundleRelease`) fails loudly with a message pointing here. The debug build type is unaffected and still signs with the local debug keystore so you can run on a device without ceremony.

Generate an upload key once with:

```bash
keytool -genkey -v -keystore shootingsports-upload.jks \
  -keyalg RSA -keysize 2048 -validity 10000 -alias upload
```

Enroll it in [Play App Signing](https://support.google.com/googleplay/android-developer/answer/9842756) when you create the Play Console listing so Google re-signs the installable with the app's canonical signing key.

## Android App Links (`assetlinks.json`)

The manifest declares `android:autoVerify="true"` on the HTTPS intent filter for `shootingsports.co.za`. For the OS to mark the link association as **verified** (so tapping a `/matches/<slug>` link always opens the app, no chooser), the server must host a matching `assetlinks.json`:

1. Open [`.well-known/assetlinks.template.json`](./.well-known/assetlinks.template.json).
2. Replace `REPLACE_WITH_PLAY_UPLOAD_SHA256` with the **SHA-256** fingerprint of your Play Signing certificate (Play Console → Setup → App signing → App signing key certificate → SHA-256).
3. Add any extra signing fingerprints (upload key, your debug keystore if you want link verification during development) to the `sha256_cert_fingerprints` array.
4. Host the final file at `https://shootingsports.co.za/.well-known/assetlinks.json` (HTTPS only, `Content-Type: application/json`, no redirects).
5. Verify with Google's checker — `https://digitalassetlinks.googleapis.com/v1/statements:list?source.web.site=https://shootingsports.co.za&relation=delegate_permission/common.handle_all_urls` — or `adb shell pm verify-app-links --re-verify za.co.shootingsports` on a device.

Until the file is live the links still route to the app on tap, but the OS shows the "Open with…" chooser the first time.

## Dark theme

Night mode ships at launch. Palette tuned in `ui/theme/Theme.kt` + `ui/theme/Color.kt`:

- Lime steps up to `colorScheme.primary` (loudest brand colour on a near-black surface).
- Forest becomes `primaryContainer`.
- `InkNightBg` (#0B1F19) is the deepest background; `InkNightSurface` (#13302A) is the card surface.
- `SyncSystemBars` sets the status-bar colour to Forest in both modes and the nav-bar colour to Page in light / `InkNightBg` in dark, plus adjusts the status-bar icon tint for contrast.

## Known follow-ups (not in this build)

- No wrapper jar committed — Android Studio generates it on first sync.
- No PNG mipmap launcher icons — the adaptive XML icon is the only launcher asset. Generate density-specific PNG fallbacks (via `Image Asset Studio` from the same brand mark) if you need the legacy pre-Oreo launcher icons for older OEM stores.
- No `google-services.json` — Firebase Cloud Messaging is in the dependency list but not initialised. Add the file from the Firebase console under `app/` when push is turned on, then uncomment the `google-services` plugin block at the top of `app/build.gradle.kts`.
- RevenueCat Android key comes from `/api/v1/mobile/bootstrap` (`android_api_key`); the SDK is declared but not initialised here. Initialise in `ShootingSportsApp.onCreate` after fetching the bootstrap payload and respecting `iap.enabled`.
- The personalised Home branch (M2e) is kept behind `FeatureFlags.HOME_PERSONALISED_FEED = false` per the open-questions default. Flip the flag, add a `MeRepository.feed()` fetch in `HomeViewModel`, and expose the "For you / What's on" switcher.

## Package id

`za.co.shootingsports` — strict reverse-DNS of the production domain `shootingsports.co.za`, matching the platform owner's convention (sibling apps follow the same `za.co.<brand>` shape). Debug builds suffix `.debug` so the two variants install side-by-side.

If you ever consolidate with the Expo Android build (`com.shootingsports.app`), do it in a dedicated Play Console release because changing an `applicationId` is a new app listing, not an upgrade of the old one.
