# Android OAuth test identity — milestone 9A

## Observed baseline (2026-12-10)
Artifact 16434675453 from Flutter run 48606071257 (0.9.5+16) was downloaded. ZIP SHA-256 bdf96d4948f63b0fffbe2dc8c6ebe2ec18e18c4d4504499670db68f778a2baf0 matches GitHub metadata. APK SHA-256 54698cecf7b1f556f1bc40e96f85a23a46dde2144118f4b718b1a1c194129274. Binary AndroidManifest.xml shows com.elahimiavagh.uniatlas, version 0.9.5, code 16, debuggable true and allowBackup false. V2 signing block contains one Android Debug certificate:
- SHA-1 05:BF:61:5F:66:FA:6E:8E:59:F2:D4:A4:08:0D:5D:FF:B8:C0:B5:21
- SHA-256 17:24:60:EF:6D:0E:51:49:03:C8:A2:48:E7:B0:8C:03:5F:C6:19:76:17:07:73:31:E9:EC:56:31:6F:79:81:FD

This is certificate extraction, not independent full signature verification. Do not register this disposable CI certificate. CI now verifies the actual APK using apksigner and apkanalyzer, fails on package/signature/debug mismatch, and uploads a separate JSON report. The report never reads keys, passwords, OAuth secrets or tokens. It explicitly does not attest to Google Cloud registration. CI stays secret-free, including fork/PR builds.

## Controlled local test signer (owner machine; Linux/macOS shell, Android SDK tools/JDK)
Use a dedicated pilot-only key outside the repository, never the Play upload or production signing key. Use a private directory and a strong passphrase entered at prompts; do not pass passwords as arguments or send them in chat. Back up the key encrypted. Generate once only; never overwrite an existing key.

```sh
umask 077
mkdir -p "$HOME/.uniatlas-pilot"
chmod 700 "$HOME/.uniatlas-pilot"
test ! -e "$HOME/.uniatlas-pilot/android-test.p12" && keytool -genkeypair -storetype PKCS12 -keystore "$HOME/.uniatlas-pilot/android-test.p12" -alias uniatlas-test -keyalg RSA -keysize 2048 -validity 3650 -dname "CN=UniAtlas Android Pilot"
keytool -list -v -keystore "$HOME/.uniatlas-pilot/android-test.p12" -alias uniatlas-test
```

Keep the public SHA-1 from keytool as EXPECTED_TEST_SHA1. From flutter-app on the reviewed branch, with Android SDK build-tools and command-line tools on PATH, use the existing public Web application OAuth ID (not the Android client ID). Set WEB_CLIENT_ID locally; no secret or firebase configuration needed. A new build is necessary for the Dart define. Guest CI deliberately has no client ID. Do not add secrets to GitHub Actions.

```sh
bash tool/bootstrap.sh
flutter pub get
flutter build apk --debug --dart-define=UA_GOOGLE_SERVER_CLIENT_ID="$WEB_CLIENT_ID"
apksigner sign --ks "$HOME/.uniatlas-pilot/android-test.p12" --ks-key-alias uniatlas-test --out "$HOME/.uniatlas-pilot/uniatlas-test.apk" build/app/outputs/flutter-apk/app-debug.apk
python3 tool/android_identity.py "$HOME/.uniatlas-pilot/uniatlas-test.apk" --expected-sha1 "$EXPECTED_TEST_SHA1" --output "$HOME/.uniatlas-pilot/android-identity.json"
```

Use a fresh pilot device/profile if possible. An APK signed by a different key cannot update the previously installed CI APK; do not uninstall without preserving any wanted local data. Do not distribute the pilot APK publicly. A Play-signed build will need its own registered certificate later. The scripts do not create or expose a key automatically; owner creation and actual APK verification remain pending.

## Google Cloud
In the existing project uniatlas-517022, inspect [Google Auth Platform Clients](https://console.cloud.google.com/auth/clients?project=uniatlas-517022). Confirm the existing Web application client ID from this project and the Android OAuth client (create a separate Android test client only if missing), exact package com.elahimiavagh.uniatlas and the controlled test certificate SHA-1 from the verified APK report. Do not change the existing web redirect or server secret. Check consent/test-user configuration without enabling public signup. The existing Web client ID and Android client registration have not been independently confirmed in the console. Never substitute the Android ID for the Dart serverClientId. No Firebase, new project, paid service, host changes or native login enablement.

Official sources:
- https://developers.google.com/android/guides/client-auth
- https://developers.google.com/workspace/guides/create-credentials
- https://pub.dev/packages/google_sign_in_android
- https://developer.android.com/tools/apksigner
- https://developer.android.com/tools/apkanalyzer

## Acceptance
Pending: green CI report, stable local key creation and verified pilot APK, existing web client ID and Android OAuth registration, actual Google code exchange and audience/azp verification in restricted pilot. Native server gate remains false; no web runtime/deployment change or merge. Version remains 0.9.5+16 because this is build tooling and documentation only. iOS identity and production signing remain separate steps.

## 9A follow-up (2026-12-10)
Owner reports generating dedicated PKCS12 RSA-2048 pilot key on Termux, alias uniatlas-test, valid through Dec 7 2036 (keytool screenshot). Public fingerprint supplied for console registration; private key remains on owner device. Actual Google Cloud registration and pilot APK signing are not yet verified. CI 48608870956 succeeded in analysis, unit tests and APK build, but report failed with Missing signer certificate fingerprints after apksigner returned success. Build-tools 37 changes signer labels (e.g. V3.0 Signer:); support legacy and single-scheme labels with regression fixtures, still reject unknown/rotated/multiple signer formats. Actual runner output was not captured, so diagnosis is provisional until next CI. No deployment or gate changes.

## Owner-provisioned OAuth identity (2026-12-10)
Owner screenshot confirms two clients in project uniatlas-517022; full public IDs supplied by owner:
- Android pilot: `937824564963-ca2inhl5tmv9ia94kb054f963f637563.apps.googleusercontent.com`
- Web/server: `937824564963-si08eijdqkhh9ontb1c77in35a3dd9un.apps.googleusercontent.com`
- Expected pilot certificate SHA-1: `52:EF:E2:E3:EC:05:53:C4:C4:01:4F:2B:71:63:52:D8:D5:63:4E:33`

CI 48613114830 and 48613114872 both passed including the actual APK identity report. Registration is owner-reported with console list evidence; complete saved SHA-1 and OAuth behavior have not independently been verified. A second CI build on the existing development PR uses only the public Web ID via dart-define. The original guest artifact remains unchanged. The separate OAuth artifact is signed with a disposable CI certificate and must NOT be used for OAuth until locally re-signed with the owner key. No client secret, key material, host configuration, app gate or deploy manifest change. Public debug artifacts do not constitute restricted server admission; existing server gate remains closed.

### Termux signing (no Flutter installation required)
The official Termux apksigner package wraps Android SDK apksigner. Install with `pkg install apksigner unzip` (Java dependency may be upgraded). After successful CI, download the named artifact from that exact reviewed run via authenticated gh CLI, into a fresh private working directory. Verify the JSON APK hash before signing. Use `apksigner sign --ks "$HOME/.uniatlas-pilot/android-test.p12" --ks-type PKCS12 --ks-key-alias uniatlas-test --out uniatlas-pilot.apk uniatlas-oauth-ci.apk` and enter the password at its prompt. Run `apksigner verify --verbose --print-certs uniatlas-pilot.apk`; compare the single signer's SHA-1 to the expected public fingerprint above. Keep this APK private; signing with a different certificate cannot update old CI installations. Preserve any wanted local data before changing installations. No actual pilot signing or login has been verified yet. See https://developer.android.com/tools/apksigner and https://github.com/termux/termux-packages/blob/master/packages/apksigner/build.sh .

## Signed pilot evidence (owner device, 2026-12-10)
CI runs 48614576987 and 48614576980 completed successfully; separate OAuth artifact 16436963850. APK hash 98a0aa0a7cfa6c2c7a18ccd9cfbe91d543c2536bc8b6f30faf7276c0fd45ddaa verified by owner in Termux before re-signing. Owner screenshot shows apksigner Verifies, one RSA-2048 signer CN=UniAtlas Android Pilot, v2/v3 true, SHA-1 52:EF:E2:E3:EC:05:53:C4:C4:01:4F:2B:71:63:52:D8:D5:63:4E:33, SHA-256 F2:C5:86:38:1F:1B:94:A3:B9:BB:B4:67:DA:E8:1F:04:31:6F:25:0A:23:28:B1:0A:25:56:BC:BA:13:AC:4E:31. Owner-reported evidence, not independent access to the re-signed APK. Signing checkpoint accepted; installation, Google exchange and actual claims remain unverified. No server activation.

Owner screenshot (Dec 10) confirms the locally signed pilot APK installed and displayed the Turkish home screen on a physical Android device. Initial launch accepted; no actual native login, provider claim or session storage acceptance.
