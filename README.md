# UniAtlas — Istanbul student guide

![UniAtlas brand mark](public/assets/uniatlas-brand-mark.svg)

UniAtlas is an independent, free-to-read information project for Turkish and international students in Istanbul, founded and developed by Yahya Elahi Miavagh with AI-assisted engineering, drafting and translation. It is not an official university, government agency or application service.

- [Visit UniAtlas](https://uniatlas.elahimiavagh.com/)
- [Project case study and development background](https://elahimiavagh.com/projects/uniatlas/)
- [Telegram bot](https://t.me/UniAtlasBot) · [Student community](https://t.me/IstanbulStudents)
- [About and source policy](https://uniatlas.elahimiavagh.com/seo.php?lang=en&page=about) (candidate route; available after deployment)

## What the repository contains

The release candidate is 0.6.0-alpha.73.13; the [version file](public/version.json) identifies the checked-out build. Repository functionality and CI checks do not establish current production availability, traffic, rankings or scalability.

| Area | Repository scope |
| --- | --- |
| Languages | Turkish, English, Persian, Arabic and Russian; RTL support |
| Guidance | 60 source-linked guides with review dates and publication windows |
| Universities | 61 directory records; explicitly partial, with source and access-status labels |
| Student tools | Final grade and GPA calculators, budget, newcomer checklist, personal countdowns, map and forms |
| Documents | 13 editable sample templates with Turkish output, plus official service links |
| Transport | 26 recorded lines; 24 eligible for dedicated five-language search pages, with station sequences and source references |
| Accounts | Optional account, academic profile and toolkit synchronization; public reading does not require login |
| Telegram | Bot, Mini App, source-linked guides, quizzes, polls and bounded scheduling |
| Search discovery | Server-rendered pages, canonical URLs, reciprocal hreflang, sitemap and image extension, source freshness gates, brand schema |

These are repository counts, not audience measurements. Forms are independent samples; calculations depend on user inputs. Transport is a dated directory, not live service status. AI-assisted translations are not independent professional review. Refer to the relevant official institution before acting.

## Local run

PHP 8.1+; curl for Telegram and IndexNow integration; PDO with MySQL/MariaDB for database-backed features. Use Node.js and Python 3 for additional acceptance checks.

```sh
php -S 127.0.0.1:8080 -t public
```

Open http://127.0.0.1:8080 . Public API example: `/api/v1/catalog.php?lang=tr&audience=all`. Run `php tests/smoke.php` for a basic smoke test. The [release checks workflow](.github/workflows/release-checks.yml) describes broader PHP, HTTP, Node and database fixtures. Tests are not a security certification.

## Deployment and data boundaries

Use HTTPS and serve only `public/`. Keep `data/`, `src/`, private storage and credentials outside the web root. Set Telegram credentials and the webhook secret via server-side configuration; never commit secrets. Use `MINI_APP_URL` for the deployed public home. Validate backups, database migrations, deployment manifests and live behavior before release. The owner controls production publishing, account enrollment and scheduled delivery. See the [master plan](docs/master-plan.md) and [architecture](docs/architecture.md) for detailed procedures.

## Editorial and search quality

- [Search and AI discovery policy](docs/search-ai-policy.md)
- [Source freshness, editorial scope and content gaps](docs/seo-gap-review.md)
- [Student tools](docs/seo-tools.md), [forms](docs/seo-forms.md) and [transport](docs/seo-transit.md)
- [Performance and IndexNow](docs/seo-performance-indexnow.md)
- [Entity identity](docs/seo-entity.md) and [image discovery](docs/seo-images.md)

The current priority is evergreen student guidance and practical tools. News expansion is deferred. No purchased backlinks, fabricated endorsements or claims of guaranteed indexing. New or modified guidance requires genuine source review; expiry is not extended automatically.

For corrections, include the relevant public page URL and supporting official source. Do not include personal documents, access tokens or passwords in public issues. Contact and data practices are described in the [privacy notice](https://uniatlas.elahimiavagh.com/privacy.html). Public repository visibility does not itself grant a license to redistribute third-party assets; check applicable rights and terms.

## Community and maintenance

- [Contributing](CONTRIBUTING.md): local checks, source-linked corrections and pull request review.
- [Security reporting](SECURITY.md): responsible disclosure and privacy boundaries.
- [Community standards](CODE_OF_CONDUCT.md): respectful collaboration.
- [Project scope and licensing status](docs/community-readiness.md): maintainer responsibilities, evidence and outstanding release gates.

UniAtlas welcomes issue reports and proposed corrections. Original UniAtlas software code for which the maintainer holds the necessary rights is available under [GNU AGPL v3 only](LICENSE). See [license scope and exclusions](LICENSE-SCOPE.md) for third-party materials, branding, data and media. Do not submit material you do not have permission to share.
