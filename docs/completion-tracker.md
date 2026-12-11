# UniAtlas v2.9 — Completion tracker
Updated 2026-12-11. Runtime candidate 0.11.42+73.
Source checkpoint a696e3d89051b2dc0765cf270b2772e3b7b6d2b9.
Authoritative order: [master plan](master-plan.md). Record evidence, not estimates.

Status vocabulary: OPEN, ACTIVE, IMPLEMENTED (code only), VERIFIED (specific
test/evidence only), ACCEPTED (gate exit met), BLOCKED (named dependency).
A gate can be active while individual rows have verified evidence.

| ID | Gate / task | Status | Evidence / next action |
|---|---|---|---|
| F0.1 | Verify PR/head/version and CI | ACTIVE | PR #169 unmerged; Release 48812727494 success, Flutter 48812727476 analysis and Flutter tests successful; Android APK build running. Recheck final builds and identity. |
| F0.2 | Pin main/deploy/live contract | ACTIVE | Three Git trees compared; exact endpoint gaps in deployment-baseline.md. Public web retrieval unavailable. Read-only bounded public smoke checker added; actual host result pending. |
| F0.3 | Inventory every web/native route/action/state | OPEN | Prior partial parity audits exist; need current source-based action matrix, exact gaps and fixtures. |
| F1.1 | Home, discovery, notices, opportunities, calendar | IMPLEMENTED | Check current API contract, freshness/error states and actual visuals. |
| F1.2 | Search, topics, articles, AI Connect, community/settings | IMPLEMENTED | All controls, source links, route behavior and five locale parity. |
| F1.3 | University directory, logos/media, My UniAtlas | IMPLEMENTED | Verify data/credits/filters, actual campus thumbnails and selected university behavior. |
| F1.4 | 13 forms, metro/map/GPS/offline export, calculators | IMPLEMENTED | Verify template/output, station data/map alignment, permissions, print/share and all numeric cases. |
| F1.5 | Toolkit, saved, history, sync, local notifications | IMPLEMENTED | Verify guest/account scope, expiry, conflict, reminders and device actions. |
| F2.1 | Public Google native enrollment design/implementation | OPEN | Web public confirmed by owner; native pilot still gated and allowlisted. Shared identity, policy and admission integration required. |
| F2.2 | Required step-up and sensitive proof | OPEN | No bypass; actual signed provider proof and bounded challenge review. |
| F2.3 | Account switching/revocation/deletion/recovery | IMPLEMENTED | Existing candidate only; retry-safe cleanup and actual multi-account acceptance missing. |
| F2.4 | Signed pilot and real Google flows | OPEN | Exact signing identity, approved test environment and provider verification required. |
| F3.1 | Whole repository security/dependency review | OPEN | Targeted source inspection done, no complete automated scan claimed. |
| F3.2 | Privacy/store data inventory, rights, disclosures | OPEN | Inspect actual flows; verify terms and store requirements before submission. |
| F3.3 | Verified Android/iOS app links | IMPLEMENTED | Staging only; approved signed association and real fallback verification pending. |
| F4.1 | Consolidated Android APK and visual/functional acceptance | OPEN | Latest candidate CI pending; do not reuse stale artifacts as latest. |
| F4.2 | iOS build and device acceptance | OPEN | Actual signing/build/device access required; do not claim Android evidence as iOS acceptance. |
| F4.3 | Performance/accessibility/regression | OPEN | PERFORMANCE.md targets; no measured results yet. |
| F5.1 | Signed release, deployment/rollback and explicit approval | OPEN | All gates above; owner approval separately required. |
| F5.2 | Actual rollout and smoke verification | OPEN | No production merge/deploy/gate activation at this checkpoint. |

## Next concrete work
F0.1: inspect terminal result of Flutter run 48812727476 for source a696e3d.
If red, inspect exact failed steps/logs, repair and rerun. If green, record
artifact identity and continue F0.2/F0.3. Do not add unrelated features or
ask for another device install during this baseline pass.

## Evidence log
- 2026-12-11: source checkpoint a696e3d; release 48812727494 success;
  Flutter 48812727476 bootstrap/analyze success; tests in progress.
  v2.9 roadmap is a docs-only change, not a new binary or accepted release.
- Web Google public sign-in and Google registration: owner confirmed.
  Email/password registration is not enabled; native remains staged.

- F0.2 source comparison: main/deploy/PR trees complete (1157/1155/1319 entries); discovery absent in deploy, native home and native auth endpoints PR-only; catalog/articles differ from main. Public smoke tool added, CI tests pending; no live deployment or policy change.
