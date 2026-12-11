# UniAtlas v2.9 — Completion tracker
Updated 2026-12-11. Runtime candidate 0.11.50+81 (new CI pending).
Last fully verified runtime source checkpoint fe0744de502e9df158f240f412765e9cec20640a (0.11.46+77).
Authoritative order: [master plan](master-plan.md). Record evidence, not estimates.

Status vocabulary: OPEN, ACTIVE, IMPLEMENTED (code only), VERIFIED (specific
test/evidence only), ACCEPTED (gate exit met), BLOCKED (named dependency).
A gate can be active while individual rows have verified evidence.

| ID | Gate / task | Status | Evidence / next action |
|---|---|---|---|
| F0.1 | Verify PR/head/version and CI | VERIFIED | PR #169 unmerged; runtime 0.11.46+77 at fe0744d: Release 48839427983 and Flutter 48839427904 completed success (android-debug job success); subsequent tooling/docs CI pending. |
| F0.2 | Pin main/deploy/live contract | ACTIVE | Three Git trees compared; exact endpoint gaps in deployment-baseline.md. Public web retrieval unavailable. Read-only bounded public smoke checker added; actual host result pending. |
| F0.3 | Inventory every web/native route/action/state | ACTIVE | Initial current-source action matrix in f0-route-action-matrix.md; route regex and form ID regression added, toolkit ordering fixed. More control/state and live acceptance required. |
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
| F4.1 | Consolidated Android APK and visual/functional acceptance | OPEN | Runtime CI green at fe0744d; consolidated physical acceptance pending; do not reuse stale artifacts as latest. |
| F4.2 | iOS build and device acceptance | OPEN | Actual signing/build/device access required; do not claim Android evidence as iOS acceptance. |
| F4.3 | Performance/accessibility/regression | OPEN | PERFORMANCE.md targets; no measured results yet. |
| F5.1 | Signed release, deployment/rollback and explicit approval | OPEN | All gates above; owner approval separately required. |
| F5.2 | Actual rollout and smoke verification | OPEN | No production merge/deploy/gate activation at this checkpoint. |

## Next concrete work
F0.2/F0.3: obtain the public smoke output from an authorized network, then compare exact web/native route and action contracts. Recheck new tooling/docs CI; do not install another APK yet. F0.1 runtime candidate verified, not a signed release.

## Evidence log
- 2026-12-11: source checkpoint a696e3d; release 48812727494 success;
  Flutter 48812727476 bootstrap/analyze success; tests in progress.
  v2.9 roadmap is a docs-only change, not a new binary or accepted release.
- Web Google public sign-in and Google registration: owner confirmed.
  Email/password registration is not enabled; native remains staged.

- F0.2 source comparison: main/deploy/PR trees complete (1157/1155/1319 entries); discovery absent in deploy, native home and native auth endpoints PR-only; catalog/articles differ from main. Public smoke tool added, CI tests pending; no live deployment or policy change.

- Runtime a696e3d both Release 48812727494 and Flutter 48812727476 completed success. Android debug/OAuth pilot builds are CI-signed, not final release. New probe/tooling CI pending; runtime unchanged.

- F0.3 baseline 321705c: both workflows success (48814515634/48814515471), smoke checker CI e121426 also green (48814423705/48814423681). 0.11.43+74 fixes date and bookmark order, RTL progress; adds source-linked route regression. Candidate CI pending. Direct live GET via web retrieval still inaccessible; not an HTTP result. F0.2 remains active.

- F0.3/F1 targeted gap repair: 0.11.43 Release 48821528285 green; Flutter 48821528359 failed one interpolation lint and route fixture including 9 external document records. Scope template assertion to non-URL editable forms (retain links). 0.11.44+75 aligns home module order with index.html, removes duplicate generic explore/guide rows, preserves opportunity list and notice center; fixed order over legacy config ordering, optional sections retained. Budget draft live totals, empty=0, validation and explicit conflict-checked Save retained for guest/private. New CI pending; F0.2 live evidence and F0.3 inventory not closed.

- Follow-up: update existing home widget fixture to assert the surviving quick-access navigation instead of removed duplicate explore card; add budget widget regression for live totals, invalid field, zero clearing and explicit persistence. CI pending.

- F0.3/F1.2/F1.4 candidate 0.11.45+76: 0.11.44 both Release 48834545728 and Flutter 48834545687 completed success. Source review of web searchServices/topicPage/articlePage/formsPage and metro choose/reset; native explicit saved/manual public routes now use all public audiences without altering preferences or private workspace; search category uses same route logic, unfocus keyboard on navigation. Native transit choose/reset clears stale query/filter/focus consistently with web; resource load failure gains retry. Article source/AI/share/report and form Turkish preview/PDF/HTML/copy already present; exact all-control and physical verification still pending. New regression fixtures and CI pending; F0.2 live evidence remains missing.

- F0.3 follow-up: embedded map resets even on repeated same-filter selection using focus epoch, clears pending focus and rejects stale post-frame focus. Add widget regressions for public explicit article scope with unchanged preferences, resource retry, and line selection clearing query. CI pending.

- 0.11.46+77 F0.3/F1.3: prior Release 48838543620 success, Flutter 48838543796 analysis success but resource retry regression failed (setState returned Future); corrected retry and favorite reload callbacks. My UniAtlas lifecycle epoch masks workspace selection and toolkit, prevents stale background response, revalidates guest scope before selection, all public university lookup, localized university display and RTL missing-link label. Next deadline uses same stable order as toolkit. Directory reset disabled when already default, HTTPS external link rejects explicit port. AI prompt includes canonical language-aware public article link. Settings already has bot language link via CommunityPanel, five locales/audience, toolkit/reminders/cache/about; verified in source, device pending. No production change. Candidate CI pending; F0.2 and full device evidence open.

- Follow-up imports localized university name from directory helper, sorts by displayed label, rejects superseded scope before reading profile; AI test verifies canonical URL for every locale and intent. New CI pending.

- F0.1/F0.2 follow-up: runtime 0.11.46+77 checkpoint fe0744d verified Release 48839427983 and Flutter 48839427904 (android-debug job) success. Public smoke probe previously accepted responses up to 4 MiB whereas native API rejects over 1 MiB; now uses 1 MiB and strict UTF-8, distinguishes known oversized HTTP response from transport failure, and does not treat JSON boolean true as Dart numeric cache permission. Boundary fixtures at 02168eb; new CI pending. Calculator page source controls reviewed against public GPA/final-grade HTML; both support five locales, add/remove rows, reset, previous GPA, grade threshold fields and result display. Exact web JS numeric behavior and physical parity not yet verified. Authorized remote computer offline; no origin HTTP result. F0.2 remains active; run read-only smoke from authorized host/network and continue source parity. No runtime version bump, deployment, merge or auth policy changes.

- F0.3/F1.4 and F1.2 candidate 0.11.47+78: previous checkpoint 2027e74 CI Flutter native checks 48860483924: in_progress; Release checks 48860484127: success. Compared exact web GPA/grade JS formulas and UI with native; integer threshold and weighted GPA formulas agree by source and existing shared fixtures. Native optional grade whitespace had inconsistent field validation (web rejects whitespace-only), fixed; whole required final scores now display without trailing zeros as web. Added widget regression. Native global search already uses all-audience data, bounded groups and local query matching; retries now request only failed sources and retain completed data, with request-count widget regression. No full visual/locale rounding equivalence or live/device acceptance claimed. New CI pending; F0.2 actual origin remains unverified. Next audit service/document search coverage and exact form field/output parity. No deployment, merge, policy activation or signing changes.

- F0.3/F1.4/F1.2 candidate 0.11.48+79: 0.11.47 Release 48861511258 success; Flutter 48861511219 static analysis success, calculator widgets passed, global search retry widget timed out at initial pumpAndSettle. Inject deterministic form resource fixture (production loader unchanged) instead of asynchronous asset IO; diagnosis and correction need new CI confirmation. Public smoke offline fixtures passed in that job. Inspected actual UA_FORMS source: 13 editable templates, 9 official links, 300/1500-character field limits, local translated labels and clauses, Turkish output. Native HTML blank fields now provide two writable lines as web does, print/table/header/footer layout aligned while preserving CSP and escaped content. PDF remains native raster text output, not identical to web HTML layout; physical print/share acceptance pending. Official services retain multilingual alias terms when canonical URLs deduplicate; global search finds these aliases without duplicate results; regression fixtures added. No actual host response, no deploy/merge/auth change. Next review PDF layout/printing, editor lifecycle and remaining toolkit parity; F0.2 still active.

- F0.3/F1.4 candidate 0.11.49+80: 0.11.48 Release 48862131419 success; Flutter 48862131435 failed analysis and compilation because the canonical-service helper was malformed and contained duplicate source after a previous edit. Replaced the damaged section with an explicit trailing-slash helper and a single alias-preserving service implementation (4e5779b), visually inspected resulting source. PDF rejects nonfinite geometry/line boundaries, names exports by validated public template ID rather than personal input, dismisses keyboard before preview; regression tests added. Form data remains local to the editor; preview receives a snapshot, no new draft persistence. PDF remains raster A4; actual print fidelity and lifecycle tests on device not accepted. New CI required; last fully green runtime checkpoint remains 0.11.46+77. F0.2 live host remains unverified. Tracker totals: 20 tasks, 1 VERIFIED, 7 IMPLEMENTED, 2 ACTIVE, 10 OPEN; no gate declared accepted. Next prioritize green CI and remaining toolkit review before F2 public account work. No production merge, deployment, auth or signing changes.

- F1.5 candidate 0.11.50+81: 0.11.49 CI Flutter native checks 48867023563: in_progress; Release checks 48867023522: success. Compared tkPage web checklist, budget, deadlines and saved records with native. Date deletion now locks controls before awaiting guest reminder cancellation, stops if cancellation fails, and delegates private cancellation to authorized AccountToolkitStore; explicit 100-date limit displayed and Add disabled. Two widget regression fixtures cover pending cancellation and failure preserving record. Explicit native budget Save retained intentionally; no auto upload or new storage. Cancellation and persistence are not an atomic platform transaction, and physical notification/device acceptance is still pending. No production deployment, merge or auth change. Next: verify latest CI and finish necessary F0 host contract/remaining F1 acceptance rather than cosmetic expansion, then F2 shared public Google identity.

- 0.11.50 CI at 972e58f: Release 48867377817 success; Flutter 48867377822 analysis clean, 155 tests passed and one failed. Global search retry and deadline cancellation failure regressions passed. Remaining failure was a test-only type cast: find.byTooltip returns RawTooltip, not IconButton. Use a typed IconButton predicate with the same tooltip to retain the disabled-control assertion (888899b). No runtime code or version change. New CI pending; APK build was not reached in failed run. No deployment or merge.
