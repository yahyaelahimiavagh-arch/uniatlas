# UniAtlas Web–Native parity register (v2.8)
Owner decision 2026-12-11. Initial audit against branch snapshot e3eff3b4271856327bb9dbf900dc26c3143d04a0; web release baseline 0.6.0-alpha.73.12 as recorded in master plan, not verified live. Native candidate 0.9.5+16. Status is preliminary code evidence, not device acceptance. No item is release-accepted by this document alone.

| Capability | Web evidence | Native evidence / remaining work |
|---|---|---|
| Navigation, topics, search and guide details | public/assets/app.js route/renderRoute | flutter-app/lib/main.dart home/topics/settings, guide reader; compare all routes, search, history, links and error states |
| Home features | app.js renderFeatured, renderLatest, renderRecent, renderOfficialCalendar, renderHomeUniversities, renderMyUniAtlas, renderHomeToolkit | main.dart + home_layout.dart initial modules; audit hero/featured and alert carousels, calendar/deadlines, previews, personal tools, visual/interaction parity |
| University directory | app.js renderHomeUniversities and directory routes | discovery_page.dart initial screens; audit source/status, logos, campus assets and all service actions |
| Notices/opportunities | app.js renderFeatured and official calendar; discovery source links | discovery_page.dart / public API candidate; deployment, freshness, date/audience and locale parity pending |
| Forms, transit | app.js renderForms, existing map assets | resource_pages.dart, pinned_map_page.dart, form_pdf.dart; compare all templates, export/print, points/lines, official links and gestures |
| Academic calculators | public/assets/gpa-calculator.js and grade-calculator.js | calculators.dart / calculator_page.dart, shared fixtures; physical visual and edge-case acceptance |
| Student toolkit | app.js renderHomeToolkit, renderMyUniAtlas; student-auth.js showSync | checklist, budget, saved guides, dates, sync and conflict handling still require native parity |
| Accounts | public/assets/student-auth.js renderOverview, showSessions, showSync, showAvatar, showName, renderHandoff | account_page.dart initial sign-in/status/logout; 9B security first, then profile, photo, academic data, session list/revocation, consent, export/delete, signup and recovery policy parity |
| Settings and accessibility | web app.js routing and locale/audience behavior | main.dart/preferences.dart, five locales; audit all settings, RTL, screen reader, text scaling, responsive layouts |
| Feedback, AI handoff, other web routes | master plan historical web feature slices; inspect actual route definitions and state before implementing | inventory incomplete; implement all applicable user-facing actions, not merely web links, subject to security constraints |
| Offline and notifications | web behavior and reviewed source validity rules; inspect exact contracts | explicit freshness/expiry, local reminders and OS permission handling; no new paid dependency assumed |

Acceptance per feature: record exact web entry point, baseline commit, native route/contract, normal and edge cases, all locales, data freshness and privacy rules, visual screenshot comparison, automated fixture, physical Android and iOS result, remaining discrepancy and owner approval for any exception. Re-audit changes to the reviewed web baseline before release. Do not treat web-only SEO as missing mobile UI; preserve the user-facing discovery/share behavior and source metadata. No claim that the current list is exhaustive; complete route and state inventory is mandatory. Keep all development on PR #169 and release gate closed until security, parity and device acceptance are proven.

## Account parity progress (0.9.7+18)
Native candidate session list and revoke-others/all implement web session management actions in five languages, with confirmation and domain isolation. CI and device acceptance pending. Profile editing, academic data, avatar consent, sync, export/delete and registration/step-up remain open.

## 0.9.8+19 profile progress
Display name and academic fields (university, program, degree, preferred locale) candidate implemented against existing web schema and directory. Shared web/native persistence tests added. Device, visual and CI acceptance pending. Avatar, export, deletion, sync, signup/step-up remain open.

## 0.9.9+20 privacy progress
Native candidate: own account export v1 preview/copy, previously consented avatar read/optional preview/remove, five-language privacy page. Native file save/share, fresh Google avatar opt-in and confirmed deletion still open; secure web fallback is temporary, not parity acceptance. Tests and device acceptance pending.

## Sensitive backend progress
Staged native avatar opt-in and account deletion server operations with purpose-bound fresh proof and separate closed release gate. Real Google fresh-auth support, Native UI, file export and full device acceptance remain open; browser fallback retained. Not yet counted as full parity.

## Stage 10 local toolkit candidate 0.10.0+21
Source: public/assets/app.js UA_TK, UA_TK_CHECK, UA_TK_COST, tkCount/tkCents/tkDays and server ua_student_toolkit_normalize. Four native tools share validated web snapshot keys, local guest storage, integer amounts, audience-specific checklist and Istanbul dates. Save from guide/university details; open current content, not offline copy. CI/device acceptance pending. Manual cloud sync, account-specific storage, home dashboard metrics, My UniAtlas university selection, reminders, offline guide cache and visual parity remain open. No automatic transfer.

## 10B manual cloud sync candidate 0.10.1+22
Native account toolkit read/upload/download/clear reuse web revisions and payload; server returns 409 on stale writes. Explicit confirmed transfer, fresh cloud revision check and local CAS before download, account-bound lifecycle and no auto-upload. Device copy remains shared guest data with explicit warning. Automatic sync and account-private storage remain open, as do visual/CI/physical acceptance. No new schema or dependency.

## 10C My UniAtlas candidate 0.10.2+23
Web source UA_MY_WORDS/COMPACT, myUniversityLinks, myNextDate and renderMyUniAtlas. Native collapsible home dashboard, device-local university selection, five service slots and source review, account entry, toolkit metrics/deep links and Istanbul deadline. Metrics available without university selection (deliberate usability adaptation); no invented service URLs. University logos/type styling, persisted collapsed state across restarts, offline directory/content, CI and physical/visual acceptance remain open. No account data auto-transfer.

## 10D public offline candidate 0.10.3+24
Native network-first public snapshot cache with explicit server opt-in, host/locale/audience isolation, 14-day cap, source expiry gates and retrieval banner. Catalog/article lists and visited guide bodies, university directory; no account data or notices/opportunities. Clear cache control, bounded storage. New API permission additive; old deployment has no offline permission, so not live yet. Full offline downloads, prefetch, cache size/performance and physical verification remain open. No deployment.

## 10B auto-sync/private workspace candidate 0.10.4+25
Web autoText/autoTick rules adapted to foreground native account sync/editor route. Two-minute interval, 15-minute opt-in, equal starting copies, no automatic propagation of cloud deletion, conflict stops, local CAS and server revision. Per-account secure storage accessed through verified account lifecycle; explicit guest import, no automatic guest transfer, private saved detail actions. Main guest dashboard and default bookmarks remain guest; unified signed-in dashboard, private copy removal/export, offline account access policy and actual provider/device acceptance pending. No background sync. Prior offline manifest mismatch corrected for only existing API entries; prior widget timeouts still require investigation. No host deployment.

## 11A local reminder candidate 0.10.5+26
Guest personal dates opt-in same-day or previous-day local notifications at approximately 09:00 Istanbul; no personal title in notification, deterministic IDs, capacity 48, cancel one/all and cancel before deleting guest date. Five locales, no remote provider, no exact-alarm request. Plugin/platform builds and physical delivery not verified. Account reminders, calendar export, notification tap navigation, official alerts/push remain open. No notification from cached official notices.

## 11B notice center candidate 0.10.6+27
Online reviewed notices, local priority filters and current selected university official-domain filter. No push service or complete university coverage. Source and expiry controls retained. Five languages. Fix timezone solver conflict. New tests and physical acceptance pending; calendar export and private account reminders remain open.

11B follow-up: personal-date ICS export candidate from guest and verified private workspace, confirmation before OS share, no direct calendar access or automatic upload. Import and share-cache cleanup/device acceptance pending. Account reminders and remote push remain open.

## 11C account reminders candidate 0.10.7+28
Private reminder scheduling uses account-gated local snapshot, hashed account scope and generic notification content. Cancel affected reminders before private date changes (including sync/import) and all account reminders on local session transitions/confirmed invalidation. Guest notifications remain separate. No remote revocation detection while app closed, no automatic scheduling on cloud changes or cross-device sync. Platform/plugin build and physical acceptance pending. Upgrade notifications plugin to resolve prior XML dependency conflict, not yet verified.

## 11D foreground subscription candidate 0.10.8+29
Follow multiple universities locally; current institutional domain filter, unread/read state, bounded local metadata and visible foreground refresh. No server subscription or remote push, no account identifiers/tokens. Remote provider and privacy/reliability review still open. CI/device acceptance pending. Prior lint fixes included; no deploy/merge.

## 12A1 source audit and navigation candidate 0.10.9+30
See docs/native-parity-audit-2026-12-11.md for current source-based route and gap matrix. Five web dock items restored with direct native resources, services and quick access, official links/three document shortcuts from same web definitions. Native pushes resource routes; not yet matching exact visual dock. Global search/home/directory/article/account/visual acceptance open. Prior analysis clean, 74 tests passed, 5 failed. No deployment or merge.

## 12A2 global search candidate 0.11.0+31
Grouped native public search across six web groups; all-audience API scope, local query matching, independent partial results, cached-source labeling, typed direct native destinations. Calculator hub remains accessible from home and search. University alias/campus metadata, recent history, exact web header overlay appearance, CI and device acceptance pending. No backend or paid dependency change.

## 12A3 home discovery candidate 0.11.1+32
Add dated facts/calendar API projection, native carousels, reviewed daily opportunity and official calendar countdown, latest reviewed guides. No cached dated feeds. Existing web image IDs loaded externally; visual/attribution and device review pending. Older deployment lacks facts/calendar; no deployment. Recent topics, university preview and full-screen hero still open.

## 12A4 university candidate 0.11.2+33
Add enriched directory projection, native filters, aliases/campus search, Russian names, eight home cards, hosted logos/monograms, source credits, campus photos/maps/gallery/coverage. Older server lacks enriched data; deployment pending. Locale collation and exact visuals, media rights and device acceptance pending. PageView compile fix included.

## 12A5 AI/community candidate 0.11.3+34
Native AI Connect (8 tasks, 7 fixed external destinations, consent/preview/copy/local preference), article share/report and Russian translation note, community, bot language handoff, developer/about and photo credits. No private data, keys or automatic AI calls. Privacy policy and Telegram explanatory page are explicit website links, not native parity. Telegram Mini App story/prepared-message APIs remain distinct; real external handoff, deep links, visual and CI/device acceptance pending.

## 12A6.1 account dashboard candidate 0.11.4+35
12A6.1 signed-in account dashboard candidate 0.11.4+35: add account-scoped private checklist progress, monthly budget, personal deadline and saved-item summaries and direct native section routes from the verified account overview. Reuse AccountLifecycle authorization and account-bound toolkit store, refresh after returning, no guest snapshot fallback on read failure, no implicit transfer, no auth gate change. Root home/default bookmark scope, private export/clear, fresh avatar proof, deletion, enrollment/recovery and real device/CI acceptance remain open. No merge or deployment.

## 12A6.2 active workspace candidate 0.11.5+36
12A6.2 active workspace candidate 0.11.5+36: root toolkit, public guide/search bookmarks, university detail/directory bookmarks, home My UniAtlas metrics and settings reminder route resolve the current account scope. A confirmed no-bearer state uses device guest storage; verification errors block workspace operations without blocking public content or implicitly falling back to guest. Reuse verified private toolkit authorization; refresh home panel on route return/account changes and app background. Device-local university selection remains distinct from the academic profile. No automatic cloud transfer or auth gate change. Tests added for guest/account/error/expired resolution and unavailable-store writes; CI and physical acceptance pending. Remaining: account profile university integration, full private lifecycle and foreground-screen revocation UX, export/clear, fresh proof, enrollment/recovery, visual parity. No merge/deploy.

## 12A6.3 privacy/profile candidate
12A6.3 privacy/profile candidate 0.11.6+37: signed-in My UniAtlas reads university ID from verified academic profile; guest device selection stays independent, direct guest selector withheld for private/unavailable workspace; account profile editor remains the explicit write path (no implicit overwrite). Share fresh server account JSON or authorized local toolkit JSON through existing OS share plugin after confirmation; temporary share-file retention controlled by platform/plugin and not verified. Delete only authorized account-local secure toolkit key after confirmation and snapshot CAS, cancel affected date reminders first, preserve guest/cloud copies. Add clear regression. No native account deletion, fresh Google avatar proof, enrollment/recovery, gate opening, merge or deployment. CI/device acceptance pending.

12A6.4 staged sensitive client 0.11.7+38: native avatar opt-in and permanent server account deletion UI in five locales, explicit confirmation, purpose-bound 180-second S256 challenge, bearer-only confirm and strict response validation. Explicit sensitive capability is hardcoded false; no release gate changed. Google sign-out and interactive authorization with optional profile scope are NOT fresh-auth proof; server requires signed auth_time. Confirmed deletion attempts reminder and credential cleanup; local private toolkit removal remains a separate explicit pre-deletion action (automatic post-deletion purge and lost-response recovery are blockers). Browser fallback remains; not full parity. PHP/Dart contract fixtures added, CI and real device verification pending. No merge, deployment or actual account deletion.

12A7.1 forms parity candidate 0.11.8+39: use all 13 bundled web templates and deduplicated validated official links; category groups, live result count, normalized Turkish/Persian/Arabic search over multilingual title/category/subject, optional exact template selection, existing direct global-search editor route. Add local static A4 HTML export through existing OS share, escape user text, no scripts or remote assets, no server submission; output Turkish with user values as typed, existing PDF/print and clipboard unchanged. HTML share may create temporary files; actual save/print behavior, raster PDF visual parity with web table, native deep-link association, CI/device acceptance still pending. No new dependency, deployment or merge.

12A7.2 transit parity candidate 0.11.9+40: retain exact bundled 26 lines and 367 manually transcribed raw hotspots (not unique physical stations), official image checksum and dimensions gate. Add six transport-type filters, line filters, explicit zoom +/-/fit, station search and mapped-coverage/missing-record list, native station detail with adjacent stations, M2 branch selection, loop behavior, transfer links, Google Maps search and official/additional sources. Directory links open native detail instead of immediately leaving app. No directions or live service claims; official map download/open via external source, no new geographic coordinate dataset or independently verified marker review. Bounded pinned response consumption and fixtures. Physical gesture/layout, map image rights/live endpoint and CI acceptance pending. No new dependency, merge or deployment.

12A7.3 calculator parity candidate 0.11.10+41: preserve exact integer-hundredths web calculation and cross-web fixtures; native letter-grade dropdown plus custom point editing, field length bounds and localized invalid-field hints, 100% final disables coursework, optional previous-term pair, page-local five-language selector preserving inputs and result with RTL directionality, localized decimal display, direct GPA/final calculator routes from home and account. No persisted grades, university-specific policy automation or new dependency. Widget and numeric regression fixtures added; CI/device acceptance and visual polish pending. No merge or deployment.
