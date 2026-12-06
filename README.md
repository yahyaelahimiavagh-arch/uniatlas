# UniAtlas — Istanbul student guide

Working name, v0.6.0-alpha.25 development prototype (repository baseline; live deployment not independently verified). Free public information for Turkish and international students. Telegram chat, Telegram Mini App and future Flutter clients share a platform-neutral JSON API. No login required for reading; no paid dependencies.

## Local run
Requires PHP 8.1+ with curl for Telegram integration.

```sh
php -S 127.0.0.1:8080 -t public
```

Open http://127.0.0.1:8080 . API: `/api/v1/catalog.php?lang=tr&audience=all`. Run `php tests/smoke.php`.

## Deploy
Use HTTPS, PHP 8.1+, and set the web document root to `public/`. Do not expose `data/`, `src/`, or secrets. On shared hosting, place those folders outside the document root and retain relative paths (or adjust paths deliberately). Set `TELEGRAM_BOT_TOKEN`, `TELEGRAM_WEBHOOK_SECRET` (random 32+ safe characters), and `MINI_APP_URL` (HTTPS URL of public home) in server-side environment. Do not commit credentials. Set the bot webhook to `https://YOUR_HOST/webhook.php` with the same `secret_token` using Telegram Bot API; configure Mini App/menu button via BotFather if desired. `/start` opens the text navigation and offers the graphical app in private chat. Group messages are not archived. No student accounts yet. PDO/MySQL catalog and article APIs and an owner editorial workflow exist; keep database credentials private, verify migrations and backups before production changes.

## What is implemented in the repository
- Four-language responsive web/Mini App, language and audience preferences, global search, separate pages, official metro map, editable Turkish forms and dual home carousels (did-you-know and dated important guidance), plus daily student opportunity.
- University directory: 61 records, 204 links, 18 campus records; partial photo and field coverage.
- Local student toolkit: newcomer checklist, TRY budget, personal countdowns and article/university bookmarks.
- PDO catalog and publication-gated article API; Studio editor, review and import bundle (28 drafts, 112 language variants, not automatically published).
- Telegram menus and query-based deep links, secret-verified webhook, published guides. No automatic posting yet.
- Repository implementation does not establish production acceptance; source verification, live tests and publication remain separate.

## Next milestones
1. Verify live release, PHP/API/Studio, backup and fresh Telegram links.
2. Review/publish the existing bundle and research additional articles toward 40–60 approved guides.
3. Add daily discovery, official events/deadlines and university notices; improve directory coverage.
4. Add approved Telegram schedules, music links and licensed learning library; test group first.
5. Pilot, community data and Flutter after acceptance.

See [Master plan 1.2](docs/master-plan.md) for milestone status, priorities and acceptance gates.

See `docs/architecture.md` and `docs/backlog.md`. No brand/domain clearance has been performed.
