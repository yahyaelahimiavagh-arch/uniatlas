# Current-state evidence register — 2026-12-11
This register supersedes contradictory earlier narrative, not the historical
test records. Scope: source review of selected paths at 928d1c3, plus the
follow-up changes in 0.11.42+73. Not exhaustive audit or live-device proof.

| Area | Verified source / evidence | Remaining verification |
|---|---|---|
| Web Google enrollment | Owner confirmed public login and registration; student-auth.js supports public_open/public_closed; student-public-readiness.php has explicit public policy, shared admission lock, existing Google subject checks. | Private Hostinger policy not independently read; do not infer its setting from initial JS pilot labels. |
| Web email/password | student-auth.js explicitly says email registration disabled. | Distinct from Google enrollment; no new password product approved. |
| Native Google | student-native-login.php explicitly allowlists even in web public mode; student-native-session.php capability flags false; UA_NATIVE_HANDOFF_READY false. | Public native admission and secure step-up, signed device proof. Do not remove risk or identity gates as a shortcut. |
| Public API | Earlier verified discovery deployment and source present in main; current live site inaccessible through web retrieval. | Recheck actual deployed version and response contract using authorized read-only host access. |
| Deployment | main 23e63b4d50a4f967dc0d5e5c9fea56f8aff58785; deploy dace7dc89021d46ef7b8453d5a971221c6f31550. Branch candidate web version.json 0.6.0-alpha.73.12. | Neither branch proves live version. Prevent rollback of separately installed discovery endpoint. |
| Privacy | Account-bound operations; profile and sync were retaining snapshots across background; corrected in 0.11.42. | Actual device lifecycle, screen capture/app switcher, other nested routes and foreground revocation, export file retention. |
| Offline map | src/map-media.php permits JPEG/PNG/WebP; native exporter had JPEG-only check; corrected, retains pin/hash and dimensions. | Actual official image MIME, export on device, rights, hotspot independent audit. |
| Deep links | Dedicated /open/ parser + staging generator, exact Android path. | No live association verified; iOS signed entitlement, browser fallback and Telegram behavior. |
| OSM / university media | Explicit station-only lookup, tag filtering, thumbnail requests and source credits in source. | Live provider availability, actual media licensing, data completeness. |
| Layout/performance | Source changes and prior green CI, not measured FPS or RAM. | Physical screenshots in five languages, all screen sizes, accessibility, profile timing. |
| Store acceptance | No final signed release evidence. | Actual Android/iOS artifacts, privacy disclosures, account deletion policy, data safety, accessibility. |

## Public native enrollment design acceptance
Reuse the web policy's enrollment_open and max_accounts semantics and existing
Google subject identity. Keep the native bearer domain separated from browser
cookies; do not import browser credentials. Require fresh provider verification,
replay resistance, shared admission lock, no email-only linking, rollback on
policy changes, rate limits and required step-up. A public web policy does not
automatically authorize native issuance. Add mock and DB integration tests for
new account, returning account, closed enrollment, cap, concurrent enrollment,
subject mismatch, required step-up, revocation, disabled native capability.
Separate approval for signed-device pilot and later public gate. No live changes.

## Evidence discipline
Each acceptance row needs commit + CI or actual read-only server/device evidence.
Do not treat mocked tests, a generated file, a green release workflow, or
a branch name as production acceptance. No completed comprehensive automated
security scan at this milestone. No production changes in this PR.


## v2.9 roadmap precedence
See [master-plan.md](master-plan.md#authoritative-execution-roadmap--v29-resume-here) and [completion-tracker.md](completion-tracker.md). The current live policy remains owner-confirmed for public web Google; no independent live private configuration evidence. F0 baseline evidence is in progress, not an exhaustive audit. Do not use obsolete historical status as the next execution order.

## F0.2 deployment reconciliation
See [deployment baseline](deployment-baseline.md) for exact three-tree comparison and bounded public smoke procedure. Public retrieval returned inaccessible for version.json and discovery facts; this is a tool limitation, not an observed server HTTP failure. No private policy inspection or writes.
