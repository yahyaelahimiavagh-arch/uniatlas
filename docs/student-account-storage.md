# Student account storage (private, not enabled)

Owner preflight screenshot: PHP 8.4.28, PDO MySQL connection successful (SELECT 1), random_bytes, Argon2id, bcrypt, mail function available; OpenSSL/session visible in previous screenshot. Mail delivery, database DDL rights and web SAPI remain untested. No new service purchase. Public login remains disabled.

Four isolated InnoDB tables reserve student accounts, external identities keyed by provider/subject, hashed sessions and expiring hashed email actions. No Studio/admin session or role reuse; no data migrations from existing tables. Password primitives use Argon2id at 19 MiB, 2 iterations, 1 thread; benchmark on host before enabling login. No silent truncation. No passwords, raw session secrets or real user data are written by this release. These helpers are not a complete authentication system.

After release, run this **read-only** command:

```sh
php "$HOME/domains/elahimiavagh.com/uniatlas_private/tools/ua-student-schema.php" --check
```

Expected on a new database: four missing tables and Public authentication: disabled; exit code 2 is expected. Only after owner confirms an independent database backup, review and explicit approval, use --apply --backup-confirmed. DDL is additive and can auto-commit; failure may leave partial new tables, so inspect before retry, never drop existing tables. No migration runs automatically during deployment. Schema check covers column names/engine only, not proof of all constraints. Real MySQL integration tests for unique constraints, foreign keys, expiry, account isolation and rollback/recovery required before public activation. Google OAuth, CAPTCHA, email verification/reset, CSRF/session handling, rate limits, account deletion/export and opt-in sync are still separate work. No external requests or new settings by this CLI.
