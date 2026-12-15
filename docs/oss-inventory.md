# Preliminary open-source readiness inventory

Reviewed 2026-12-15 against main commit [f1bc5a49](https://github.com/yahyaelahimiavagh-arch/uniatlas/tree/f1bc5a49a7841b146288916488945b3577bee75d). This is a path inventory and selected-document review, not legal clearance, a vulnerability audit or a full Git-history secret scan.

## Licensing and assets

| Scope | Evidence | Required follow-up |
| --- | --- | --- |
| PHP, JS, CSS, tests and tooling | No general repository license identified | Confirm rights including third-party and AI-assisted code before granting a license |
| Vazirmatn font | [SIL OFL 1.1 notice](../public/assets/vazirmatn-license.txt) | Preserve upstream terms and notices |
| Brand artwork | [Branding README](../branding/README.md) identifies user-provided artwork | Confirm ownership and separate artwork/trademark terms |
| AI service icons | public/assets/ai-icons/ | Confirm sources and brand/use conditions |
| Cover images and videos | public/assets/covers/, cover-packs/, Bosphorus hero media | Inventory provenance and redistribution rights |
| University logos | [Host media policy](host-media-storage.md), [bootstrap catalog](../tools/university-logo-bootstrap.json), [source review](../tools/university-logo-source-review.json) | Bootstrap catalog contains 28 license entries; official logo review still needs individual rights confirmation; host media not audited |
| Maps and external guidance/data | [Map endpoint](../public/map-reference.php), source-linked datasets | Confirm use and redistribution rights; attribution alone does not grant copyright permission |

The pinned tree is not truncated and contains 1,157 tracked files, including 881 files matching inspected image, video, font and PDF extensions. These are inventory counts, not individual rights clearance.

Do not blanket-license third-party assets. An eventual code license must clearly define scope, preserve notices and exclude assets without permission. Do not publish private media or data to satisfy an application.

## Preliminary security review

- Tracked filename screening for common environment, key, database, archive and credential-related indicators returned .env.example and migrations/001-foundation.sql. Filenames alone do not establish sensitive data presence.
- The example environment file did not match a limited set of common private-key, GitHub-token, API-key and Telegram-token patterns. This is not a comprehensive secrets test.
- Existing .gitignore excludes .env variants except the example, logs and some local/build artifacts.
- Full content-level secret scanning, reachable Git-history review, vulnerability assessment and production configuration review remain outstanding. Handle findings privately and rotate exposed credentials before publishing fixes.

## Maintenance and release evidence

- [Version metadata](../public/version.json) identifies web candidate 0.6.0-alpha.73.12. No formal GitHub Releases were returned at audit time. Do not equate a candidate with a deployed release.
- Native Flutter work remains in [PR #169](https://github.com/yahyaelahimiavagh-arch/uniatlas/pull/169); the main Flutter README still describes a planned client.
- Initial community documentation commit passed [Release checks](https://github.com/yahyaelahimiavagh-arch/uniatlas/actions/runs/49410040661). This does not establish later CI outcomes or security certification.
- Public GitHub metadata previously returned zero stars and zero forks; independent usage/download counts are unverified. Do not claim broad adoption.

## Proposed licensing approach (not a grant)

Compare MIT, Apache-2.0 and AGPL-3.0 for original code. For network-served software AGPL-3.0 has network-source obligations for modified versions; permissive licenses impose fewer downstream restrictions. The owner must knowingly select the license, confirm authority, and approve scope and third-party exclusions before publishing. Public source visibility is not a general open-source license.
