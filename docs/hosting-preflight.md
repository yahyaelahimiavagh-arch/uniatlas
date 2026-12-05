# M01 — Hostinger deployment readiness
Status: NOT VERIFIED LIVE (2026-12-06). No production changes authorized or performed.
Historically confirmed: Premium Web Hosting; existing elahimiavagh.com; prior SFTP/FTPS publication. Actual plan version, free resources, slot/subdomain quota and DB credentials remain to be verified. Current advertised plan limits must not be assumed for an older contract.

## Read-only inspection in hPanel
- [ ] Websites -> manage existing domain -> Plan Details / Details: plan version and website slots, storage, inode, DB quota, PHP worker count, CPU/RAM/I/O.
- [ ] Resource Usage: check current usage and previous peaks; leave headroom for other projects.
- [ ] PHP Configuration: supported PHP 8.3+ runtime; curl, PDO, pdo_mysql, mbstring, openssl, json, session, intl desirable; verify availability in chosen staging folder.
- [ ] Databases: free DB slot, database size, least-privilege credentials (no credentials in GitHub/chat).
- [ ] SSL and subdomains: availability; decide staging URL before changing DNS.
- [ ] Cron Jobs: scheduling available; check minimum interval and UTC schedule. Use bounded jobs and non-overlap.
- [ ] SSH/SFTP/Git: verify method available and scope of existing credentials; don't reuse or expose secrets unnecessarily.
 
## Controlled staging verification after approval
- [ ] Backup existing files/database if any shared path affected; prefer fully isolated staging.
- [ ] Public web root contains ONLY public client assets/entrypoints. Keep app source, data, secrets, .git, logs, SQL backups outside web root. If using subdomain with non-custom root, deploy public files there and private files outside it; configure paths. Verify access denied/404 for all private paths. Never clone entire repo directly into public_html. Git integration may be used only with verified safe layout; otherwise build/package in CI and deploy by SFTP.
- [ ] Configure environment via server-side mechanism or private config file outside web root; test runtime access. Do not assume .env auto-loads or SSH variables propagate to PHP web process.
- [ ] Run PHP lint and smoke tests on exact committed revision. Confirm staging HTTPS and valid certificate; GET catalog in all four languages, filter, search, 405 for unsupported method.
- [ ] Test MySQL connection using private credentials, utf8mb4 round-trip for four languages, safe migrations/rollback when DB module is ready.
- [ ] Check outgoing HTTPS to api.telegram.org with no token first; later use dedicated test bot, getMe, secret header verification, valid and invalid webhook, getWebhookInfo; never print token. Check WAF behavior.
- [ ] Confirm cron job runs once and writes only a non-sensitive private log; use lock to prevent overlap; remove test job.
- [ ] Validate PHP errors are not publicly exposed, admin remains inaccessible until built, no unnecessary CORS wildcard for authenticated APIs.
- [ ] Measure normal staging response latency and plan resource impact; verify existing sites still healthy. Restore previous staging release if failure.
- [ ] Record date, commit, observed limits, pass/fail, and remaining blockers. Production cutover requires explicit separate approval.

## Cost and alternatives
Reuse current plan first (incremental hosting cost target zero). Static-only GitHub Pages cannot execute PHP or webhooks; useful only for static preview. External free-tier/serverless services introduce separate runtime/database and migration complexity; not needed unless host tests fail. VPS is overkill before measured constraints or persistent workers become necessary. Existing Hostinger renewal is independent of this project; no purchase proposed.

## Technical references
https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger/
https://www.hostinger.com/support/2436138-how-to-check-resource-usage-in-hostinger/
https://www.hostinger.com/support/4667515-how-to-manage-php-extensions-and-options-in-hostinger/
https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/
https://www.hostinger.com/support/which-web-standards-and-connectivity-features-are-supported-at-hostinger/
https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/
