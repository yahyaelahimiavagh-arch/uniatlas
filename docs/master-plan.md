# UniAtlas — Master plan
Version 1.4 · 2026-12-06 · GitHub-first editorial workflow, no admin UI requirement (not a release)

Current main code baseline: v0.6.0-alpha.31, commit `b55c849855b0e75eb0754fc52fe5e82d1227e614`. Earlier audit and historical release entries below are retained for traceability. Owner screenshot confirms manual official notice delivery in the existing facts test topic, with green official-source buttons and blue Mini App launcher; a subsequent notice_already_attempted diagnostic is visible. Scheduled next-day delivery is not yet confirmed. Draft PR #2 contains scheduler diagnostics, not merged or deployed.
 
## 0. Single launch checklist — scope frozen

Owner decision: no dedicated admin panel is required. GitHub is the durable source of truth; chat is the collaboration and review interface, not a database or unattended deployment service. Existing Studio is legacy/optional and is not a launch dependency. Do not develop more admin UI, delete existing data, remove authentication, or expose private configuration. PR #2 (Studio scheduler diagnostics) is deferred; no merge or deployment required for launch.

### A. Telegram and automated content
- [x] Private bot navigation, Mini App routing, manual fact and official-notice posts, colored buttons and shared test topic implemented and owner-tested.
- [x] Existing bounded CLI scheduler and separate delivery-attempt locks implemented.
- [ ] Confirm automatic facts and notices in the existing test topic and verify no duplicate delivery on repeat run. Owner handles Cron/private host settings.
- [ ] Make official-source monitoring → verified feed update → deployment → scheduled delivery reliable. Use approved versioned records with sources, dates, audience, expiry and dedupe.
- [ ] Add urgent/important/normal priority, approved urgent delivery independent of daily digest, student opportunities and verified event/deadline digest. Reuse existing CLI and data sources; no new topics without owner approval.

### B. Content and public web
- [ ] Review existing 28 drafts and four-language variants; publish using a validated, authenticated CLI/import workflow or existing secure workflow as needed. Add only missing essentials toward 40–60 approved guides for broad launch.
- [ ] Reconcile 61 initial university records with YÖK and verify key official links and campuses; do not invent missing fields.
- [ ] Verify official dates, eligibility and expiry; keep personal countdowns separate.
- [ ] Run one consolidated PHP/API/DB, publication gate, backup/restore, mobile/desktop/RTL, map/forms/search/Mini App and scheduler acceptance check. Preserve exact release evidence; fix blocking defects only.

### C. Pilot and launch
- [ ] Provide simple feedback/correction route and minimal privacy-safe metrics, without a dashboard.
- [ ] Obtain explicit approval for main-group destination, test permissions and retain separate test settings.
- [ ] Run the existing-group two-week pilot, resolve critical defects and launch web + Telegram.

### D. Deferred
- [ ] Music and authorized Turkish-learning library if they delay launch.
- [ ] Studio enhancements, scheduler dashboard PR #2, community reports, accounts/sync, Flutter, new cities/languages and monetization.

### Operating rules
- Work together in chat; record decisions, reviewed content, checklist status and source metadata in GitHub.
- Keep draft/review/approval/publication states and audit trail in versioned files or existing database. Chat approval must be recorded durably before publication; no automatic approval of legal guidance or translations. Use validated, idempotent CLI/import procedures with rollback where necessary; do not bypass the existing publication gate. Any new write path must be authenticated or private CLI-only.
- Owner handles private settings, Cron and production rollout approval. Assistant handles research, repository changes, tests and release preparation where tools permit. Do not assume authenticated hosting access or background execution.
- Keep existing Studio code and database intact until an equivalent secure workflow has been tested. No runtime or credential changes in this plan revision.
- No new paid services, cosmetic refactors or duplicate management interface before launch.

## 1. Mission and scope
Free, trustworthy multilingual student-life guide for every student in Istanbul, Turkish and international, including Erasmus and prospective students. The existing 500-person Telegram group is the pilot audience, not the market limit. No account required for reading. No sale of personal data or paywall for essential public guidance. Istanbul first; city-aware schema for future growth. Working brand UniAtlas; clearance and license undecided.

## 2. Product architecture and technical decisions
- Platform-independent PHP 8.3+ modular backend (8.1 compatibility only for the current prototype; use a supported runtime for production), MySQL/MariaDB via PDO, utf8mb4, JSON REST API /api/v1.
- Standard Telegram bot uses HTTPS webhook, not a persistent polling process. Mini App and public web share responsive HTML/CSS/JS. Flutter Android/iOS uses the same API; build apps on development machines or CI, not shared hosting. Do not couple user identity to Telegram. Auth only when needed for bookmarks, submissions, reminders or administration.
- UI in Turkish (default), English, Persian and Arabic; RTL/LTR, accessible typography, keyboard navigation, SVG icon system, light/dark tokens. Later Azerbaijani, Russian, French, Urdu, Turkmen based on actual demand and review capacity. Language and student eligibility are independent; all information remains discoverable. Store original Turkish source, structured facts and translations separately.
- One database, versioned API contract, editorial workflow, independent clients. No paid AI, Docker, Redis, WebSockets, resident queue worker or VPS at launch. Cron jobs run bounded batches with locks, timeouts, retry/backoff, and checkpoints. Store timestamps UTC; display/schedule Istanbul local time.
- Public GitHub repo; never include credentials, database dumps, student data, production logs or private files. Use separate project secrets, per-project DB and restricted SFTP where supported. Production deployments require tests and explicit approval; rollback and backup first.

## 3. Information architecture
| Module | Required content |
|---|---|
| Residence and public services | First/renewal residence applications, e-Ikamet, document checklist by situation, address registration and verified mobile migration-service locations, post-graduation options, student work and internship rules, e-Devlet, tax number |
| Health and insurance | Private student insurance, GSS/SGK eligibility, MHRS, hospital access, emergency guidance |
| Transport | Student Istanbulkart application, current fares and abonman, misuse penalties, metro/metrobus/rail maps, ferries, airport and night routes |
| University | All active Istanbul universities using YOK sources, campus addresses, official site, OBS, international office, academic calendar, clubs, forms; KYK/GSB and scholarships with eligibility |
| Student benefits | Discounts, Gemini student offers, Unity student resources, GitHub Education, Microsoft, JetBrains, Autodesk, Figma; conditions, country, deadline, source |
| Career | Official job-search apps, career resources, internships, legal eligibility; no paid placement |
| City and culture | Student MuzeKart eligibility and in-person process for foreigners, included museums, free sights, libraries, parks, municipal canteens, sports, Istanbul Senin, Istanbul&I and Couchsurfing |
| Events and education | ISMEK, Fatih and other municipal free classes, province days (e.g. Tokat), Ataturk Airport events, aviation festivals, TEKNOFEST, cultural festivals and public workshops |
| Rights and documents | Consumer complaint routes, consumer rights, tenant guidance, sample kira sozlesmesi, dilekce and other forms with version and review |
| Living costs | Car rental conditions and pricing, barber costs by district/service/date, other student expenses; moderated community reports, not official price lists |
| Daily discovery | One useful opportunity or practical tip daily, sourced did-you-know legal facts, weekend Istanbul events, registration deadline countdowns, university notices |
| Student toolkit | New-arrival checklist (audience-specific, locally saved), editable monthly expense calculator in TRY with user inputs and no invented costs, saved articles, university subscriptions/alerts |
| Turkish learning and community | Telegram music-of-the-day in the configured free-chat/social topic; Turkish language book library (including İstanbul / Yeni İstanbul A1–C1 where licensed), authorized audio/workbooks and free learning resources |
 
## 3a. Home and Telegram experience (approved 2026-12-06)
- Home: rotating editorial banner, quick access, one daily student opportunity, one sourced legal fact, verified weekend events, countdowns with exact deadline/timezone and eligibility, personal new-arrival checklist, monthly student expense calculator, saved articles, university notices. Keep compact cards and deep links; no duplicate category grids. Local bookmarks/checklists by default, optional account sync later. Hide empty or expired content, show review date and original source. No fake events or deadline dates.
- University encyclopedia: separate institution/campus identifiers; public, foundation, independent vocational and special/military types; official Turkish name and localized search aliases, official website, program directory, campus addresses/maps, student system, student affairs, international office, calendars by program/year, clubs, library, forms, official notices, scholarships/housing and verified transport connections. Fields individually sourced, research date distinct from editorial approval; missing fields remain null. Separate university scope from campus scope. No blanket active-status or completeness assertion without current YÖK reconciliation. Phase 1: initial directory; phase 2: comprehensive source-audited profiles and announcements; phase 3: shared API, favorites and optional university subscriptions. No private student credentials collected.
- Telegram: daily student opportunity and legal tip from approved queue; weekend digest and time-sensitive alerts in the designated topic. Admin-configured chat_id and message_thread_id, Europe/Istanbul schedule, preview/test group, enable/disable, quiet hours, dedupe, bounded cron, retry and logs. No automatic production posts before explicit owner configuration and permission test.
- Music of the day: one curated track daily in the Free Chat / Social topic, not in official guidance topics. Prefer official artist/publisher listening links (e.g. YouTube/Spotify); only distribute actual audio if public domain or redistribution license confirmed, record rights/attribution, skip if no approved track. User-suggested multilingual genres reviewed by moderators; no paid dependency.
- Bot learning library: /books or menu, filter Turkish A1–C1, textbooks/workbooks/audio, publisher, edition, level, legal access link and rights metadata. İstanbul / Yeni İstanbul series: official purchase/borrow/sample/download link as available; send files only where the license explicitly permits redistribution. Include openly licensed alternatives and public language-learning resources; do not mirror unauthorized copyrighted PDFs or media.
- Implementation gates: M04 local tools and home surfaces; M06 source-audited content + university directory; M05/M07 bot topic delivery, library and queue scheduling; M11 complete directory and validated alerts. Existing budget and editorial rules still apply.

## 4. Source and editorial policy
Every published fact: canonical ID, city/district, category, target audience and explicit eligibility, official source URL, source type, title, publication/effective date where available, verified_at, review_due_at, expiry, revision, language review status. Distinguish official source, provider offer, community report and editorial explanation. No generated legal guidance or automatic approval of machine translation. If a source changes, create a review task; never silently overwrite approved legal or financial content. Price and offer expiry must stop stale automated publication. Keep audit trail. Source links in current prototype are unverified starting points, not claims.

Editorial roles: owner, editor, reviewer; draft -> review -> approved -> published -> expired/archived; translations have own review state. Official legal/immigration and fare items require separate explicit review. Community reports include district, date, service, amount/currency, optional business name, moderation state, sample count; do not reveal contributor identity. Avoid collection of passport/ID or sensitive document scans. Define retention/deletion and KVKK review before collecting identifiable data. Use only permitted public sources, RSS, APIs, and respectful rate-limited retrieval; respect site terms and data rights.

## 5. Original milestones and acceptance gates (section 0 supersedes UI requirements)
Status legend: DONE = verified in target environment; PARTIAL = code exists but not fully validated; TODO = not implemented; BLOCKED = prerequisite missing.

| ID | Milestone | Deliverables | Acceptance gate | Status |
|---|---|---|---|---|
| M00 | Foundation | Public repo, PHP JSON API, 13 seed categories, four languages, web and bot skeleton, roadmap | Repository readback, PHP lint and smoke tests on exact committed version; no secrets | PARTIAL — foundation present; exact-release PHP/host acceptance pending |
| M01 | Hosting readiness | Confirm current Hostinger Premium limits, staging URL, PHP runtime/extensions, HTTPS, DB access, cron, outbound Telegram, file isolation, deploy/rollback | All mandatory host checks pass, no changes to existing sites; staging API responds over HTTPS | PARTIAL / BLOCKED for full acceptance — user screenshots show working web/bot; host capacity, backup/restore, cron and isolation not independently verified |
| M02 | Data and API | SQL migrations, seed import, categories, article translations, sources, revisions, events, expiry, search, pagination, public API contract | Fresh install + repeatable migrations; four-language search; no unapproved records via API; backup/restore tested | PARTIAL — PDO catalog and published article API present; migrations, live DB, pagination/search and restore acceptance pending |
| M03 | Admin and editorial | Secure owner login, roles, CSRF, session security, forms, source verification, translation workflow, preview, audit, publish/unpublish | Unauthorized writes rejected; draft invisible; approved revisions appear in all clients; restore test | PARTIAL — Studio draft editor, review/publish and batch import code present; live import, permissions, review and rollback pending |
| M04 | Design system and web | Original SVG icons, design tokens, accessible mobile-first layouts, locale picker, audience preference, separate home/topics/services, source dates, search, bookmarks/checklist local, expense calculator and discovery cards | All four locales including RTL tested on Android/iOS and desktop; fast load; no login wall | PARTIAL — app shell, four locales, map, forms, carousel, search, directory, local toolkit implemented; device QA and daily discovery pending |
| M05 | Telegram | BotFather setup, secret-verified webhook, normal text menus, Mini App entry, language selection, group posting controls, dedupe | Private chat and group smoke tests; invalid webhook rejected; correct links/locale; test group only first | PARTIAL — webhook, menus, four locales and Mini App links implemented; user approved latest correction; live deep-link regression and test-group acceptance pending |
| M06 | Content launch | 40-60 reviewed articles across core modules, official fare/map sources, initial university directory and benefit eligibility, events/courses | Every article has source, verified date, audience, expiry when applicable; four-language launch subset approved; no fabricated prices | PARTIAL — 28 review drafts / 112 translations, 61 directory records; approved article target and source/coverage audit pending |
| M07 | Automation | Cron jobs, daily tip/opportunity/music queues, weekend events, deadline and university notice alerts, authorized learning library, source-change detection, expiry, manual approval and logs | Dry-run, test-group posting, retries and lock/dedupe tested; stale content never auto-published | PARTIAL — fact/notice jobs, Studio settings, manual test delivery and separate attempt locks exist; scheduled acceptance, feed refresh, approval queue and other content types pending |
| M08 | Pilot and feedback | Existing Telegram group rollout, anonymous aggregate analytics, feedback button, correction workflow | Two-week pilot, collect real search/usage feedback, resolve critical errors and source corrections before broad release | TODO |
| M09 | Community data | Moderated price/experience reports, district comparisons, median/sample sizes, report abuse | Spam controls, date and sample disclosure, deletion workflow; no private data exposed | TODO |
| M10 | Flutter | Native Android first, four locales, shared API, offline caching, favorites, university profile, reminders, FCM later | API contract tests, airplane-mode behavior, date labels, device QA; store compliance and privacy review | TODO |
| M11 | Istanbul public release | Complete university directory, SEO public web, partnerships and student clubs, performance and security checks | No critical bugs, current source coverage, backups and monitoring, launch checklist signed off | TODO |
| M12 | Sustainable growth | Evaluate verified sponsorship/affiliate, volunteer editors, additional languages/cities | No student paywall, transparent ads, legal/tax eligibility and opt-in; only after actual usage validates need | TODO |

Execution order is the launch checklist in section 0. M09/M10/M12 follow M11. M03 editorial and security gates still apply, but a dedicated UI is not required; GitHub review and authenticated/private CLI can satisfy them. Content research and design sketches may run alongside engineering but not bypass gates. No promised calendar dates; review scope and completion at each milestone. Initial pilot targets (hypotheses): 40-60 reviewed articles, 50 actual users, at least 10 useful feedback submissions, zero unresolved high-severity accuracy/security issues.

## 5a. Historical implementation inventory — alpha.24 audit
- Web/Mini App: four languages and first-visit language/audience selection, separate home/topics/services, global search, original official metro map with hotspots, forms center (13 editable templates, 9 original official service links), unified autoplay carousel, home university strip, direct university routes and four local tools (checklist, monthly TRY budget, personal deadlines, saved items). Browser storage is not Telegram identity, sync, or offline article cache.
- University encyclopedia: 61 institution records (13 public, 44 foundation, 3 independent vocational, 1 military), 204 specific links, 18 campus records; 15 institutional photographs, one logo, 3 matched campus photographs. 72 links source-listed rather than independently tested; 46 institutions without photos. Active institution/campus completeness, OBS, offices and notices are not certified.
- Articles: 28 review drafts / 112 language variants in the curated bundle; authenticated Studio import creates review records, skips existing slugs, and does not publish. No live import or approved article count independently verified. Goal remains 40–60 reviewed and published articles, not drafts.
- Telegram: toolkit/forms/metro/universities/latest navigation and publication-gated article links; query-based ua_route launch fix at alpha.24. Owner expressed approval of correction; no independent live deep-link test. Existing chat buttons may retain old links.
- No paid dependencies introduced. No account sync, official event/deadline feed, daily scheduled posts, music queue, learning library, community submissions or Flutter app implemented/accepted by this audit.

## 5b. Historical execution batches (v1.2; superseded by section 0)
| Priority | Work | Exit criteria |
|---|---|---|
| P0 — Release acceptance | Verify live version and fresh /start and /toolkit buttons on Android; test all deep links, four locales, web/RTL, images, PHP lint, API, Studio login/import, backup/rollback and cron capability | Record exact version, pass/fail, owner evidence and unresolved issues; do not mark entire milestones DONE merely because code exists |
| P1 — Publish core content (M06) | Import existing 28 drafts safely, review source/effective date, eligibility and four translations in Studio; verify public API and bot visibility; research 22 additional drafts toward 50 | 40–60 genuinely reviewed and published articles; no drafts/expired content visible; legal and fare reviews explicit |
| P2 — Daily discovery (M04/M06) | Add today’s student opportunity and sourced legal fact in home; use approved records with source, review date, audience, eligibility and expiry; deterministic daily selection in Istanbul time | No invented/expired facts; empty state and article deep links; four locales; editorial control |
| P3 — Official calendar and university alerts (M02/M04/M06) | Structured events, registration deadlines and university notices with official links and exact dates/timezone; weekend digest, countdowns, filters by university | Verified dates and eligibility; past events suppressed; personal deadlines remain distinct; no fabricated dates |
| P4 — Directory quality (M06/M11) | YÖK reconciliation, campus addresses and source-audited photos, direct OBS/OIS, international offices, student affairs, calendar/form links and notices | Verify identity, address, rights and source for each entry; explicit missing fields, no guessed photos; check broken links |
| P5 — Telegram automation (M05/M07) | Admin-approved daily opportunity/legal queue, weekend digest, deadline alerts; configured topics, bounded Istanbul-time cron, retries, dedupe, quiet hours, dry-run/test group. Then one daily licensed music link and /books Turkish-learning library with level and rights metadata | Owner configuration and explicit production enablement; test posts only until accepted; no unlicensed downloads or stale guidance |
| P6 — Pilot (M08) | Feedback and correction workflow, privacy-safe usage metrics, two-week pilot | Resolve critical bugs, track real usage and editorial capacity before broader launch |
| P7 — Later expansion (M09–M12) | Moderated community cost data, Flutter, Istanbul release, growth | Existing milestone gates and no unnecessary spending |

Recommended content gap list for the next 22 drafts: residence first application, residence renewal documents, address registration and mobile migration services, student private insurance, Istanbulkart fares/abonman, card misuse rules, ferries, airports/night transport, KYK/GSB eligibility, dormitories, official employment resources, Gemini student eligibility, libraries, municipal sports, free museums, museum-card procedure, Fatih courses, Istanbul Senin, cultural exchange, rent increases, and moderated living-cost methodology. This is a research queue, not 22 verified claims.

## 6. Hosting strategy and budget
Existing Hostinger Premium Web Hosting and elahimiavagh.com are historically confirmed, live capacity not confirmed. Prefer an isolated staging subdomain (e.g. uniatlas.elahimiavagh.com if DNS/SSL/quota allow); alternative /uniatlas/ path only with equivalent private-file isolation. Do not modify other projects or root site. No new hosting/domain subscription for MVP. Existing renewal cost unchanged; future app store fees or domain/brand costs require separate review. See hosting-preflight.md. 
Cache catalog responses, compress assets, paginate, use indexes and connection reuse within a request; limit background batches, avoid frequent whole-site crawling, and monitor shared CPU, RAM, I/O and PHP workers. Upgrade only if measured sustained limits remain after optimization. Keep SQL exports and standard PHP API portable.

## 7. Working method
At each milestone: update issue/checklist -> implement on feature branch -> lint/test -> review -> merge -> stage -> acceptance check -> update status. Production deployment separate, approved and reversible. Track changelog, open defects, resource usage, and decisions. No credentials in chat, logs, repo or URLs. No real student data in dev. At milestone close record commit SHA, test results, deployment state and remaining blockers. Current next action: A and B in parallel where practical, then C. The owner handles private host/Cron configuration. No real-group enablement before explicit approval and acceptance. No further Studio development.

## Official technical references
- https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger/
- https://www.hostinger.com/support/which-databases-and-data-tools-are-supported-at-hostinger/
- https://www.hostinger.com/support/which-web-standards-and-connectivity-features-are-supported-at-hostinger/
- https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/
- https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/
- https://core.telegram.org/bots/api
- https://core.telegram.org/bots/webapps

### 2026-12-06 — Student toolkit
M04 partial: local checklist, monthly TRY budget and annual estimate, personal dates (Istanbul calendar days), article/university bookmarks. Four languages. No official deadlines, background reminders, sync or account. Static syntax, routes, date and input tests passed; browser and host acceptance pending. M06/M07 approved daily content and notifications remain separate.

### 2026-12-06 — Telegram navigation sync
M05 partial: four-language toolkit, forms, metro, university directory and latest published guides in existing webhook. Private chat uses Mini App deep links; group inline menus use HTTPS URL buttons. Personal toolkit storage stays in the browser. Published articles use the same SQL publication/verification/expiry gate as the public API; no drafts or scheduled posts. No token, webhook secret or bot configuration changed. PHP runtime, live Telegram and hosting deployment remain pending.

### 2026-12-06 — Telegram deep-link fix
Bot routes use the allowlisted ua_route query parameter rather than Telegram's launch fragment. After SDK initialization the app restores internal route and consumes the parameter while preserving other query parameters. Legacy browser hashes remain supported. Request fresh Telegram buttons after deployment. Simulated launch tests passed; live Telegram acceptance pending.

### 2026-12-06 — Daily discovery (alpha.25)
P2 partial: main full-width photo slider shows sourced did-you-know guide summaries, red independent 8-second carousel shows selected important approved guide slugs with clearly labeled Istanbul last-check dates, daily opportunity rotates deterministically by Istanbul calendar day. Existing approved articles API and Studio workflow reused; no new DB migration. No published records means existing generic welcome/service slides and explicit empty states, not invented facts. Source verification, expiry, review dates and audience checked; all links open full article. Red selection currently uses curated code allowlist, not a standalone editor-controlled notice feed; event dates, notices, deadlines and management of alert priority are P3. No scheduled Telegram posts or separate bot changes in this release. Syntax and fixture tests passed, live acceptance pending.

### 2026-12-06 — Practical facts and official notices (alpha.26)
Seven independently researched, short source-linked facts with four translations, audience and 30-day review cutoff; separate from the Studio draft article bundle. Main carousel uses actionable statements instead of article headings and remains populated even with no published articles. Official notices red carousel uses a dedicated UA_OFFICIAL_NOTICES JSON constant, actual publication date, scan date, display cutoff, official HTTPS domain validation and direct source link; initially two ÖSYM notices. Notice cutoff is editorial display expiry unless the source gives a deadline. Daily source monitoring: refresh the isolated notice data only after direct official verification; no legal interpretations or automatic Studio approvals. If no new relevant item, retain valid items; never fabricate updates. External scheduled task is separate from production cron; its availability and live deployment must be confirmed. No database changes.

### 2026-12-06 — Telegram test-only daily facts (alpha.27)
M05/M07 partial: reuse website facts via JSON extraction, private preview, admin-only group/topic ID discovery, configured test group/topic only manual delivery, opt-in CLI daily job, private once-per-day attempt lock, source/review date and expiry. Disabled by default. Test group ID, topic, owner configuration, cron and actual delivery acceptance pending. Production posting not enabled.

### 2026-12-06 — Visual fact posts and test-group Mini App (alpha.28)
User screenshot confirms alpha.27 /uatestid and /uafact delivered in the test topic. Alpha.28: formatted four-language caption, category images reused from website Pexels URLs, green source and blue app buttons, neutral more-guides link; gold emoji motif only. sendPhoto with text fallback only on definite HTTP 400; no retry on ambiguous outcome. /uaapp sends pin-ready menu only for configured test group/topic admin; no auto-pin. getMe.has_main_web_app and username gate direct t.me startapp links, otherwise website fallback. Main Mini App must be configured in BotFather. App accepts allowlisted start parameters. Existing daily dedupe/config/cron gates unchanged. JS syntax and route tests passed; PHP and actual image/button/link delivery pending. Custom branded image artwork not yet implemented.

### 2026-12-06 — Studio bot controls (alpha.29)
User screenshots confirm photo delivery, colored buttons, /uaapp and pinned test launcher at alpha.28. Direct per-section Mini App acceptance not yet confirmed. Studio now includes owner/password/CSRF protected test-fact settings, bound to pre-existing private destination, language/audience/time, manual and daily switches, saved-settings text preview, daily attempt state. Private JSON override is written atomically and validated against legacy destination. No automatic enabling, no actual cron installed, no production retarget. Existing CLI job honors managed Istanbul time; run every five minutes for configurable schedule. Legacy configuration remains valid. Other message types remain planned. Static checks only; PHP/host acceptance pending.

### 2026-12-06 — Official notices in Telegram (alpha.30)
Owner reports existing daily fact cron and controls work; screenshot confirmed disabled CLI run, subsequent enablement/dedupe reported, first next-day scheduled send not yet independently verified. Added separate test-only notice settings bound to existing private test chat, user-confirmed distinct topic, four languages, audience, Istanbul time and switches (off by default). Existing --daily-fact cron runs both independent jobs; no new cron. Reads UA_OFFICIAL_NOTICES from website, rejects stale (>2 calendar days), future, expired, unrelated or invalid-source items. One digest per day with up to two unseen notices; ID and URL attempts retained 90 days. Attempt-before-send; no retry after ambiguous result. Private /uanoticepreview fa and admin /uanotice. No production posting; owner must verify topic ID via /uatestid. Static checks only; live PHP and notice acceptance pending. Opportunities, music, licensed books and event digest remain next milestones.

### 2026-12-06 — Shared test topic (alpha.31)
Owner requests facts and official notices in the same existing test topic. Removed distinct-topic restriction in Studio save and bot settings validation. Default notice topic inherits verified fact topic; manual and daily notice switches remain off until explicitly configured. Existing group guard, administrator check, passwords, CSRF, separate delivery state and schedules remain unchanged. No extra topic or cron needed. Static checks passed; live acceptance pending.

### 2026-12-06 — Manual notice acceptance and scope freeze (master plan 1.3)
Owner screenshot confirms manual /uanotice in the existing facts topic, colored buttons and a later notice_already_attempted diagnostic. This is evidence of manual delivery, not automatic scheduled execution. PR #2 adds private scheduler heartbeat and Studio status; draft only, PHP acceptance and manifest refresh pending. Section 0 consolidates launch work and defers nonessential expansion. No runtime, destination or private setting changes in this documentation update.

### 2026-12-06 — Owner decision: no admin panel (v1.4)
Dedicated Studio development removed from launch scope. GitHub-first content review and secure publication replace the proposed UI work. Existing Studio and data retained as optional legacy functionality; PR #2 deferred. No runtime changes.

### 2026-12-06 — Alpha.32 release candidate (PR #3; not deployed)
Priority notice lanes, per-item same-day urgent approval, shared dedupe, one GitHub notice JSON source and deterministic feed generator, matching web/bot freshness checks, regression tests and read-only CI checks added. Existing feed dates and two notices preserved; no new source review or live post claimed. Manifest hashes updated for changed runtime files; CI results and live deployment still pending. A. automated source discovery/review and authenticated deployment remain separate; generator validates metadata and syncs files, but does not itself fetch or approve news. Existing test group and cron unchanged. No Studio changes.

### 2026-12-06 — Official source discovery (PR #3)
Previous alpha.32 CI run 47679690419 succeeded. Added five official source indexes (ÖSYM, İstanbul İl Göç, UİGM, İBB, Metro İstanbul), bounded Python link monitor with tests, and read-only scheduled candidate artifact workflow. Default-branch merge and actual scan still required; YÖK endpoint verification pending. Current two ÖSYM source details rechecked on 2026-12-06; approved snapshot unchanged. Candidate discovery is not content approval or live publication. No automatic group posts, new Hostinger cron or Studio changes. Updated CI result for the expanded branch pending.

### 2026-12-06 — Alpha.32 CI and repeat-command acceptance
Final expanded PR #3 CI run 47679906435 passed PHP syntax/smoke/priority tests, monitor fixtures, JavaScript/feed checks and manifest integrity. Merged to main at d1f13a44d4da68beb21afecb379ccfce2fa40f47. Owner screenshot at 20:35 Istanbul shows /uafact and /uanotice repeat attempts blocked in the same test topic. Screenshot does not establish alpha.32 hosting or scheduled delivery. Live deploy, next-day Cron and real discovery artifact remain pending; no production-group retarget.

### 2026-12-06 — Alpha.32 promoted; student opportunity candidate
Alpha.32 merged to deploy via PR #4 (71ddea1ec47a815d746e5a3dc3671d443c716508); live Hostinger version could not be independently read. Student opportunity candidate adds three provider-linked records (İSMEK, GitHub Education, BTK Akademi), four locales, explicit review cutoff 2026-12-20 (not a registration deadline), shared Istanbul-day selection and manual test-topic /uaopportunity plus private /uaopportunitypreview. No automatic opportunity posting yet; existing test destination and schedules unchanged. Eligibility and availability must be checked at source. CI, deployment and live test pending. Events/deadlines and automatic opportunities remain open.

### 2026-12-06 — Alpha.33 live manual opportunity acceptance
Owner confirmed at 21:41 Istanbul that both /uaopportunitypreview fa in private chat and /uaopportunity in the existing test group respond. Alpha.33 was merged to main via PR #5 and deploy via PR #6; CI run 47680518817 succeeded. Manual command responsiveness is accepted; exact message content, website parity, scheduled opportunity posting and next-day Cron remain separate acceptance checks. Next: verified events/deadlines and scheduled opportunity delivery using existing infrastructure; no Studio or new topic required.

### 2026-12-06 — Alpha.34 calendar and opportunity scheduler candidate
Shared calendar JSON and generator, four-language home countdown cards and /uacalendar in private chat or existing authorized test topic. Three initial source-checked records: e-YDS registration deadline 10 Dec (capacity may fill earlier), exam 19 Dec (registered candidates only), and İBB Savaş ve Barış scheduled 16–19 Dec at Harbiye (check ticket availability). Separate editorial review cutoff hides stale dates before actual event expiry; no invented closing time or availability. Sources: https://www.osym.gov.tr/e-yds-202612-ingilizce-basvurularin-alinmasi and https://sehirtiyatrolari.ibb.istanbul/haber/ibb-sehir-tiyatrolari-aralik-ayinda-34-oyunu-seyirciyle-bulusturuyor. Existing CLI adds opportunity job at max(10:30, configured fact time) Istanbul, using existing test-only daily-enabled guard and separate opportunity attempt lock; manual and cron share that lock. No new Cron/config/topic/admin UI. Calendar is on-demand only; weekly digest remains open. CI and host acceptance pending.

### 2026-12-06 — Alpha.34 calendar acceptance
CI run 47687072991 passed; PR #7 merged to main and PR #8 to deploy (ab466e8305528bd3e9757294683e28205b295402). Owner confirmed /uacalendar fa following the requested private-chat and existing test-group check. Manual calendar acceptance recorded based on owner report; website visual verification, scheduled opportunity delivery and real source monitoring still pending. Next: weekly verified event/deadline digest using existing test-only Cron and deduplication, then complete approved content. No new panel or topic.
