# UniAtlas public Google sign-in readiness

This release is diagnostic and preparatory only. It does not enable public login. Existing restricted pilot and provider budget remain unchanged.

## Operator checks (no billing changes)

1. After the GPA release and this release are reviewed and deployed, run the private read-only command `php tools/ua-public-account-readiness.php --check` from the established private directory. It reports aggregate counts, local budget, config validity and schema presence only. No credentials, identities, provider requests, database writes or migrations. A valid report is not proof of full constraints, real transport peer, production configuration, or external quota.
2. Google Auth Platform > Branding: confirm the public application name, support contact, verified authorized domain, publicly accessible home/privacy/terms, and brand verification status. Audience: confirm external publishing status and Google requirements. Use authentication scopes only (openid, email, profile). Do not add sensitive scopes. Google recommends separate test and production projects; current pilot configuration must not be silently switched.
3. Google Cloud > Fraud Defense/reCAPTCHA: confirm actual organization-wide usage and billing disabled. Official free allowance is 10,000 monthly assessments across the organization, not 10,000 users. Step-up/retries consume additional assessments. Local guard remains 100 assessments/month until a separate reviewed decision. No billing activation.
4. Confirm real REMOTE_ADDR semantics through authorized host diagnostics, without logging raw addresses or trusting forwarded headers. Measure concurrent sign-ins and account traffic against rate limits. The current shared 200 login requests/day and 3000 account requests/day may be restrictive; do not raise blindly.
5. Verify isolated backup restore, actual DB constraints, privacy/terms/retention and account export/deletion. Use a disposable identity only for destructive tests. Obtain operator sign-off.

## Implementation boundary

Candidate admission caps all account rows at a chosen limit of 1–100; an existing verified identity can still sign in at capacity, subject to all existing identity checks. Alpha.72.4 wires both HTTP login paths to the same advisory lock. Direct test persistence helpers remain internal. The candidate must never accept identity claims from the browser without verified Google signature, nonce and CAPTCHA. A global account count is not a lifetime user limit. HTTP public mode is still hard-disabled by the release latch; private configuration cannot enable it.

Alpha.72.4 adds private policy parsing, shared admission lock, own-session scope and policy-bound challenge; the latch remains false. Next: real pilot regression, review export/deletion/retention, privacy notices, real concurrent login, operational rollback and operator sign-off. Do not create public settings on host yet. Public login remains disabled until live acceptance and operator approval.

References:
- https://developers.google.com/identity/verification/authentication-verification
- https://developers.google.com/identity/siwg/best-practices
- https://docs.cloud.google.com/recaptcha/docs/billing-information

Alpha.72.5: see docs/account-data-handling.md for account export scope and remaining operator gates. No public latch change, no retention automation or production deletion.
