# UniAtlas Flutter Native — first development slice

This is a native Dart/Flutter guest reader, not a WebView and not a complete app. It uses the existing public HTTPS v1 catalog and articles endpoints with five languages and RTL, pagination, search, source links and error handling. No duplicated editorial database, sign-in, private data collection or production changes.

## Local development
Install Flutter 3.50.2 (CI baseline) with Android tooling (macOS/Xcode for iOS). From this directory:
```sh
bash tool/bootstrap.sh
flutter pub get
flutter analyze
flutter test
flutter run
```
The bootstrap generates Android/iOS platform shells from the installed SDK in a temporary directory; it never overwrites existing platform directories and sets Android Internet permission and app display name. App identifier com.elahimiavagh.uniatlas is provisional until owner confirms store configuration. Commit reviewed native platform config and dependency lockfile before a distribution release; signing keys stay private. CI generates disposable shells and builds an unsigned/debug Android candidate; iOS remains untested.

## Platform policy
Web, Telegram and Flutter share the same reviewed source data and additive API contracts. The current app requests fresh articles on open/refresh; no persistent offline cache yet. Existing guide expiry gates are enforced by the backend; no offline copy may bypass them. Search filters fetched title and summary only. Language selection is per launch for this slice. Account authentication is deliberately deferred to a dedicated native security review; never weaken the existing browser origin/CSRF checks. See docs/master-plan.md for v2.6 and next steps.

## SDK compatibility
Flutter 3.50 formally deprecated the in-SDK Material library. Use the official standalone material_ui 1.13.0 package and its localization delegates, per https://docs.flutter.dev/release/breaking-changes/material-ui-and-cupertino-ui . The first CI failed only on three deprecation diagnostics; tests/build were skipped. Keep strict analysis enabled; verify the migrated build before merge.
