# AGPL-3.0 release scope — pending clearance

The primary maintainer approved AGPL-3.0 for UniAtlas-owned code on 2026-12-15, subject to rights and security review. Proposed SPDX identifier: AGPL-3.0-only (version 3, not a later-version election). This document records intent; it is not a license grant.

## Candidate scope

Original and rights-cleared PHP, JavaScript, CSS, database schemas, tests, build scripts and deployment tooling. Review embedded snippets, generated material and third-party dependencies before including individual files. The Flutter development branch requires its own review before release.

## Separate rights

Do not grant rights over third-party material, student records, private operational data, branding/trademarks, official maps, fonts, photos, logos, video, editorial content or externally sourced data merely because they are in this repository. Preserve the Vazirmatn OFL notice and other applicable notices. An exclusion cannot override AGPL obligations for material that forms part of the covered work; review compatibility and separate or replace incompatible materials.

## Publication gate

1. Verify authorship/contribution rights and asset provenance; maintain a precise file-level scope and existing third-party notices.
2. Review current source, reachable history, and vulnerabilities; resolve confirmed credential exposures privately. No complete security clearance is claimed.
3. Include the unmodified AGPL v3 license text from https://www.gnu.org/licenses/agpl-3.0.html and an explicit copyright and scope notice in the approved release. Add SPDX notices where appropriate.
4. Provide a prominent source link and the corresponding source for the covered deployed version, including required build/install scripts; review section 13 obligations. Do not expose secrets or private user data.
5. Review and approve the exact release commit, then merge. Do not advertise the project as generally AGPL-licensed before the grant is actually made.

Reference: https://spdx.org/licenses/AGPL-3.0-only.html

The license choice does not create evidence of adoption or guarantee acceptance into a third-party program.

## Readiness update

The candidate triage and narrowed rule-specific exclusions were followed by passing [secret preflight](https://github.com/yahyaelahimiavagh-arch/uniatlas/actions/runs/49415645289) and [release checks](https://github.com/yahyaelahimiavagh-arch/uniatlas/actions/runs/49415658682) at commit cabe0f4f1dd33f5b3258a80d260aeb5d0c0333cb. The secret scan gate is satisfied for that revision and fetched refs only. This is not a vulnerability assessment or proof of third-party rights.

A copy of the standard license text is retained in [license-drafts/AGPL-3.0-only.txt](license-drafts/AGPL-3.0-only.txt) for review, sourced from SPDX's published license-list-data. Its presence under docs/license-drafts is explicitly not a license grant for UniAtlas. Do not move it to the root or advertise AGPL coverage until the rights scope, corresponding source availability and remaining security review are confirmed. For any unresolved asset or combined-work dependency, establish compatible terms or separate/replace it before the covered release.
