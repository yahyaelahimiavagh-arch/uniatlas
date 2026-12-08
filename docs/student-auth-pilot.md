# Student sign-in pilot API — Alpha.71.4 draft

Not a production release. Do not create an enabled pilot file until the remaining review and browser acceptance gates are met. Existing guest tools remain available; no automatic local-storage migration, public signup, email linking or provider billing changes.

## Transport and contract

Same-origin POST only to `/api/v1/student-auth.php`, JSON request and JSON response, HTTPS canonical UniAtlas host, cookies on the same origin, no CORS, no cache. The browser must never store Google credentials, CAPTCHA tokens, CSRF or login session secrets in localStorage, telemetry or URL parameters. The endpoint is disabled unless private configuration is valid.

- `{"action":"challenge"}` returns public Google client ID and site key plus a one-time CSRF and nonce. Keep those in page memory. A new challenge replaces the previous one; it expires after five minutes.
- `{"action":"login","csrf":"…","credential":"…","captcha":"…"}` consumes the challenge, charges the shared rate budget, verifies CAPTCHA then signed Google identity, checks the owner allowlist and issues a host-only HttpOnly session cookie. Response is `{"signed_in":true}`, never a session token.
- `{"action":"status"}` returns `{"account":null}` or the allowed account's own id, email and display name. No other users' data.
- Obtain a fresh challenge then `{"action":"logout","csrf":"…"}` revokes the session and expires its cookie.

Errors are generic: 400 invalid request, 403 denied, 404 unavailable/disabled, 405 method, 415 JSON required, 429 retry later, 503 unavailable. Browser must not retry automatically. Reset both Google and CAPTCHA inputs following a failed/expired attempt; do not replay credentials. The logout path currently shares the pilot budget, so availability during throttling must be improved before public launch.

## Private prerequisites (not yet enabled)

Under the existing private root, outside public_html, the runtime directory student-auth-runtime must be owner-only (0700). The separately created student-auth-pilot.json must be owner-only (0600), not committed, and contain enabled (boolean), rate_key (64 lowercase hex characters generated securely on the host), and emails (1–10 normalized owner-approved Google addresses). No sample real emails or keys in Git. Missing/invalid settings disable all endpoints. Existing private Google settings and installed vendor library remain as documented in google-provider-setup.md.

## Browser acceptance before enabling

Use official Google Identity Services button with server-provided nonce, credential callback (same-origin fetch), explicit reCAPTCHA Enterprise checkbox and fresh response token. Confirm actual signed token, cookie persistence, session locking, canonical HTTPS host and PHP web egress, CAPTCHA assessment and quota. Confirm login and logout, account collisions, expiry/replay, origin rejection, rate limits, language/accessibility, guest workflow preservation, privacy text and no secret leakage. Test on a restricted environment with owner consent. The private code alone does not prove live Google or host acceptance.

The fixed-window shared budget currently allows 5 attempts per peer/minute, 60 total/minute, 200 total/day across chargeable actions, not a guaranteed monthly quota or denial-of-service defense. Confirm trusted proxy peer behavior, monthly quota and independent logout availability before public rollout. The new files are not yet in the deployment manifest.

## Standalone browser pilot (draft)

`/student-account.html?lang=tr` is the isolated UI candidate (tr, en, fa, ar, ru; RTL for fa/ar). The home dashboard is unchanged and the pilot is not linked from public navigation. On disabled API response, show unavailable with guest navigation; no Google script loads. With pilot enabled, the user must explicitly choose to prepare sign-in after the provider notice. Load official GIS and Enterprise checkbox scripts only after a successful challenge, retain credentials in page memory, submit once and reload for verified account status. Retry requires a new page/challenge; never auto-retry a credential. Logout uses a fresh challenge without loading provider scripts. Local toolkit data stays local. Mock browser tests cover the contract and five language directions; they do not test real DOM rendering, provider iframe behavior, CSP/COOP on Hostinger, mobile viewport acceptance, or Google account consent. Review the existing privacy page for actual pilot data retention, session revocation and deletion policy before enabling. Official references: https://developers.google.com/identity/gsi/web/reference/js-reference and https://docs.cloud.google.com/recaptcha/docs/instrument-web-pages-with-checkbox .
