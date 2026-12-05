# UniAtlas — Istanbul student guide

Working name, v0.1.0 development prototype. Free public information for Turkish and international students. Telegram chat, Telegram Mini App and future Flutter clients share a platform-neutral JSON API. No login required for reading; no paid dependencies.

## Local run
Requires PHP 8.1+ with curl for Telegram integration.

```sh
php -S 127.0.0.1:8080 -t public
```

Open http://127.0.0.1:8080 . API: `/api/v1/catalog.php?lang=tr&audience=all`. Run `php tests/smoke.php`.

## Deploy
Use HTTPS, PHP 8.1+, and set the web document root to `public/`. Do not expose `data/`, `src/`, or secrets. On shared hosting, place those folders outside the document root and retain relative paths (or adjust paths deliberately). Set `TELEGRAM_BOT_TOKEN`, `TELEGRAM_WEBHOOK_SECRET` (random 32+ safe characters), and `MINI_APP_URL` (HTTPS URL of public home) in server-side environment. Do not commit credentials. Set the bot webhook to `https://YOUR_HOST/webhook.php` with the same `secret_token` using Telegram Bot API; configure Mini App/menu button via BotFather if desired. `/start` opens the text navigation and offers the graphical app in private chat. Group messages are not archived. No user accounts or database yet.

## What is implemented
- Turkish, English, Persian, Arabic interface and seed directory; RTL support.
- Topic search, student audience filter, source links, responsive Mini App/web view.
- Versioned read-only JSON endpoint; Telegram text navigation and webhook verification.
- Initial content directory: source links are starting points, not verified current guidance. Do not publish legal rules, prices, eligibility or deadlines until reviewed.

## Next milestones
1. MySQL migrations and editorial admin with version history, translation review and source verification.
2. Scheduled daily Telegram tips and opportunities; approval before publishing; expiry and duplicate prevention.
3. Istanbul university directory, transport fares and maps, events, official guides and document templates.
4. Moderated anonymous price/experience reports; privacy and consent; optional personal reminders.
5. Flutter application against the same API, offline caching, locale switching and notifications.

See `docs/architecture.md` and `docs/backlog.md`. No brand/domain clearance has been performed.
