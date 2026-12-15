# OSS security preflight — 2026-12-15

Pinned main commit: f1bc5a49a7841b146288916488945b3577bee75d.

A connector-based content screening of the following 20 paths returned no matches for the seven inspected patterns: PEM private-key markers, GitHub tokens, OpenAI-style keys, Telegram bot tokens, Google API keys, AWS access-key identifiers, and URLs with embedded credentials. The connector returned text for all 20 paths; completeness of long responses was not independently established.

- .env.example
- .gitignore
- public/admin.php
- public/webhook.php
- public/api/v1/student-auth.php
- src/student-accounts.php
- src/student-auth-guard.php
- src/student-auth-pilot.php
- src/student-google.php
- src/student-google-identity.php
- src/student-sessions.php
- src/student-account-export.php
- src/student-academic-profile.php
- src/feedback.php
- src/feedback-plus.php
- src/studio-content-import.php
- src/production-routing.php
- tools/ua-telegram-setup.php
- migrations/001-foundation.sql
- .github/workflows/release-checks.yml

This is a limited pattern screen, not a vulnerability audit. No historical commits, production data, live credentials, or private host configuration were scanned. The local execution environment could not resolve github.com, so a full local clone was not possible.

An isolated, read-only Gitleaks workflow is proposed on the readiness branch. It checks the checkout and fetched reachable Git refs; it publishes only pass/fail, suppresses scanner output, uploads no artifacts, and does not use production credentials. Deleted or unfetched refs and external stores are outside scope. If the check fails, reproduce privately with a trusted Gitleaks installation and redact results; never publish secret values. Rotate confirmed exposures. A green result still does not establish legal rights or application security.

The previous documentation commit 7afffaf557bc69776c60b4c352403409abbee9d2 passed [Release checks](https://github.com/yahyaelahimiavagh-arch/uniatlas/actions/runs/49410600203).

## Historical candidate triage (2026-12-15)

The maintainer ran Gitleaks locally on a mirror clone and reported 1,524 scanned commits and 75 generic-api-key candidates. The GitHub workflow independently reported 75 history and five current-file candidates, all from the same generic rule.

Reviewed all 75 reported historical commit/file/line tuples against their respective GitHub file revisions:
- 71 occurrences across 34 historical versions of deploy/manifest.json: the reported lines are 64-character hexadecimal values in the parsed file-integrity map for six identified file paths.
- Four occurrences in Flutter: exact static storage labels used for selected university, effects preference, guest recent history and transit favorites, respectively. Read/write usage confirms these are local storage identifiers, not authentication material.

This establishes the structure and purpose of the reported values; individual historical SHA-256 values were not independently recomputed against target file bytes. The rule-specific configuration (.gitleaks.toml) requires both the exact source path and a narrowly specified full-line pattern. It retains default rules, does not ignore commits or entire files, and does not exempt arbitrary generic API keys. The scanner is still fail-closed. No credential values were published, no history was rewritten, and no runtime code was changed.

The rerun with this configuration must be verified. A passing result is not a full application vulnerability assessment or proof of rights to redistribute assets.
