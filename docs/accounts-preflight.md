# UniAtlas Accounts — private readiness phase

No public authentication, credential collection or database migration is enabled in Alpha.71.1. Dashboard account options explain availability honestly. Existing local tools remain usable. On Hostinger run:

```sh
php "$HOME/domains/elahimiavagh.com/uniatlas_private/tools/ua-account-preflight.php"
```

The CLI reports only PHP version, boolean capabilities and a read-only SELECT 1 against existing private DB settings if available. It does not expose connection strings, send email, create accounts/tables, modify configuration or contact Google. A mail function is not proof of SMTP deliverability. Do not send config contents or secrets. Next: isolated student-account schema/migration and server-side session/security tests; verified Google OAuth and CAPTCHA configuration, actual SMTP test, email verification/reset, account lifecycle and opt-in sync in separate reviewed slices. See Master Plan 2.4 for acceptance gates. Do not enable billing or publish login fields before backend checks. Existing admin auth remains untouched.
