# Public App Links — staged, not deployed

Candidate 0.11.37+68. Dedicated public URL:
`https://uniatlas.elahimiavagh.com/open/?ua_route=metro&lang=fa`

The existing root website links remain untouched. Do not distribute the new
URL until both browser fallback and OS association are actually published and
verified. The root path, auth pages, account handoffs and API endpoints are
not intercepted. External links never open settings or a private toolkit.
Locale/audience remain the user's existing selections. Cold links received
before onboarding finishes are held until the shell exists. Warm links
show an explicit confirmation banner on the shell; do not discard an active
form/account screen. No analytics or logging of received URIs.

## Staging only
Use the actual APK signer SHA-256 reported by apksigner, not the OAuth SHA-1,
not an ephemeral GitHub CI signer, and not a private key. Pilot and production
identities are separate. Do not publish the pilot certificate association
without a separate owner approval.

```sh
cd flutter-app
python3 tool/app_links_stage.py --sha256 "$APP_SIGNER_SHA256" --out /tmp/uniatlas-app-links-review
```

For iOS add --apple-team with the verified Apple Team ID, then configure
Associated Domains `applinks:uniatlas.elahimiavagh.com` on the actual signed
Runner target in Xcode. Confirm the bundle identity matches the generator.
Do not commit placeholders or enable broad root matching. Flutter's default
deep-link handler is disabled when using app_links.

Before publication: inspect generated files, verify browser fallback in
local server, add the approved files to the release manifest, and obtain
explicit release approval. HTTPS endpoints must serve the two association
files directly (no redirect, correct JSON MIME type). Android path scope
is the exact /open/ manifest path. For iOS, verify AASA component matching
and actual signing entitlement. Association file publication is NOT done
by bootstrap or CI.

## Physical acceptance
- Signed Android APK: use adb shell pm get-app-links
  com.elahimiavagh.uniatlas and pm verify-app-links --re-verify
  com.elahimiavagh.uniatlas; check verified domain.
- Cold start, existing preferences, initial onboarding, warm link while
  editing form, duplicate delivery, denied/foreign/auth URLs.
- Open from Telegram/browser and test browser without app. Some in-app
  browsers may choose not to invoke the OS handler.
- iOS signed device: Universal Link from another app, cold/warm and Safari.
- Verify no login gate changes, no account actions from links, no unexpected
  preference change, no private data disclosure.

References: https://developer.android.com/training/app-links/configure-assetlinks
https://developer.apple.com/documentation/xcode/supporting-associated-domains
https://docs.flutter.dev/release/breaking-changes/deep-links-flag-change
https://pub.dev/packages/app_links
