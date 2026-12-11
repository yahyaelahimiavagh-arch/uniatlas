# Native integrated acceptance backlog — 2026-12-11
Source candidate audited d79493d5f24af8541b91d5fc06cc1d0dd5929af0. Release checks 48772115912 passed; Flutter 48772115872 failed static analysis (35 diagnostics including cascading syntax errors) and tests; APK steps skipped. Candidate 0.11.17+48 fixes observed syntax and lint issues and implements manual public link routing. Rerun all checks.

| Area | Remaining acceptance |
|---|---|
| Home, news, dates | Actual deployed feeds, stale behavior, image rights, swipe/scroll and reduced motion |
| Header, topics, footer, university cards | Narrow, landscape, tablet, five locales, RTL, enlarged fonts, screen readers, screenshot comparison |
| Search, guides, bookmarks, recent | Audience, stale source, account switch/revocation, privacy, read/clear |
| Public routes | Manual open-link entry; OS App Links/Universal Links not enabled. Signing identity, assetlinks/AASA, warm/cold start, onboarding, browser fallback pending. Privacy policy remains web link; Telegram Mini App APIs distinct |
| Forms, transit, calculators | All 13 Turkish forms, PDF/HTML print/share/cache, station marker alignment/transfers, gestures and viewport, rounding/input cases |
| Toolkit, private workspace, sync | Guest/account separation, export/deletion, stale authorization, CAS/conflicts; secure purge/recovery unresolved |
| Account | Gates closed. Actual Google exchange, fresh signed auth_time, deletion/lost response, enrollment/recovery and pilot acceptance remain blockers |
| Notifications/offline | Permission/reboot, revocation, expiry, caches; remote push separate approval |
| Release | Full analyze/test, Android APK, owner signing and physical Android, iOS build/review, security/performance audit, repeat web CI and manifest review, explicit merge/deploy approval |

Record exact device/build, locale, screenshots and pass/fail per flow. No claim of full parity or deployed backend. No gate changes or paid services.

13A.1 integrated debugging candidate 0.11.18+49: reviewed CI 48773028322 web pass; Flutter 48773028632 compiles, 100 tests pass / 6 fail, analyzer only two interpolation lints; APK skipped. Fix both lints. Address six widget failures with explicit per-test cache lock state (production global serialization unchanged), mock preferences/secure storage, contract-valid discovery responses, banner-scoped assertions, dock keys and scroll-to-visible checks. Closed native login widget uses configured lifecycle with mocked explicit server denial, asserts no provider call and no sign-in button. Runtime auth gates unchanged. New CI must confirm actual fixes; do not claim pass. Remaining device, security, integration and APK acceptance per backlog.

13A.2 debugging candidate 0.11.19+50: prior web CI 48773806323 passed; Flutter 48773806179 static analysis clean, 103 pass/3 fail, APK skipped. Fix university test ambiguous scrollables with scoped card and directory/detail list finders. Test closed account UI with actual streamed capability denial outside fake widget time, memory empty session, explicit fixture call count and zero provider calls; existing transport/security tests retained. Home shell waits for bounded layout response before mounting optional modules, preventing provisional fallback feed requests; direct shell test disables animation, bounded visible-banner assertion and asserts omitted feed calls. No gate changes, no test skips or relaxed required checks. New CI must verify; no APK/release claim.

13A.3 privacy hardening candidate 0.11.20+51: while 0.11.19 CI 48774470280 was in progress (no result claimed), bind history-clear confirmation to the displayed verified workspace; reject changed account/guest/unavailable scope before mutation and preserve account-store authorization. Private toolkit drops visible stale snapshot and clears input controllers on reload/failure, including failed mutation. Add workspace comparison fixture. Guest operations remain local and account checks still use shared lifecycle; full revocation while a page remains foreground, guest race review and automatic post-deletion purge remain open. Native gates unchanged; no merge or deployment. Recheck CI and physical acceptance.
