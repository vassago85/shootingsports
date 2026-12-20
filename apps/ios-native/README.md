# Shooting Sports for iPhone

Native SwiftUI app for shootingsports.co.za. It talks to the live API at `https://shootingsports.co.za/api/v1` and stores the sign-in token in the Keychain.

The Expo app in `apps/mobile` is unchanged. This project does not use Expo.

## Run it

1. On a Mac with Xcode, open `apps/ios-native/ShootingSports.xcodeproj`.
2. Choose an iPhone simulator.
3. Press Run.

Signed out, Home uses the website landing photo, the sport cards including Multigun, and events near the chosen province. Signed in, Home shows the personal feed from `/api/v1/me/feed`. Sign in with an existing shootingsports.co.za account. Registration, password reset, and Pro upgrade open the website.

Debug builds use the bundle identifier `za.co.shootingsports.debug`, so this app can sit beside the Expo build. Release builds use `za.co.shootingsports`.

To point a debug build at another API, set the `SHOOTINGSPORTS_API_URL` environment variable in the scheme.

## Tests

In Xcode, choose Product → Test. The unit tests cover event decoding, Home bucketing, calendar filter values, login error mapping, and a 401 clearing the stored token.
