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
Web, Telegram and Flutter share the same reviewed source data and additive API contracts. The current app requests fresh articles on open/refresh; no persistent offline cache yet. Existing guide expiry gates are enforced by the backend; no offline copy may bypass them. Search filters fetched title and summary only. Language and audience are persisted locally in 0.2.0+2; the original foundation 0.1.0+1 used per-launch language selection. Account authentication is deliberately deferred to a dedicated native security review; never weaken the existing browser origin/CSRF checks. See docs/master-plan.md for v2.6 and next steps.

## SDK compatibility
Flutter 3.50 formally deprecated the in-SDK Material library. Use the official standalone material_ui 1.13.0 package and its localization delegates, per https://docs.flutter.dev/release/breaking-changes/material-ui-and-cupertino-ui . The first CI failed only on three deprecation diagnostics; tests/build were skipped. Keep strict analysis enabled; verify the migrated build before merge.

## Android foundation acceptance (2026-12-10)
CI runs 48517239225 and 48517239266 succeeded for d620970; the owner installed the debug APK and reported the guest-reader smoke checklist passed on a physical Android phone, with a screenshot of the Turkish catalog. This is a development acceptance only. Native design parity, durable settings, native auth, iOS build/device checks and distribution signing remain future work. The debug artifact is temporary; no store release or web deployment was performed.

## Native UI slice 0.2.0+2
Build-time original brand SVG copy from public/assets (no duplicate maintained artwork), native palette, home/topics/settings navigation, real article previews, first-run audience and language settings and preference persistence. Existing API audience filters are reused. CI and device acceptance pending. Full design parity and shared runtime layout contract remain future work. All further slices stay on the development branch until release readiness; no merge yet.

## Shared design contract 0.3.0+3
The existing web pages.css matte palette and original public SVG are authoritative for the initial native tokens. Bootstrap generates ignored lib/generated/design_tokens.dart from those sources; run python3 tool/design_tokens.py after editing the web palette. No maintained duplicate palette or artwork. The light theme consumes the generated tokens; dark values are generated for later use. CI triggers on both source assets and validates token generation; layout and typography remain native-specific, and installed apps need a new build for token changes. No font files or web runtime changes in this slice. Previous 0.2 CI succeeded after Maven 429 backoff; device acceptance still pending.

## CI dependency reliability (2026-12-10)
Native design slice analysis, generator and Dart tests passed in run 48527871904; APK build failed on Maven Central HTTP 429 even after bounded backoff. CI now probes the exact Kotlin BOM/stdlib POMs on Google's documented Maven Central mirror, installs a repository init script only on successful probes, and retains the real Gradle Plugin Portal and Android Google repository. The cache is limited to downloaded Gradle modules and wrapper distributions, not credentials or signing material; existing retry still fails on real errors. This is a CI-only mitigation, not a guarantee of external availability. See https://docs.cloud.google.com/docs/buildpacks/java and https://blog.gradle.org/maven-central-mirror. No app code, dependency versions or production behavior changed. New APK build pending.

## Shared API 0.4.0+4
Previous 0.3 Flutter and web CI passed. Candidate discovery endpoint reads existing web-published bundles and retains source/freshness/eligibility gates; native typed feed client and fixtures added, but UI still uses already-deployed v1 catalog/articles. New endpoint requires coordinated future web deployment; no live call to it is assumed. No merge yet.

## Native discovery UI 0.5.0+5
Previous discovery API CI passed. Native home shortcuts open native list/detail pages, including university search and service/source links. On older deployed backend, missing discovery.php is a localized unavailable state with retry; no fabricated content. Server deployment, device acceptance, university images and full home module parity are pending. This slice changes only Flutter and documentation.

## Allowlisted home layout 0.6.0+6
The previous retry regression CI passed. Native reads public/assets/native-home.json (v1) for ordering of existing modules, visibility of optional sections and guide preview count (1–8). Required hero/explore/guides cannot be removed. Invalid/missing config or network failure falls back to local defaults; no dynamic code or URLs. Existing web layout is unchanged; the config becomes available only after authorized deployment. CI and device acceptance of this slice pending.

## Academic calculators 0.7.0+7
Native GPA/ECTS and final-grade calculators use existing web semantics and translations; Dart tests read JSON fixture cases from the existing web tests. No network or persistent storage for calculator values. Header shortcut works when guide data is unavailable. Use actual university rules, not illustrative presets as authoritative grade conversions. Other toolkit features and device acceptance remain pending. No merge.

## Forms and transit foundation 0.8.0+8
Bootstrap extracts UA_FORMS and copies existing metro data as native assets. Form editors are local-only with Turkish text preview and explicit copy; PDF and print remain pending. Transit supports line/type/station search, branches, transfers and source links, official image zoom when online, and Google Maps search by station name. No route planner or real-time status. Native pinned image hotspots not implemented. Assets refresh at next native build. CI/device verification pending.

## Native pinned map 0.8.1+9
Use the same published hotspot coordinates and pinned map-reference.php image as web. Check SHA-256 and dimensions before enabling points. Fallback displays official image without points. Existing manually transcribed coordinates still require independent visual review. No routing. PDF/print and physical-device acceptance pending. CI pending; no merge.

## Local form PDF and print 0.8.2+10
Pinned-map CI passed. Turkish preview now has local A4 PDF creation, OS print/save and explicit sharing. PDF pages are rasterized (180 DPI) using device text shaping; no external fonts or form-data requests. PDFs are not searchable and print/share may create OS temporary files. Physical Android/iOS print/share and long-form visual checks remain pending. Packages pdf 3.13.1 and printing 5.15.1 pinned. No merge.

## Native authentication boundary 0.9.0+11
PDF CI passed. Native account screen opens the existing web account in an external browser, explicitly not a native login. Offline proof and account projection helpers plus private PHP identity/policy checks are tested candidates. See docs/native-auth-design.md. No active native endpoint, token exchange or stored credentials yet; existing browser security remains unchanged. No merge.

## Google provider adapters 0.9.1+12
Official native Google SDK and private server-code exchange helper added. Still disabled: no public endpoint, UI login activation or token storage. CI checks only offline contracts. Actual OAuth registration, real device exchange and native risk/session integration remain pending. No merge.

## Native session transport 0.9.2+13
Draft native API capabilities/status/logout and secure-store adapter. Existing database sessions remain shared for revocation; browser cookies are not accepted by native transport. Login is explicitly disabled, no live endpoint or token issuance. Native risk, one-use challenge persistence and device acceptance remain pending. No merge.

## Native handoff 0.9.3+14
0.9.2 CI passed. Private locked, bounded, single-use handoff store and smart risk decision with tests. Dart challenge/exchange contract is mock-tested; draft server actions remain explicitly disabled. No provider or session issuance integration, native step-up or live deployment yet. No merge.

## Native login orchestration 0.9.4+15
0.9.3 CI passed. Staged server flow connects guard, handoff, Google exchange and existing-account admission with mock-port tests. Restricted allowlisted pilot only; no new account and no bypass of required step-up. Release gate and live deployment remain closed. UI/session lifecycle and device testing remain pending. No merge.

## Android OAuth test identity (9A)

See [Android OAuth test identity](../docs/android-oauth-test-identity.md). The read-only identity tool reports the actual APK application ID, certificate fingerprints and file hash after signature verification. CI debug signers are disposable; use a separate owner-controlled test key for Google OAuth. No key, credential or production configuration in CI. Version remains 0.9.5+16; actual stable signer and Google Cloud registration pending.

## Branded launcher icons (0.11.25+56)
Install the build-time open-source rasterizer before bootstrap: Ubuntu `sudo apt-get install librsvg2-bin`, macOS `brew install librsvg`. Bootstrap regenerates Android legacy and adaptive launcher images and iOS AppIcon PNG slots using the original `public/assets/uniatlas-brand-mark.svg` on white. The adaptive foreground is inset for system masks. No new runtime package, artwork, application identifier or signing change. Android/iOS actual launcher appearance must be checked on devices; iOS build remains unverified.

## Offline editorial image assets (0.11.27+58)
Bootstrap requires Pillow (Ubuntu `sudo apt-get install python3-pil`, macOS use a Python environment with Pillow) and network access on first build. The build obtains only the exact 13 web topic photo IDs plus the existing homepage fallback image; validates and resizes JPEGs to at most 800 pixels, caches them during CI and includes them in APK/iOS assets. No image CDN request occurs when rendering topic cards or home editorial banners. A missing required image fails the build instead of silently substituting unrelated artwork. Image provenance and redistribution review remain release requirements; dynamic university photographs and official map remain separate online resources.
