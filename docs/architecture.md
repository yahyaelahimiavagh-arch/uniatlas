# Architecture

Clients: standard Telegram bot, responsive web/Mini App, future Flutter. One read API and shared content service; no Telegram IDs in catalog data. PHP modular monolith, JSON seed store initially, MySQL planned. Flutter consumes HTTPS JSON, not direct DB access. API v1 remains stable; additive changes only.

Locale codes: tr/en/fa/ar initially; extensible az/ru/fr/ur/tk. UI strings and content translations separate from factual structured fields. RTL fa/ar. Audience is a preference, not a verified citizenship classification. Do not hide information from users permanently; default all.

Editorial model: content ID, category, location/city, audience eligibility, source URL(s), language, review state, last verified timestamp, expires_at, effective dates, revision history. Translation review independent of source review. Stale or expired time-sensitive content is withheld from automated posts. Community reports separate from official claims; moderation, sample counts, dates, and no public identity by default.

Future database: cities, districts, universities, categories, content, translations, sources, content_revisions, opportunities, events, price_reports, users, user_identities, bookmarks, reminders, scheduled_posts, moderation_queue. Use least privilege, parameterized SQL, CSRF for admin, authentication, and secure session cookies. Verify Telegram initData server-side before any authenticated Mini App operation. Current read-only client does not need Telegram identity.
