# Alpha.73.12 release acceptance — 2026-12-10

## Verified evidence before full-crawl extension
GitHub Actions run 48483341312 completed successfully: validate and student-session-mysql both passed. Comparison main c69343b15d7716a7a533fcd9de2e2b4310856504 to candidate 50304c74d0a654c747edab7415e1a30b3f9e4c6f: 109 commits ahead, 0 behind, 35 changed files. CI logged 896 canonical URLs in the date-valid sitemap, not 896 individually fetched pages. Manifest 111 files, 18,344,335 bytes; installed-deployer compatibility fixture passed (150 file, 2 MiB per-file, 20 MiB total constraints). Raw initial HTML plus first-party JS/CSS 853,641 bytes; offline gzip estimate 216,267 bytes; sitemap 834,226 bytes, conditional body zero. No live field speed or load-capacity claim.

## New acceptance extension
Full crawl of every localized sitemap URL with canonical, hreflang, metadata, entity graph, breadcrumb, source citation and internal membership checks. Build reachability graph from actual root anchors, fail on orphan canonical pages. Report same-language exact duplicate titles/descriptions for editorial review rather than asserting a search penalty. Test malformed parameters, traversal-like input, Host header canonical isolation, tracking parameter canonical, noindex on account/calculators, sitemap path restrictions. No change to runtime code, no penetration test or security certification. New CI result pending.

## Release gate
- Require final CI green and inspect any duplicate/reachability reports. Check PR head still matches reviewed commit; owner merges manually.
- Use the existing private Hostinger release procedure. Do not alter DNS, cron, webhook, accounts, training crawler permissions or database settings for SEO. Verify version.json, manifest acceptance, all five languages, form deep links, metro map and actual favicon/SVG MIME and response status on deployed host.
- Validate sitemap and representative canonical pages in Search Console and Bing; inspect 200/304/404 and noindex on account pages. Check real external source availability, URL Inspection, mobile/desktop interaction and accessibility. Run Lighthouse/PageSpeed and observe field Core Web Vitals if sufficient field data exists. Local CI cannot prove host configuration, external link health, indexing or ranking.
- Configure IndexNow key only after owner verifies deployment and actual changed URL list; no automatic submission. Do not submit every URL merely because the sitemap grew.
- Maintain editorial review: eight guides checked Dec 10, remaining 52 earlier; all current guide validity through Jan 5, 2027. Review before expiry (internal Dec 24 target). No new news work or costs.

Release candidate not merged or deployed by this task. Actual Google/Bing report access and production metrics are unavailable in this repository check.

## Metadata correction — 2026-12-10
Full-crawl CI 48483691380 passed both jobs: 895 localized pages plus root, all 896 reachable, zero same-language duplicate title groups, 60 duplicate description groups. Root cause: guide collection reused home description and 11 category collections reused the first article summary, in five languages. Replace these with 60 distinct, useful localized collection descriptions and visible intro copy, preserving guide summaries, canonical URLs and source dates. Existing description values reflect the currently listed topic scope; no new factual claims. Exact same-language duplicate titles/descriptions now fail the full-crawl release test (project quality gate, not a Google ranking rule). Manifest refreshed. New CI and live release pending; no merge or deploy executed.
