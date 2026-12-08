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

## Alpha.72.6 operational preflight
Owner confirms live Alpha.72.5 JSON download. Proposed first rollout: 10 TOTAL accounts (including existing pilot account), unchanged 100 local monthly assessments. Require at least 20 remaining assessments at activation review; neither number is a promise of availability. Run the existing private --check command and review local_preflight_pass, local_blockers, constraints, retention_preview and public_http_latch. New checks inspect actual FK cascades and essential uniqueness, and count expired session/email-action records older than a proposed 30 days without deleting them. This is not a full schema/security audit. No cleanup is scheduled. Confirm 30-day proposal and actual host/backup/log retention before implementing cleanup.

Outstanding evidence before enabling: Google branding/audience status and current organization-wide quota/billing, verified isolated restore, trusted transport peer, real concurrency, disposable second-account export and deletion, approved privacy/retention and owner decision. Record concrete evidence; do not substitute a self-attestation for a missing test. Do not create student-public-settings.json or change the hard latch in this diagnostic release. Future rollout must support enrollment closed (existing users still sign in) and emergency restricted fallback (nonpilot users lose access until restored), with clear communication and rollback testing.

## Alpha.72.7 smart authentication
Existing enabled adaptive pilot now advertises smart mode. Normal Google login verifies the signed identity/nonce and uses zero reCAPTCHA assessments and no CAPTCHA script. Existing server rate guards remain. Ten recent session failures or ten credential submissions from a keyed transport peer in a fixed 15-minute window require step-up for a valid identity; 15 failures or 15 peer submissions temporarily deny. Invalid identities never become eligible through CAPTCHA. The separate peer counter persists across cookie reset and is bounded; it can affect shared networks. The old checkbox/score code remains for compatibility, not the normal enabled adaptive flow. Existing private require_stepup setting still forces verification; do not assume it is absent. Local 100 assessment cap applies to step-up, not ordinary smart login. Smart mode is not a bot detection guarantee. Manual registration/password login are not implemented. Public latch remains false. Re-evaluate the proposed ten-account cohort after live consumption and shared-peer tests; no billing changes.

## Alpha.72.8 disposable live trial (public gate remains closed)

Owner screenshots on 2026-12-09 show Google Audience In production / External, branding verified and published, no sensitive or restricted scopes, 13 project assessments against displayed 10,000 monthly allowance without adding billing, matching the private counter 13 before/after an ordinary sign-in. Host preflight local_blockers=[] and local_preflight_pass=true; all six schema tables and checked constraints present, one account, two active sessions, no expired records. These are owner-supplied observations, not proof of organization-wide quota or backup restore.

Private CLI, from the existing uniatlas_private root, after deployment and CI:
- php tools/ua-disposable-account-trial.php --start 'YOUR_FRESH_DISPOSABLE_GMAIL'
- Use an incognito browser or separate browser profile; use only a fresh Gmail identity not present in existing pilot or DB. The initial 48-hour policy enables only this identity in addition to the existing pilot and enables its verified self-deletion. Do not use the operator's primary identity or send credentials or export files.
- Sign in normally, save a dummy name and academic data, export JSON, verify only the disposable account is included, check owner's data remains distinct. Verify two independent clients can sign in, without stress testing production.
- php tools/ua-disposable-account-trial.php --require-stepup
- Sign out and sign in as the disposable identity; CAPTCHA should appear only for it. Verify normal primary sign-in separately and inspect provider counter. Do not intentionally flood login endpoints.
- Delete the disposable account through settings, after confirming the displayed email is the disposable identity. Check signed-out state and do not sign back in before closing; finish any concurrent requests first.
- php tools/ua-disposable-account-trial.php --status
- php tools/ua-disposable-account-trial.php --close
The CLI only changes private trial configuration and reads account count. It refuses pre-existing accounts and closing while the trial account exists. If the trial expires before cleanup, --renew restores the same trial for 48 hours, never a different account. No SQL deletion, no password/key changes and no new billing. Existing legacy deletion gate is unchanged. Do not enable it on the owner account. Account deletion is irreversible. Backup restore in isolated DB, real peer/concurrency, retention policy and public release approval remain pending. Public latch still false.

## Alpha.72.9 controlled launch preparation
Owner live trial completed 2026-12-09: second account created with empty profile, normal and forced step-up login passed, export showed only the disposable account and its test name, verified deletion left account count 0, trial closed. No personal identifiers or export contents committed. This does not prove real concurrent transport-peer handling or isolated backup restoration.

The release latch remains false. UI and privacy notices now reflect the current account enrollment state; public self-deletion will use the already tested fresh Google identity and CSRF flow when public policy is active. The private launch CLI has --status, --open and --pause. The latter two are deliberately refused by this build. Future opening requires a valid private operator evidence record, no outstanding trial, and passing local preflight; initial cap 10 total accounts. Pausing permits existing identities while refusing creation. Admission rechecks the live policy within the same database advisory lock used by the controller. Never manually bypass the latch or fabricate approval evidence.

Remaining operator work:
1. Take a current protected backup using the existing hosting facilities; restore into a separate isolated database, never overwrite production. Compare schema, constraints and representative counts; remove the isolated copy securely afterwards. Confirm actual backup retention and deletion-handling procedure.
2. Test two independent authenticated clients (different connections if feasible) with ordinary use; verify real transport-peer semantics with the host and avoid stress testing the live website.
3. Approve a concrete retention policy for expired sessions/email actions (proposed 30 days), challenge/rate state, technical logs and backups. No automatic cleanup is installed; current privacy text discloses records may remain until cleanup. Confirm a data-request contact and the scope of live-account deletion.
4. Record the evidence from these checks before any activation. The approval file is not proof by itself. No new hosting, keys, billing, account deletion or migrations in this release.

## Alpha.73.0 public launch
Owner evidence, 2026-12-09: isolated SQL restore finished (65 statements), 15 tables visible, account/identity/session/academic/extras counts 1/1/2/1/1 and five expected CASCADE relationships returned by explicit schema query. Restored unique indexes not independently checked. Owner confirms two independent browser sessions remain active; screenshot shows three valid sessions. No stress/load test or distinct-network proxy diagnostic was performed. Google Production and published verified branding, basic identity-only usage, local preflight and disposable creation/step-up/export/deletion are documented above. Owner approves 30-day post-expiry session/email-action retention and requests public launch without fixed account count cap. Hosting backup/log retention and actual transport-peer semantics remain operational follow-up; do not claim they are verified. Operator should remove isolated restore DB and its dedicated user after checks and protect the SQL backup.
This release supports explicit private public activation, but defaults to restricted pilot until the private policy is written. After reviewed CI/deploy and owner confirmation, run from uniatlas_private:
- php tools/ua-public-account-launch.php --open --confirm-reviewed-launch
- php tools/ua-public-account-launch.php --status
Expect public_open, max_accounts null (no fixed total account cap). Explicit flag is operator acceptance of the documented evidence and known limitations, not a claim of completed load/proxy/log checks. Preflight and closed-trial gates still apply. No public policy is installed by deploy. Pause with --pause; existing users retain access. Reopen with the same explicit confirmation. Never remove the policy file as a routine pause, since that reverts to restricted pilot.
Normal verified Google login remains assessment-free; local 100 assessments/month, per-peer and global request limits remain unchanged (200 login-scope requests/day, not 200 users; 3000 account requests/day). These are not capacity guarantees. Monitor real use and pause if shared-peer contention, exhaustion, unexpected data behavior or security issues occur. No manual password login or billing changes.
Retention: use php tools/ua-account-retention.php --check to preview, then --prune-expired for explicit maintenance of only session/email-action records expired over 30 days, up to 500 per table per run. No scheduled cleanup installed; operator must run regularly or configure existing cron after testing. Backups, logs, browser and Telegram data are outside this tool. No compliance certification.
