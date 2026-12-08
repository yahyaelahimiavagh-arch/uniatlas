# Risk-based student sign-in (71.9 design, issue #110)

Status: research and offline fixtures only. Production checkbox login remains unchanged.

## Decision

Use an official score-based reCAPTCHA key as the candidate for silent risk evaluation, with the existing checkbox key retained for additional verification where warranted. Do not exempt first or second attempts solely by attempt count. Active sessions and ordinary profile requests do not invoke reCAPTCHA.

A future integration must assess a fresh token server-side, verify valid token, canonical hostname, exact expected action and freshness, and interpret the score before authentication proceeds. Never use client flags as proof of trust. A score is not proof of identity; independently verify Google ID token, nonce, issuer, audience, subject, email and allowlist. Preserve current replay protection, session rotation, throttles and explicit provider budget charging. Invalid, stale, malformed or unavailable assessments must not produce an authenticated session. Additional verification must be bound to the same authorized transaction; design and test this before connecting it to the HTTP endpoint.

## Cost and operational boundary

Google Essentials documentation updated 2026-12-03 states 10,000 monthly assessments across the organization without billing; requests return quota errors after the allowance. The local pilot currently has an independent 100-assessment monthly cap; leave it unchanged. Each actual assessment, including an additional verification assessment, must consume that same budget. Do not enable billing or replace the existing key. Score-based site key setup requires owner authorization and console configuration; do not request private credentials in chat. No production change in this draft.

## Rollout

1. Offline fixtures for assessment interpretation, including mismatched action, hostname, invalid token, stale token, malformed score and unavailable assessment.
2. Separate score-based key in the existing project, domain restricted; verify free tier and key compatibility independently.
3. Reviewed server-side transaction state, one-time nonce and step-up binding; test replay, concurrency, expiry, rate limits, and provider outages.
4. Five-language accessible UI, explicit consent and recovery, no automatic retry loops or silent downgrade.
5. Restricted real-browser pilot and observed false positives before expanding access.

## Sources (reviewed 2026-12-08)

- https://docs.cloud.google.com/recaptcha/docs/choose-key-type
- https://docs.cloud.google.com/recaptcha/docs/interpret-assessment-website
- https://docs.cloud.google.com/recaptcha/docs/billing-information
- https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html
- https://cheatsheetseries.owasp.org/cheatsheets/Credential_Stuffing_Prevention_Cheat_Sheet.html

## Owner setup checkpoint

Existing project: `uniatlas-517022`. In Google Cloud Fraud Defense / reCAPTCHA, create a separate Website score-based (v3) key, with label `UniAtlas Student Risk` and allowed domain `uniatlas.elahimiavagh.com`. Keep domain verification enabled, do not use a testing score in production, keep the current checkbox key unchanged, and do not attach a billing account. No new project or API key is requested at this checkpoint. Confirm the new key's type, project, domain and the existing no-billing status; never share a secret or backend API key. Site key alone is public configuration, not proof of successful setup. No changes to the live private files are needed until a reviewed integration is ready.

Official console instructions: https://docs.cloud.google.com/recaptcha/docs/create-key-website . Score-based client integration: https://docs.cloud.google.com/recaptcha/docs/instrument-web-pages . Essentials quota: https://docs.cloud.google.com/recaptcha/docs/billing-information .

71.8 deployment PR #111 merged. 71.9 offline validation CI run 48026988668 passed. Risk policy and live transaction design are not activated. Owner key setup and real environment confirmation remain prerequisites.


Alpha.71.9 diagnostic candidate: owner screenshot confirms new Website–Score key, exact allowed domain and domain verification enabled. New optional private `student-risk-settings.json` (0600, enabled:true, separate public site_key) enables a signed-in allowlisted diagnostic only. Existing backend API key reused; explicit user action, session-bound CSRF, exact origin, account rate limit, same monthly provider budget, fixed expected action `student_risk_probe`, validated host/action/time/score. UI exposes only assessment verification, not the score or private configuration. No automatic assessments, no login changes, no new session issuance, no schema migration, no billing changes. Privacy updated in five languages. Deployment and real diagnostic pending green CI and owner approval. Diagnostic score must not be treated as a login threshold calibration. Adaptive login transaction and step-up still require implementation and review.


Alpha.71.10 offline policy candidate (2026-12-08): owner confirmed live Alpha.71.9 configuration valid and explicit diagnostic returned assessment verified; this demonstrates provider connectivity, not a login score distribution. Added pure adaptive decision and one-use server-side step-up state helpers, with a provisional conservative score threshold for fixtures only. Verified identity remains mandatory; invalid/unavailable scores deny; elevated risk requires additional verification. Step-up proof is hashed, expires after 120 seconds, scoped to the server session and consumed before additional network work. Fixtures cover invalid scores, unverified identity, elevated risk, replay, other session, expiry and cancel. No changes to live endpoint, provider budget, UI, release manifest or login behavior. Next review server-controlled risk signals, transaction lifecycle under concurrent requests, nonce and current allowlist checks, and full endpoint/UI integration; require green CI and explicit restricted rollout before activation. Do not merge or deploy this incomplete draft.


Alpha.71.10 transaction follow-up: introduced a fixed-action score assessment transport shared with the existing diagnostic, with only the known diagnostic and login action names accepted by the server. Added bounded recent-failure counters in the server-side challenge session, opaque generation digests for provider work, expiry, cancellation and one-time consumption. Stale, cancelled and superseded provider responses cannot produce an eligible policy result. Failure signals are supplementary (session-local, not a durable per-account or per-IP failure history); existing peer/global limits remain independently mandatory. The tests cover repeated failed verification, elevated risk despite a valid score, expiry, cancellation, generation supersession, repeated responses and unsupported action. Neither these helpers nor the transport refactor are deployed yet. The HTTP adapter, explicit enable gate, browser flow, full allowlist/session issuance checks and live retest are still required. No provider budget or production configuration change.


Alpha.71.10 HTTP adapter draft: added two strict JSON request shapes to the existing same-origin pilot dispatcher. Separate private adaptive enable gate is absent by default; the diagnostic file alone cannot change login behavior. Challenge mode is set server-side, and old checkbox-mode requests cannot silently substitute for an enabled adaptive flow. Provider evaluations retain existing independent request and assessment budgets, official identity verification, current allowlist and one-use challenge. Step-up state is server-owned and consumed before verification. In-flight provider results must match the current attempt generation; new challenges and logout cancel pending adaptive state. Final session issuance uses existing account/session persistence. Added disabled-mode, foreign-origin and malformed-request fixtures, and synchronized draft manifest for CI. No production release or private settings changes. Full browser UI, integration/concurrency tests (including PHP session reopening and concurrent logout), privacy updates, calibration and actual live verification are still necessary. Do not activate the feature or merge this draft before those checks. Existing session-local failure signal is supplementary and does not replace IP/global limits.


Alpha.71.10 UI candidate: previous gated API CI run 48033501644 succeeded. Browser uses server-advertised mode only; loads score SDK after existing explicit consent, requests a fresh action-bound token after Google identity selection, submits once, renders checkbox below the Google area only if server requests step-up. Sensitive proof and token data remain in memory, cleared on failure/pagehide. No silent fallback. Existing checkbox flow remains when adaptive private gate is absent. Five-language copy/privacy and mocked browser tests added. Official Google docs specify separate score and explicit checkbox script modes; mixed-key rendering using the loaded SDK has not yet been verified in a real browser. Both direct and step-up flows, PHP session reopen/concurrency and actual provider behavior must be verified before enabling production use. Keep diagnostic until those checks succeed. No new billing, budget or schema changes.


71.10 acceptance hardening: UI and API CI run 48034463240 passed. Added private stronger-only acceptance mode (`enabled:true`, `require_stepup:true`) to require real additional verification for every otherwise eligible pilot attempt, allowing the two SDK key types to be tested without changing score thresholds or deliberately generating suspicious traffic. Reopened PHP session ID must match the original. Added isolated PHP development-server fixture in existing local HTTP acceptance suite for actual files-session persistence across reopen, cancellation, other-session isolation and one-use consumption; no production route, Google calls or account writes. This is not a full simultaneous-request test. Fresh CI pending. Once reviewed, deploy disabled, verify existing checkbox login, then explicitly enable stronger-only owner trial, verify real mixed-key render and successful completion, and only then review normal adaptive activation. Existing private risk diagnostic settings alone do not enable adaptive login. No schema, budget or billing changes. Google references: https://docs.cloud.google.com/recaptcha/docs/api-ref-checkbox-keys and https://docs.cloud.google.com/recaptcha/docs/instrument-web-pages-with-checkbox .


Alpha.71.11 (2026-12-08): PRs #114/#115 merged, CI 48035048383 succeeded, owner confirmed live 71.10, legacy checkbox login, successful stronger-only trial login and normal adaptive login without manual CAPTCHA. These are owner-reported acceptance results, not independent observation of all provider responses or concurrent-request tests. Retire signed-in diagnostic UI, API action and transport; retain the private `student-risk-settings.json` and `student-adaptive-settings.json` because normal adaptive login depends on them. No new schema, billing, provider calls, budget changes or public account expansion. Update five-language privacy notice and regression fixtures. Keep private allowlist and existing authentication policy intact. Next account work: dashboard personalization using existing verified account data; avoid third-party avatar requests and new storage until privacy design reviewed. CI and deployment pending.
