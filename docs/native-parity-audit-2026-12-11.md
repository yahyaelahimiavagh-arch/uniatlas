# Stage 12A source parity audit — 2026-12-11
Baseline: branch commit 38a268ae878450599f345a6c0cead52ce3075086, web version 0.6.0-alpha.73.12 recorded (not live verified). Source inspection, not visual/device acceptance. Previous CI: release 48747064048 success; Flutter 48747064064 analysis clean, 74 passed/5 failed. No feature is release-accepted.

## Routes and user flows
| Web source / entry | Native evidence at baseline | Gap / next acceptance |
|---|---|---|
| index.html dock: metro/forms/home/topics/services; app.js validAppRoute/renderRoute | main.dart three tabs, resource_pages reachable from CalculatorHub | 12A1 five dock entries, direct native map/forms and services panel; dock pages use pushed routes for map/forms, settings remains header; visual/Back acceptance |
| app.js dashboard, services, officialItems, useful documents | no unified official service surface | 12A1 native public service list from bundled forms and exact five static web links, dedup, useful documents and quick access; original visual grids pending |
| app.js toggleSearch/searchServices | main.dart topic query | 12A2 global grouped search across all categories, guides, universities, forms, services, calculator/toolkit routes; all-audience semantics and partial states |
| app.js renderFeatured/discoverySlides/officialNoticeDeck/discoveryOpportunity | home layout tiles | 12A3 actual featured/facts/alert carousels, reviewed content and opportunity selection, image attribution and reduced motion |
| app.js officialCalendarItems/renderOfficialCalendar | personal dates only | 12A3 official calendar projection with reviewed source, check/end/review dates, audience/locale and countdown; no cached official dates |
| app.js renderLatest/renderRecent/rememberTopic | guide list only | latest 4 verified, recent 4 topic IDs, topic detail state and ordering |
| app.js renderHomeUniversities/universityPage/universityProfile | discovery_page search/basic links, My UniAtlas | 12A4 eight home universities, directory filters type/service/sort, alias/campus search, source dates, logo/monogram/credits, coverage, campus/district/maps, Russian display names |
| app.js renderForms/formsPage, UA_FORMS | resource_pages/FormEditor, form_pdf_actions | 13 web template routes, search normalization/categories/dedup/count/direct selection, Turkish draft field validation, export/print compare |
| app.js metro route, metro.js, official-map.js | resource_pages/pinned_map_page | validate official image/version/hash, line filter/station gestures, maps links, transfer labels, no directions; visual/device review |
| grade/gpa calculators separate web pages | calculator_page/calculators | verify all controls/limits/exports/locales; no claim of pixel parity |
| app.js articlePage, native-mini.js | main.dart GuidePage | summary, reviewed date, Russian AI review notice, safe external sources, report bot deep link, AI handoff, share card; topic hierarchy/back path |
| ai-connect.html + ai-connect.js | no native equivalent verified | 12A5 exact task modes/provider selection, preview and consent, clipboard, external handoff, provider preference; no paid AI or automatic private data transfer |
| index.html community/about/footer; app.js uaCommunityLocale, setLocale | onboarding + locale/audience settings | 12A5 about/privacy, Telegram join/bot/language sync, developer and credits, feedback; native presentation, external only for external destination |
| student-auth.js account overview and actions | prior stages account/profile/privacy/sync, native gate closed | 12A6 main signed-in dashboard and workspace, avatar fresh proof, delete, export file, enrollment/recovery and step-up policy; actual native OAuth pilot |
| toolkit routes check/budget/dates/saved, My UniAtlas | native candidate | compare every field, state, save/clear, account/guest isolation, home compact summaries/collapsed state |
| offline/notifications | native extensions | device acceptance, revocation and retention, real push separate opt-in/provider approval |
| web launch routes, seo canonical pages, Telegram mini-app | native internal routes | app deep-link association and safe route parser; SEO/crawler-only markup not copied as UI; native share links and Telegram interop |
| visuals.css/pages.css/style.css/visuals.js/liquid-glass.js/glass-ui.js | design.dart/generated tokens | 12B responsive geometry, brand wordmark, actual media, animation, RTL, accessibility, scaling/reduced-motion, screenshot matrix |

## Acceptance
Use source and device evidence, five locales, Android and iOS, guest and permitted pilot account, error/stale/offline, narrow/wide and text scaling. Do not count a web fallback as native parity. Source audit is expanded but not exhaustive for individual controls, CSS, all account modes or Telegram bot/admin-only routes; follow-up slices inspect the exact implementations. No deployment, native endpoint admission, production credentials, new paid service or merge. 

### 12A2 follow-up
Global search candidate added, all-audience queries, six groups and direct native destinations. University directory API lacks aliases/campuses and translated name metadata; these must be added/verified in 12A4. Source and cached states remain distinct. Device and visual acceptance pending.

### 12A3 follow-up
Dated home facts, red notice slider, daily opportunity, calendar/countdown and latest four reviewed guides implemented as candidates. Calendar/facts additive API not deployed. Recent topics, home university cards, full-screen hero and visual/device acceptance pending.

### 12A4 follow-up
University metadata and UI candidate added; 61 source records, 51 campus records, 28 displayable hosted logo entries (not universal), 15 record-level photo entries. Held logos withheld. Network media and exact locale collation/device/rights review remain open. No deployment.

### 12A5 follow-up
Native AI Connect and public article/community actions implemented as candidates. No provider SDK/payment, no private payload. Native privacy presentation, Telegram Mini App-only features, deep-link routing and exact visual parity still open. Next: signed-in account/toolkit integration.

### 12A6.1 follow-up
12A6.1 signed-in account dashboard candidate 0.11.4+35: add account-scoped private checklist progress, monthly budget, personal deadline and saved-item summaries and direct native section routes from the verified account overview. Reuse AccountLifecycle authorization and account-bound toolkit store, refresh after returning, no guest snapshot fallback on read failure, no implicit transfer, no auth gate change. Root home/default bookmark scope, private export/clear, fresh avatar proof, deletion, enrollment/recovery and real device/CI acceptance remain open. No merge or deployment.

### 12A6.2 follow-up
12A6.2 active workspace candidate 0.11.5+36: root toolkit, public guide/search bookmarks, university detail/directory bookmarks, home My UniAtlas metrics and settings reminder route resolve the current account scope. A confirmed no-bearer state uses device guest storage; verification errors block workspace operations without blocking public content or implicitly falling back to guest. Reuse verified private toolkit authorization; refresh home panel on route return/account changes and app background. Device-local university selection remains distinct from the academic profile. No automatic cloud transfer or auth gate change. Tests added for guest/account/error/expired resolution and unavailable-store writes; CI and physical acceptance pending. Remaining: account profile university integration, full private lifecycle and foreground-screen revocation UX, export/clear, fresh proof, enrollment/recovery, visual parity. No merge/deploy.

### 12A6.3 follow-up
12A6.3 privacy/profile candidate 0.11.6+37: signed-in My UniAtlas reads university ID from verified academic profile; guest device selection stays independent, direct guest selector withheld for private/unavailable workspace; account profile editor remains the explicit write path (no implicit overwrite). Share fresh server account JSON or authorized local toolkit JSON through existing OS share plugin after confirmation; temporary share-file retention controlled by platform/plugin and not verified. Delete only authorized account-local secure toolkit key after confirmation and snapshot CAS, cancel affected date reminders first, preserve guest/cloud copies. Add clear regression. No native account deletion, fresh Google avatar proof, enrollment/recovery, gate opening, merge or deployment. CI/device acceptance pending.

12A6.4 staged sensitive client 0.11.7+38: native avatar opt-in and permanent server account deletion UI in five locales, explicit confirmation, purpose-bound 180-second S256 challenge, bearer-only confirm and strict response validation. Explicit sensitive capability is hardcoded false; no release gate changed. Google sign-out and interactive authorization with optional profile scope are NOT fresh-auth proof; server requires signed auth_time. Confirmed deletion attempts reminder and credential cleanup; local private toolkit removal remains a separate explicit pre-deletion action (automatic post-deletion purge and lost-response recovery are blockers). Browser fallback remains; not full parity. PHP/Dart contract fixtures added, CI and real device verification pending. No merge, deployment or actual account deletion.

12A7.1 forms parity candidate 0.11.8+39: use all 13 bundled web templates and deduplicated validated official links; category groups, live result count, normalized Turkish/Persian/Arabic search over multilingual title/category/subject, optional exact template selection, existing direct global-search editor route. Add local static A4 HTML export through existing OS share, escape user text, no scripts or remote assets, no server submission; output Turkish with user values as typed, existing PDF/print and clipboard unchanged. HTML share may create temporary files; actual save/print behavior, raster PDF visual parity with web table, native deep-link association, CI/device acceptance still pending. No new dependency, deployment or merge.
