# Russian rollout — Alpha.62 foundation

13 translated source-directory categories; public /ru/ page; private /ru and /start ru; language-menu preview; links from web settings/home/onboarding and Telegram landing. No new eligibility claims. Existing Turkish catalog links are not a fresh verification. Russian page is labeled preliminary; no Russian fallback pretending to be a reviewed translation. Four existing app/API locales remain unchanged.

Remaining before five-locale launch: translate and review all UI dictionaries and 40 guide records, source facts, notices/calendar/opportunities, university fields/search, forms UI, bot callbacks and commands, APIs/DB locale validation, covers with Cyrillic font tests, native Mini App, and locale-specific SEO. Do not expand LANGUAGES until all dependent code and existing DB records are compatible. No changes to scheduler, broadcast routing, credentials, or database.

Acceptance: CI PHP/JS and manifest; on live host visit /ru/ and all 13 topic anchors; private /ru and deep link /start ru; language picker Russian preview and return to four existing locales; browser/Mini App links; mobile layout. Full translation is not complete.

## 2026-12-07 — owner requires full Russian before merge

PR #61 must stay draft. Staged all 40 Russian guide translations in guide-feed.php with explicit pending Russian review; public access is blocked. Added translations of all 44 facts, 18 opportunities, 2 notices and 3 calendar records in content-review/ru-feed-translations.json, keyed by ID and original source text. Added 10 core UI dictionaries in content-review/ru-core-ui.json. These are staged and not wired into the existing four-locale application. CI verifies coverage and source alignment; no fresh official source re-verification or independent Russian editorial review claimed. Remaining: forms, map, university localized aliases, native and bot dictionaries, review and integrate staged data, full API and DB compatibility, covers, web and bot behavior, full regression acceptance. Do not merge until complete.
