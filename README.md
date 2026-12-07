# UniAtlas — Istanbul student guide

Working name, v0.6.0-alpha.31 development prototype (repository baseline; live deployment not independently verified). Free public information for Turkish and international students. Telegram chat, Telegram Mini App and future Flutter clients share a platform-neutral JSON API. No login required for reading; no paid dependencies.

## Local run
Requires PHP 8.1+ with curl for Telegram integration.

```sh
php -S 127.0.0.1:8080 -t public
```

Open http://127.0.0.1:8080 . API: `/api/v1/catalog.php?lang=tr&audience=all`. Run `php tests/smoke.php`.

## Deploy
Use HTTPS, PHP 8.1+, and set the web document root to `public/`. Do not expose `data/`, `src/`, or secrets. On shared hosting, place those folders outside the document root and retain relative paths (or adjust paths deliberately). Set `TELEGRAM_BOT_TOKEN`, `TELEGRAM_WEBHOOK_SECRET` (random 32+ safe characters), and `MINI_APP_URL` (HTTPS URL of public home) in server-side environment. Do not commit credentials. Set the bot webhook to `https://YOUR_HOST/webhook.php` with the same `secret_token` using Telegram Bot API; configure Mini App/menu button via BotFather if desired. `/start` opens the text navigation and offers the graphical app in private chat. Group messages are not archived. No student accounts yet. PDO/MySQL catalog and article APIs and an owner editorial workflow exist; keep database credentials private, verify migrations and backups before production changes.

## What is implemented in the repository
- Five-language responsive web/Mini App (Russian on Alpha.62 draft; release acceptance pending), language and audience preferences, global search, separate pages, official metro map, editable Turkish forms and dual home carousels (did-you-know and dated important guidance), plus daily student opportunity.
- University directory: 61 records, 204 links, 18 campus records; partial photo and field coverage.
- Local student toolkit: newcomer checklist, TRY budget, personal countdowns and article/university bookmarks.
- PDO catalog and publication-gated article API; Studio editor, review and import bundle (28 drafts, 112 language variants, not automatically published).
- Telegram menus and query-based deep links, secret-verified webhook, published guides. Test-only fact/notice scheduling and manual delivery implemented; scheduled live acceptance pending.
- Repository implementation does not establish production acceptance; source verification, live tests and publication remain separate.

## Next milestones
1. Finish test-only Telegram automation and reliable verified feed refresh.
2. Review and publish core content through a secure GitHub-first workflow; verify university and official date coverage.
3. Run consolidated release acceptance, pilot, then web/Telegram launch.

Dedicated Studio UI is not required; existing implementation remains optional until equivalent secure publication workflow is validated. See [Master plan 1.7](docs/master-plan.md) for the authoritative checklist.

See `docs/architecture.md` and `docs/backlog.md`. No brand/domain clearance has been performed.
