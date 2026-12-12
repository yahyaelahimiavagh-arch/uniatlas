# F0.3 — Current web/native action matrix
Baseline 321705cdeaa27356441ea1d27b91347861409351, 2026-12-11.
Source inspection of index.html, app.js, metro.js, and native files named below.
Not exhaustive per-control verification, live acceptance or screenshot proof.
Status: implemented = code exists; gap = observed mismatch; pending = not proven.

| Web route / action | Web evidence | Native evidence | Status / next |
|---|---|---|---|
| Home + 5 dock destinations | index.html page-* and app.js renderRoute | main.dart _publicTab/_selectTab/_dock | Implemented; test warm tab state and back on device |
| Public route validation | app.js validAppRoute/resolveLaunchRoute | public_routes.dart, main.dart _navigatePublicRoute | Internal allowlist equivalent by inspection; new cross-source regression. Dedicated OS link excludes settings/private toolkit by design; verified association remains F3. |
| Language and student audience | firstLanguage/chooseLanguage/saveAudience | main.dart onboarding/preferences/settings | Implemented; verify all 5 languages and RTL, no unintended reset |
| Home discovery + notices + opportunity + calendar | renderFeatured/officialNoticeDeck/renderOfficialCalendar | home_modules.dart, main.dart _homeChildren | Implemented; live data/freshness still F0.2; error/empty/expiry test review |
| Home section sequence | index.html home-my-uniatlas, shortcuts, universities, toolkit, featured services, documents, latest, recent, community | main.dart _homeChildren/_quickAccess | Gap: toolkit before My UniAtlas, services bundled with shortcuts, extra guide list/discovery tiles; compare intended web order and remove or justify duplicates in F1.1 |
| Home layout policy | static web order | home_layout.dart optional sections | Native extension; missing live JSON falls back. Check policy does not hide required parity modules. |
| Global search | searchServices/searchNavigate | global_search.dart and main.dart search entry | Implemented; verify grouping, debounce, source locale/scope, partial failures and navigation |
| Topics + article | topicPage/articlePage/renderLatest/renderRecent | topic_cards.dart, main.dart GuidePage/topic view, recent_panel.dart | Implemented; compare exact reviewed/source/share/report/AI actions and empty states |
| University directory/profile | renderHomeUniversities/universityPage/universityProfile | university_widgets.dart/discovery_page.dart | Implemented; compare all filters, links, coverage, campus attribution, bookmark |
| My UniAtlas | renderMyUniAtlas | my_uniatlas_panel.dart | Implemented; compare selected university/next deadline, account and guest scopes |
| Official services and useful documents | services/officialItems/dashboard | services_panel.dart, official_services.dart, main.dart _quickAccess | Implemented; compare exact dedup and document ordering, official URLs |
| 13 forms + print | formsPage/renderForms | resource_pages.dart FormEditor, form_pdf_actions.dart | Implemented; cross-source form ID fixture; verify each field, Turkish output, print/share |
| Metro + station search + reset + offline | metro.js render/offlineExport/stationMapsUrl | resource_pages.dart/pinned_map_page.dart/transit_station_page.dart/offline_transit.dart | Implemented; compare every map control, verified markers, transfer and GPS behavior |
| Final-grade and GPA separate web pages | grade-calculator.html/gpa-calculator.html | calculator_page.dart/calculators.dart | Implemented; compare controls, limits and numeric fixtures |
| Checklist | tkPage check | toolkit_page.dart/toolkit.dart | Implemented; RTL numeric progress fixed 0.11.43 |
| Budget | tkPage budget: input-time persistence and totals | toolkit_page.dart explicit Save | Gap: no live preview and empty values fail strict parse; implement draft/live totals and safe clearing while retaining explicit private writes; review guest autosave separately F1.5 |
| Personal deadlines | tkPage dates: upcoming then past, ascending dates | toolkit_page.dart/toolkit.dart | Gap fixed 0.11.43; stable tie ordering, Istanbul day; verify actual UI |
| Saved items | tkBookmark: unshift newly saved | toolkit.dart toggleSaved | Gap fixed 0.11.43; new entries first without rewriting old stored order; native filtering extension |
| Community / footer / settings | index.html + uaCommunityLocale | community_panel.dart/atlas_footer.dart/about_page.dart | Implemented; compare actual links, labels, version and credits; Telegram-only APIs excluded |
| AI Connect | ai-connect.html | ai_connect.dart/ai_connect_page.dart | Implemented candidate; compare provider/mode/consent/copy and handoff |
| Account | student-account.html/student-auth.js | account_page.dart, native session and lifecycle | F2 blocker: public web Google enrollment vs gated native; do not describe web as pilot-only |
| Privacy / SEO / browser-only / Telegram host | privacy.html, seo.php, seo-content.php, Telegram Mini App APIs | About/privacy web link and native public routes | Privacy native disclosure F3; SEO crawler markup and host APIs not literal native UI; user-facing equivalents reviewed individually |
| Notifications, offline, GPS, local history | native extensions | notice center, reminders, public cache, nearby stations | Implemented; not evidence of physical acceptance |

New regression tests read exact validAppRoute regex from app.js and compare
representative allowed/rejected path boundaries and generated 13 form IDs.
This is a source contract fixture, not exhaustive string-language proof or
device navigation verification. Toolkit ordering tests preserve stored snapshot
and existing private authorization paths. Next: finish inventory of exact action
controls and states; F0.2 live public smoke still pending. No gate, production
or hosting changes. No feature expansion beyond parity.

## 0.11.44+75 follow-up
- Home ordering now follows inspected web sequence: editorial/news rail, My UniAtlas, shortcuts, university rail, toolkit, official services/documents, latest reviewed guides, recent, community/footer. Native opportunity list and notice center retained adjacent to respective modules. Extra generic guide/explore rows removed; all guides remain available through topics/search. Legacy layout ordering no longer rearranges these modules; optional presence still honored. Device visual review pending.
- Budget preview recalculates exact monthly/annual cents locally on every valid edit; empty is zero, invalid draft cannot save. Explicit Save retained for both scopes to avoid unauthorized or unintended persistence, unlike web input-time persistence; guest autosave still a parity decision. No background upload.
- Prior CI failed because formRecords merges editable templates and external document links; filter non-URL rows for template set comparison. No user-facing form/link removal. Fixed interpolation lint. Current CI pending.

## 0.11.45+76 follow-up
- Web searchServices queries audience=all, topicPage catalog is all and articlePage slug fetch defaults all. Native global search already queried all but reopening its saved article or explicit public link used selected audience; fix all-scope explicit public navigation, preserving current preferences and account-bound toolkit authorization. Ordinary home/topic browse remains filtered. Category result navigation shares same code; keyboard dismissed before opening result.
- Web metro choose resets query, sets type, clears zoom; reset clears selection/type/query. Native line tap previously kept search and reset cleared only line. Align selection/reset of directory and map filter, clear stale focus. Resource load failure now has retry. Actual map zoom reset on repeated identical filter and all device gestures require separate verification.
- Article source and review date, Russian disclosure, save, AI, report, native/Telegram share found in actual code. Form local editor has source, Turkish preview, PDF/HTML share, copy; physical export/print and exact field/UI comparison remain open. No claim of full parity.

- Follow-up map focus epoch resets viewport even when selecting same filter repeatedly, stale post-frame focus rejected. Widget tests for resource retry, public article link under different audience, and search clear on line select. CI and physical behavior pending.

## 0.11.46+77 follow-up
My UniAtlas web picker uses full university records and localized names. Native now queries all public directory records, uses universityName, retains guest/account separation and rechecks guest identity before local select. Mask and invalidate private summary on background, resume only authorized workspace; stable deadline ties consistent with toolkit. Directory filters, reset, official coverage/cards, source/date, campus photo/gallery/map links present. Reset disabled at default and external link port guard added. AI Connect has eight modes, seven providers, copy, preferred provider and confirmation; canonical language-aware public URL now used in prompt. No automatic third-party request without confirmation. Settings includes bot language alignment and community links, language/audience, reminders, cache and about. Actual provider handoffs, all visual states, public endpoint and OS verification pending. Prior retry test exposed a real Future-returning setState crash; fixed resource/favorites callbacks. CI pending.
