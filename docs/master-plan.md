# UniAtlas — Master plan
Version 1.0 · 2026-12-06 · Planning baseline (not a release)
 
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
| Daily discovery | One useful opportunity or practical tip daily, weekend event digest, time-sensitive deadline alerts |
 
## 4. Source and editorial policy
Every published fact: canonical ID, city/district, category, target audience and explicit eligibility, official source URL, source type, title, publication/effective date where available, verified_at, review_due_at, expiry, revision, language review status. Distinguish official source, provider offer, community report and editorial explanation. No generated legal guidance or automatic approval of machine translation. If a source changes, create a review task; never silently overwrite approved legal or financial content. Price and offer expiry must stop stale automated publication. Keep audit trail. Source links in current prototype are unverified starting points, not claims.

Editorial roles: owner, editor, reviewer; draft -> review -> approved -> published -> expired/archived; translations have own review state. Official legal/immigration and fare items require separate explicit review. Community reports include district, date, service, amount/currency, optional business name, moderation state, sample count; do not reveal contributor identity. Avoid collection of passport/ID or sensitive document scans. Define retention/deletion and KVKK review before collecting identifiable data. Use only permitted public sources, RSS, APIs, and respectful rate-limited retrieval; respect site terms and data rights.

## 5. Milestones and acceptance gates
Status legend: DONE = verified in target environment; PARTIAL = code exists but not fully validated; TODO = not implemented; BLOCKED = prerequisite missing.

| ID | Milestone | Deliverables | Acceptance gate | Status |
|---|---|---|---|---|
| M00 | Foundation | Public repo, PHP JSON API, 13 seed categories, four languages, web and bot skeleton, roadmap | Repository readback, PHP lint and smoke tests on exact committed version; no secrets | PARTIAL |
| M01 | Hosting readiness | Confirm current Hostinger Premium limits, staging URL, PHP runtime/extensions, HTTPS, DB access, cron, outbound Telegram, file isolation, deploy/rollback | All mandatory host checks pass, no changes to existing sites; staging API responds over HTTPS | TODO / live access blocked |
| M02 | Data and API | SQL migrations, seed import, categories, article translations, sources, revisions, events, expiry, search, pagination, public API contract | Fresh install + repeatable migrations; four-language search; no unapproved records via API; backup/restore tested | TODO |
| M03 | Admin and editorial | Secure owner login, roles, CSRF, session security, forms, source verification, translation workflow, preview, audit, publish/unpublish | Unauthorized writes rejected; draft invisible; approved revisions appear in all clients; restore test | TODO |
| M04 | Design system and web | Original SVG icons, design tokens, accessible mobile-first layouts, locale picker, audience preference, category details, source dates, search, bookmarks local | All four locales including RTL tested on Android/iOS and desktop; fast load; no login wall | TODO |
| M05 | Telegram | BotFather setup, secret-verified webhook, normal text menus, Mini App entry, language selection, group posting controls, dedupe | Private chat and group smoke tests; invalid webhook rejected; correct links/locale; test group only first | TODO |
| M06 | Content launch | 40-60 reviewed articles across core modules, official fare/map sources, initial university directory and benefit eligibility, events/courses | Every article has source, verified date, audience, expiry when applicable; four-language launch subset approved; no fabricated prices | TODO |
| M07 | Automation | Cron jobs, daily tip/opportunity queue, event calendar, source-change detection, expiry, manual approval and logs | Dry-run, test-group posting, retries and lock/dedupe tested; stale content never auto-published | TODO |
| M08 | Pilot and feedback | Existing Telegram group rollout, anonymous aggregate analytics, feedback button, correction workflow | Two-week pilot, collect real search/usage feedback, resolve critical errors and source corrections before broad release | TODO |
| M09 | Community data | Moderated price/experience reports, district comparisons, median/sample sizes, report abuse | Spam controls, date and sample disclosure, deletion workflow; no private data exposed | TODO |
| M10 | Flutter | Native Android first, four locales, shared API, offline caching, favorites, university profile, reminders, FCM later | API contract tests, airplane-mode behavior, date labels, device QA; store compliance and privacy review | TODO |
| M11 | Istanbul public release | Complete university directory, SEO public web, partnerships and student clubs, performance and security checks | No critical bugs, current source coverage, backups and monitoring, launch checklist signed off | TODO |
| M12 | Sustainable growth | Evaluate verified sponsorship/affiliate, volunteer editors, additional languages/cities | No student paywall, transparent ads, legal/tax eligibility and opt-in; only after actual usage validates need | TODO |

Development order: M00 -> M01 -> M02 -> M03 -> M04 -> M05 -> M06 -> M07 -> M08 -> M09 -> M10 -> M11 -> M12. Content research and design sketches may run alongside engineering but not bypass gates. No promised calendar dates; review scope and completion at each milestone. Initial pilot targets (hypotheses): 40-60 reviewed articles, 50 actual users, at least 10 useful feedback submissions, zero unresolved high-severity accuracy/security issues.

## 6. Hosting strategy and budget
Existing Hostinger Premium Web Hosting and elahimiavagh.com are historically confirmed, live capacity not confirmed. Prefer an isolated staging subdomain (e.g. uniatlas.elahimiavagh.com if DNS/SSL/quota allow); alternative /uniatlas/ path only with equivalent private-file isolation. Do not modify other projects or root site. No new hosting/domain subscription for MVP. Existing renewal cost unchanged; future app store fees or domain/brand costs require separate review. See hosting-preflight.md. 
Cache catalog responses, compress assets, paginate, use indexes and connection reuse within a request; limit background batches, avoid frequent whole-site crawling, and monitor shared CPU, RAM, I/O and PHP workers. Upgrade only if measured sustained limits remain after optimization. Keep SQL exports and standard PHP API portable.

## 7. Working method
At each milestone: update issue/checklist -> implement on feature branch -> lint/test -> review -> merge -> stage -> acceptance check -> update status. Production deployment separate, approved and reversible. Track changelog, open defects, resource usage, and decisions. No credentials in chat, logs, repo or URLs. No real student data in dev. At milestone close record commit SHA, test results, deployment state and remaining blockers. Current next action M01; M02 only after environment and architecture are confirmed (local development can continue without touching production).

## Official technical references
- https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger/
- https://www.hostinger.com/support/which-databases-and-data-tools-are-supported-at-hostinger/
- https://www.hostinger.com/support/which-web-standards-and-connectivity-features-are-supported-at-hostinger/
- https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/
- https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/
- https://core.telegram.org/bots/api
- https://core.telegram.org/bots/webapps
