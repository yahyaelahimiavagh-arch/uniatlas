# Student sign-in pilot API — Alpha.71.4 draft

Release candidate, disabled by default. Deploy only after CI passes and owner approves the deployment. Do not enable the pilot until the private runtime, backup, quota and HTTPS/browser prerequisites are checked; actual provider acceptance then occurs in the restricted pilot before any public rollout. Existing guest tools remain available; no automatic local-storage migration, public signup, email linking or provider billing changes.

## Transport and contract

Same-origin POST only to `/api/v1/student-auth.php`, JSON request and JSON response, HTTPS canonical UniAtlas host, cookies on the same origin, no CORS, no cache. The browser must never store Google credentials, CAPTCHA tokens, CSRF or login session secrets in localStorage, telemetry or URL parameters. Login, challenge and status are disabled unless private configuration is valid. Same-origin logout is intentionally available even when the pilot is disabled.

- `{"action":"challenge"}` returns public Google client ID and site key plus a one-time CSRF and nonce. Keep those in page memory. A new challenge replaces the previous one; it expires after five minutes.
- `{"action":"login","csrf":"…","credential":"…","captcha":"…"}` consumes the challenge, charges the shared rate budget, verifies CAPTCHA then signed Google identity, checks the owner allowlist and issues a host-only HttpOnly session cookie. Response is `{"signed_in":true}`, never a session token.
- `{"action":"status"}` returns `{"account":null}` or the allowed account's own id, email and display name. No other users' data.
- `{"action":"logout"}` revokes the session and expires its cookie without a login challenge. Exact canonical HTTPS Origin and JSON-only POST are required, with no CORS.

Errors are generic: 400 invalid request, 403 denied, 404 unavailable/disabled, 405 method, 415 JSON required, 429 retry later, 503 unavailable. Browser must not retry automatically. Reset both Google and CAPTCHA inputs following a failed/expired attempt; do not replay credentials. Logout does not consume the login or provider budget. It still requires a functioning database to revoke a valid session.

## Private prerequisites (not yet enabled)

Under the existing private root, outside public_html, the runtime directory student-auth-runtime must be owner-only (0700). The separately created student-auth-pilot.json must be owner-only (0600), not committed, and contain enabled (boolean), rate_key (64 lowercase hex characters generated securely on the host), and emails (1–10 normalized owner-approved Google addresses). No sample real emails or keys in Git. Missing/invalid settings disable login, challenge and status. Provision `student-auth-runtime/provider-budget.json` with mode 0600 and JSON containing the current UTC month (`month`, YYYY-MM) and `count` (existing usage, or 0 for a genuinely new local budget). Do not reset existing state to bypass limits. Missing or corrupt budget state denies provider calls. Existing private Google settings and installed vendor library remain as documented in google-provider-setup.md.

## Browser acceptance before enabling

Use official Google Identity Services button with server-provided nonce, credential callback (same-origin fetch), explicit reCAPTCHA Enterprise checkbox and fresh response token. Confirm actual signed token, cookie persistence, session locking, canonical HTTPS host and PHP web egress, CAPTCHA assessment and quota. Confirm login and logout, account collisions, expiry/replay, origin rejection, rate limits, language/accessibility, guest workflow preservation, privacy text and no secret leakage. Test on a restricted environment with owner consent. The private code alone does not prove live Google or host acceptance.

The fixed-window shared budget currently allows 5 attempts per peer/minute, 60 total/minute, 200 total/day across chargeable actions, not a guaranteed monthly quota or denial-of-service defense. A separate persistent budget caps this installation at 100 CAPTCHA attempts per UTC calendar month, reserved before each assessment, including failed attempts. This is not a guarantee of the overall Google Cloud project quota or pricing. Confirm trusted proxy peer behavior and actual project usage before enabling. The candidate files are now in the deployment manifest.

## Standalone browser pilot (draft)

`/student-account.html?lang=tr` is the isolated UI candidate (tr, en, fa, ar, ru; RTL for fa/ar). The home dashboard is unchanged and the pilot is not linked from public navigation. On disabled API response, show unavailable with guest navigation; no Google script loads. With pilot enabled, the user must explicitly choose to prepare sign-in after the provider notice. Load official GIS and Enterprise checkbox scripts only after a successful challenge, retain credentials in page memory, submit once and reload for verified account status. Retry requires a new page/challenge; never auto-retry a credential. Logout uses an independent same-origin JSON POST without loading provider scripts or needing a fresh challenge. Local toolkit data stays local. Mock browser tests cover the contract and five language directions; they do not test real DOM rendering, provider iframe behavior, CSP/COOP on Hostinger, mobile viewport acceptance, or Google account consent. Five-language privacy disclosures now cover account storage, Google processing, seven-day sessions, and the possibility that expired records remain until cleanup. Operator must review retention and data-removal procedures before enabling. Official references: https://developers.google.com/identity/gsi/web/reference/js-reference and https://docs.cloud.google.com/recaptcha/docs/instrument-web-pages-with-checkbox .


## Alpha.71.5 restricted dashboard candidate

Owner confirmed live Google login, refresh, logout and repeat login on the prior 71.4 release. UI now submits once automatically when both fresh credentials are present, in either callback order; no retry on failure. The authenticated dashboard uses only verified status data, text-rendered optional display name and a locally generated initial. Links open existing local toolkit routes in the selected language; no data is transferred to an account. Failed status hides the dashboard while keeping independent logout. Private flags, rate limits, provider budget, account storage and cookie contract are unchanged. Revised UI mock and live acceptance are required before wider rollout.


## Alpha.71.6 optional display name

Authenticated `status` adds `profile_csrf` bound to the current session secret; keep in page memory only. `profile_name` accepts exactly action, csrf and display_name. Exact origin, private allowlist, rate limit and active verified session are required. The write is scoped by session digest and server-derived account, not client-supplied account ID. Name is optional, explicitly saved or cleared, at most 120 Unicode code points, bounded bytes, letters/marks/numbers/spaces and limited name punctuation including Persian joiners. Email, Google identity, session, provider quota and local toolkit data are unchanged. The existing display_name column is used. Tests are fixtures pending CI and host acceptance.


## Alpha.71.7 academic profile API draft

This draft adds `academic_get` (action and session-bound csrf) and `academic_save` (action, csrf, profile with exactly university_id, program_name, degree_level, preferred_locale). All four fields are optional/null; empty strings become null; saving all null removes the row. University IDs are validated against a server-side projection of the 61 existing public directory entries, checked against the app source by CI. This does not verify student enrollment or university admission. Degree enum: associate, bachelor, master, doctorate, other. Locale enum: tr, en, fa, ar, ru. Program is bounded, normalized Unicode text. Both actions require the same exact-origin JSON transport, live session, pilot allowlist and shared rate budget as name editing. The save transaction locks the session/account, derives the account ID server-side, writes only the owner's record and returns normalized values. The read includes directory labels; neither action invokes Google. Missing or mismatched academic schema yields 503 for academic actions only; no automatic DDL. Existing status/name/login/logout contracts remain unchanged. UI, privacy disclosures, release manifest, schema installation and host acceptance remain pending; do not deploy this draft.


Alpha.71.7 release candidate UI: open academic details explicitly to avoid automatic extra rate-budget use. Save all fields or clear then save; missing schema leaves sign-in/name/tools available. University labels use existing directory names, five locale labels and RTL preserved; preferred locale is stored only, no automatic locale switch. No local toolkit transfer. After fresh CI and deployment, run private `tools/ua-student-academic-schema.php --check`, then `--apply --backup-confirmed` only after a current independent backup; repeat check and verify save/refresh/clear and logout. No automatic migration. Public signup remains disabled.
