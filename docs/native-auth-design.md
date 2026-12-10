# Native Google authentication — staged design

This slice is intentionally not an enabled native login. Web cookies, Origin and CSRF checks remain intact. The mobile account entry opens the current account in the external browser; that is not a native session. Private PHP primitives and Dart proof/account model are tested offline, not exposed or manifest-deployed. No production policy change, database migration, credential exchange, session issuance or token storage.

## Next implementation contract

Use official Flutter google_sign_in 7.2.0 with the platform's registered OAuth client and existing web server client. Prefer one-time server authorization code exchange for the native handoff; verify platform behavior and returned authorized-party claim before enabling. Never trust a client-provided email, sub or JWT claims. Code goes only to the dedicated HTTPS native endpoint, which must require JSON, reject browser cookies and cross-origin requests, enforce native pilot policy, existing peer/rate and risk controls, bounded body and timeouts, single-use handoff challenge with S256 proof under a lock, and exchange directly with Google using private existing OAuth web credentials. Verify cryptographic ID token and audience, issuer, times, authoritative email and approved native azp. Do not persist Google access/refresh tokens. Reuse ua_student_auth_admit and existing identity subject, admission lock and account tables. Do not auto-link by email or bypass closed enrollment. Native pilot is explicitly disabled absent a separate private policy. The existing browser CAPTCHA step-up must not be bypassed: if risk or policy requires it, fail closed until a native-compatible step-up is implemented. Same account can have separate revocable sessions. Native API must use explicit bearer session transport, never fake browser Origin or copy browser cookies. Session secrets stored in platform secure storage, not SharedPreferences. Status/logout/delete and cross-platform revocation need integration tests, including token replay, app reinstall, account switching, cancellation and disabled policy.

## Owner configuration required for live device testing

Existing Google Cloud project uniatlas-517022; register Android OAuth client for actual application ID com.elahimiavagh.uniatlas and SHA-1 of the actual test APK signing certificate; separate release certificate as applicable. Register iOS client for actual bundle ID and configure reversed client ID URL scheme when iOS is prepared. Only public client IDs can appear in build configuration; never commit web OAuth secret or signing keys. Confirm exact audience/azp via authorized test on each platform. No billing change or new Firebase project. Do not activate native sign-in before server dispatch, secure storage, policy and physical device tests are completed.

Official references:
- https://pub.dev/packages/google_sign_in
- https://developers.google.com/identity/gsi/web/guides/verify-google-id-token
- https://developers.google.com/identity/openid-connect/openid-connect
- https://developers.google.com/identity/protocols/oauth2/resources/oob-migration

## 0.9.1 provider adapters

Private PHP exchange helper sends a single authorization code to the fixed Google token endpoint with server-only OAuth credentials; response body is bounded and redirects forbidden. Only the ID token is passed to the existing cryptographic verifier; other tokens are discarded. The strict azp policy is intentionally fail-closed until an authorized real-device exchange proves the actual claim shape. Flutter provider adapter uses google_sign_in 7.2.0 initialize, authenticate and authorizeServer with openid/email only. It is not connected to UI or HTTP. No native endpoint, session issuance, provider configuration or secret storage has been enabled. The empty redirect URI must be verified in the actual Android/iOS server-code exchange; do not relax validation to make a failing test pass. Native-compatible risk/step-up and one-time challenge storage are prerequisites for the next HTTP slice. Use secure platform storage only when session lifecycle is implemented.

References: https://pub.dev/packages/google_sign_in/versions/7.2.0 and https://developers.google.com/identity/sign-in/web/server-side-flow

## 0.9.2 native session contract

Add draft POST-only native endpoint and private dispatcher for capabilities/status/logout, explicit domain-separated authenticated bearer wrapper and no browser cookies/Origin. Reuse existing hashed session lookup, account scope and revocation. Capabilities hardcodes login_enabled=false. No login issuance, code exchange invocation or challenge persistence yet. Endpoint and private helpers are intentionally NOT in deploy manifest. Dart client refuses redirects, bounds responses, distinguishes expired sessions and uses platform secure storage adapter (flutter_secure_storage 10.0.0), not shared preferences; Android backup disabled in generated manifest. The adapter is not connected to the account page or active login. Native risk/step-up, locked challenge storage, actual OAuth exchange, iOS Keychain entitlement and device binding/backup validation remain blockers. Do not claim live login until those pass. No production configuration or database changes.

Reference: https://pub.dev/packages/flutter_secure_storage/versions/10.0.0

## 0.9.3 single-use native handoff

Add private bounded file-backed handoff store with exclusive nonblocking lock, atomic replacement and 0600 state, hashed random handle, S256 proof, five-minute TTL, policy hash and single consumption before provider exchange. Tests exercise capacity, replay, expiry, changed policy, malformed file and lock contention. Risk decision reuses existing identity policy, requires valid smart risk configuration and peer count, rejects exhausted peers and preserves forced/trial/peer step-up. No native CAPTCHA implementation yet. Draft dispatcher validates challenge/exchange JSON but unconditionally returns login_disabled; Dart client supports their contract for future wiring. Neither the endpoint nor helpers are manifest-deployed. Next integration must charge existing login guard and smart peer counters, recheck current policy and actual time after provider verification and before shared admission, and never issue when risk requires step-up. Do not enable until real OAuth, secure store, session lifecycle and device checks pass.
