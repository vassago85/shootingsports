# Native iPhone app — SwiftUI

**Date:** 2026-12-20
**Status:** Design approved. Native SwiftUI project lives in `apps/ios-native`.

## Goal

Add a native iPhone app in Swift and SwiftUI, opened and run from Xcode. It matches the native Android app in `apps/android-native/`: the same screens, the live API, and the same design tokens. The Expo app in `apps/mobile/` stays in place until the SwiftUI app can replace it.

This supersedes the iOS half of the 2026-09-17 roadmap decision to ship one Expo client. Android native and the Expo app are unchanged by this spec.

## Decisions

| Decision | Choice |
|---|---|
| Location | `apps/ios-native/` |
| UI | SwiftUI |
| Project | Checked-in Xcode project, no Expo and no generated project |
| Deployment target | iOS 18.0 |
| Bundle identifier | `za.co.shootingsports` |
| Debug bundle identifier | `za.co.shootingsports.debug` |
| API | `https://shootingsports.co.za/api/v1`, Sanctum bearer token |
| Token storage | Keychain |
| Maps | MapKit |
| Design | `docs/build-pack/design/tokens.json` |
| Personalised Home | Flag, default off |
| Push notifications | Out of this version. Android has not initialised push either |
| Pro purchase | Same as Android today: upsell copy, upgrade opens the website. No StoreKit in this version |
| Expo | Left in `apps/mobile/` |

Debug builds use the `.debug` suffix so the SwiftUI app can sit on a phone beside the Expo build, whose bundle identifier is `com.shootingsports.app`.

## Architecture

The app is one Xcode target plus a unit-test target.

- **App shell.** Four tabs: Home, Calendar, Find, Me. Each tab owns a `NavigationStack`, so a match opened from Home returns to Home, and switching tabs keeps that tab's place.
- **Sign in.** A full-screen cover, reached from Me and from Save on a match.
- **Pushed screens.** Match, club, range, and supplier detail.
- **API client.** One `URLSession` client. It sends the bearer token when one is stored, ignores unknown JSON fields, and treats a 401 as a signed-out session.
- **Repositories.** Auth, events, discovery, and me. Views do not call the network directly.
- **Screen models.** One observable model per screen, holding loading, empty, error, and populated state.

Website pages open in `SFSafariViewController` with a Done button: forgot password, register, match page, club or desk links, and Pro upgrade.

In-app routing understands these paths, matching Android:

- `/matches/<slug>` opens match detail
- `/calendar` opens the Calendar tab
- `/clubs/<slug>` and `/ranges/<slug>` open those detail screens
- `/supplier/<slug>` opens supplier detail

Universal Links need `apple-app-site-association` on the live site. That hosting step is outside this version. The in-app routes still work when a link is handed to the app.

## Screens

Behaviour and copy follow the Android app. Where Android and `docs/build-pack/BUILD_SPEC.md` differ, Android is the reference for this iPhone app, because that is the native app already shipped in the repo.

### Sign in

`POST /api/v1/auth/login`. The Sign in button enables once email and password are both non-empty. While submitting, the fields and button are disabled and the button reads "Signing in".

- Invalid credentials: keep the email, clear the password, show "That email and password don't match. Check them and try again."
- Network failure: keep both fields, show "Can't reach the server. Check your connection, then tap Sign in to try again."
- Forgot password opens `https://shootingsports.co.za/forgot-password`.
- Register opens `https://shootingsports.co.za/register`.

### Home

`GET /api/v1/events` with a limit of 60, filtered by the saved home province when one is set. Matches are grouped as Android groups them: this weekend, the next 30 days, and all upcoming. Each group shows at most 6 matches. Pull to refresh reloads. A match opens detail. Personalised Home stays off.

### Calendar

One filter sheet: sport family, discipline, province, date range, and beginner-friendly. The chip strip shows active filters. Matches are grouped under month headers. An empty filtered result offers Clear filters. A province or range chosen on Find arrives here as a filter. Changing a filter refetches.

### Find

Modes: Events, Clubs, Ranges, Shops.

- Events: MapKit map of range pins from `GET /api/v1/map`. Tapping a pin opens Calendar filtered to that range, matching Android. The footer shows the upcoming-match count and the pinned-range count from the map payload.
- Clubs, Ranges, Shops: lists from `/api/v1/organisations`, `/api/v1/venues`, and `/api/v1/providers`, with a province filter. Shops also filter by category.
- Loading, empty, and error states stay on the mode that failed. The chips and tab bar stay usable.

### Me

Signed out: "Sign in" and the existing signed-out copy.

Signed in, load `GET /api/v1/me`, `GET /api/v1/me/capabilities`, and `GET /api/v1/me/saved-events`. Section order: hero with name and plan pill, Manage cards only when the account has a capability, saved matches, Pro upsell on Free only, Log out.

Log out calls `POST /api/v1/auth/logout` and clears the Keychain. A failed logout call still clears the local token.

### Detail screens

- Match: `GET /api/v1/events/{slug}`. Save, directions, website page, share. Saving while signed out opens Sign in and then completes the save. Save uses `POST /api/v1/me/saved-events`. Unsave uses `DELETE /api/v1/me/saved-events/{event}`.
- Club, range, and supplier: their detail endpoints, with external links in the Safari sheet.
- Every pushed screen has a labelled back button and the system edge-swipe back gesture.

## Data and errors

- Production base URL is `https://shootingsports.co.za`. A debug build may override it for a local API.
- JSON decoding ignores unknown keys, matching the Android client.
- Network failure and HTTP failure use different copy. Screens keep the filters or form fields the shooter already entered.
- A 401 clears the token and shows Me as signed out.
- Pull to refresh is the recovery path on list screens.
- No sample club, range, person, price, or distance is invented. Empty states use real API results or the existing "not available" copy.

## Visual and accessibility

- Colours, type scale, radii, and spacing come from `tokens.json`. No new colours, fonts, or radii.
- Fonts: Saira Condensed, IBM Plex Sans, and IBM Plex Mono, bundled in the app.
- Forest tab bar, lime active tab, page background, 44pt minimum targets, 4.5:1 text contrast, labels on icon-only controls.
- Real safe-area insets. No fake status bar. Hero bands extend under the status bar; content starts below the inset.
- Dark appearance follows the native Android night palette already derived from the same tokens.

## Testing

Unit tests cover:

- Event list decoding, including unknown fields
- Home bucketing
- Calendar filter query values
- Login error mapping for invalid credentials versus network failure
- 401 clearing the stored token

The API and website are unchanged, so this work adds no Pest tests.

This Linux session can write the Swift code and the tests. It cannot run Xcode or the iPhone simulator. The tests and the simulator run are done on the Mac.

## How to run it

1. On the Mac, open `apps/ios-native/ShootingSports.xcodeproj` in Xcode.
2. Choose an iPhone simulator.
3. Press Run.

The first launch talks to the live site. Sign in uses an existing shootingsports.co.za account. Registration stays on the website.

## Out of scope

- Removing or changing `apps/mobile/`
- Changing the Laravel API
- Push notifications
- StoreKit or RevenueCat purchases
- Hosting Universal Link association files
- App Store submission
