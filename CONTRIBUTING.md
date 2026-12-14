# Contributing to UniAtlas

UniAtlas is an independent student information project for Istanbul. The primary maintainer is [Yahya Elahi Miavagh](https://github.com/yahyaelahimiavagh-arch). Contributions can include bug reports, accessibility improvements, translation corrections and source-linked guidance updates.

## Before opening an issue

- Search existing issues and pull requests. For bugs, include the affected version, environment, reproduction steps, expected behavior and sanitized actual behavior.
- For factual corrections, identify the affected page, language, official source URL, applicable date and scope. Distinguish official rules from practical suggestions.
- Do not attach passports, residence permits, student records, credentials, private logs or identifiable screenshots. Follow [SECURITY.md](SECURITY.md) for vulnerabilities.
- For substantial changes, discuss scope before implementing them. Do not modify production configuration or publish student content without maintainer review.

## Local development

Use PHP 8.1 or newer with the required extensions, and a disposable local database for database-backed tests. See [README.md](README.md) and [architecture](docs/architecture.md).

```sh
php -S 127.0.0.1:8080 -t public
php tests/smoke.php
```

The development server and smoke test may be run in separate terminals. See the existing [release checks](.github/workflows/release-checks.yml) for additional acceptance checks. Never reuse production secrets or personal data in local fixtures.

For Flutter changes, use the app's existing SDK constraints and documented checks; preserve web/app behavior parity and report the checks actually run.

## Pull requests

1. Keep changes focused; explain why they are needed and link related issues.
2. Preserve source provenance, language parity, RTL support and accessibility where relevant.
3. Add or update tests and documentation where behavior changes. Record passing, failing and unrun checks accurately.
4. Do not merge unfinished work, deploy to production, or bypass existing CI or maintainer review.
5. Identify third-party code or assets and their licenses. Only propose material you are authorized to share.

## Licensing status

The public repository is not currently distributed under a general open-source license. A licensing review is pending; public visibility alone does not grant redistribution rights. Before submitting code, ensure you understand the current rights and agree with the maintainer on contribution terms. Do not assume a license or submit confidential or third-party material without permission.

See [community standards](CODE_OF_CONDUCT.md).
