# UniAtlas launch acceptance — Alpha.52

Scope frozen: web + Telegram; no new features before launch. Owner reported Alpha.51 installed. Alpha.49 screenshot showed scheduler heartbeat at 08:55:01 Istanbul, but actual scheduled messages remain unconfirmed.

## Automated checks
- Four-language HTTP API, guide lists and details, invalid filters, HTTP method guards, private paths in a local public-only docroot.
- Asset hash cache busting, manifest integrity, existing PHP/JS/cover/scheduler/content tests.
- Local test does not verify live MySQL, HTTPS admin session, actual host document-root isolation or actual Telegram delivery.

## Live owner acceptance (one pass)
1. Version.json shows 0.6.0-alpha.52; open website and Mini App on mobile; check four languages and search, guide detail, university, forms, official map (zoom and download).
2. In existing test topic check actual scheduled messages, and /uastatus after the scheduled times. No notice is expected if there is no eligible fresh item. Do not reset dedupe state.
3. Verify private files are inaccessible and admin is protected. Back up database, private configs and delivery state; retain known-good deployment. Do not expose credentials.
4. Explicitly approve main group/topic destination before any migration, retain test settings. Pilot before broader launch. Incomplete directory coverage remains clearly labeled.

No paid dependencies, schedule changes or production group changes.

Local PHP development server may serve the public HTML shell for unknown paths. The isolation test requires absent public files and either a denial/not-found response or the exact public shell; a temporary private canary outside the document root is also tested. This is not a claim about production routing.
