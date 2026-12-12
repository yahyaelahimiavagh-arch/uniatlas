# F0.2 — deployment baseline and public API compatibility
Inspected 2026-12-11. Complete recursive Git trees (not live server files):
main 23e63b4d50a4f967dc0d5e5c9fea56f8aff58785 (1157 entries);
deploy dace7dc89021d46ef7b8453d5a971221c6f31550 (1155);
PR planning checkpoint 0841c587e3e6ba4d11edc77e6e0ee218110deb04 (1319).
Short values below are Git blob IDs, not SHA-256 file digests.

| File | main | deploy | PR |
|---|---|---|---|
| public/version.json | 9bdc4e46a | same | same |
| public/assets/app.js | c8aca111b | same | same |
| public/assets/student-auth.js | 6f568e8fa | same | same |
| src/student-public-readiness.php | 796610f93 | same | same |
| public/api/v1/catalog.php | bf7ef406f | same | 70f48125d |
| public/api/v1/articles.php | c06992293 | same | 17499e416 |
| public/api/v1/discovery.php | 414c858fc | absent | 414c858fc |
| public/assets/native-home.json | absent | absent | e00a412b2 |
| public/api/v1/student-native.php | absent | absent | c3c1bd403 |
| public/map-reference.php | e4afe7579 | same | same |
| deploy/manifest.json | 7a11dc035 | ecc9678e3 | 19411a5bb |

The candidate deployment manifest includes catalog/articles/discovery/native-home
and map-reference but intentionally excludes student-native.php and native auth
helpers. Legacy catalog/articles can work online; offline_copy and exact audience
echo are required for authorized native cache. Missing native-home uses compiled
safe fallback. Discovery main is newer than deploy; ensure the installed public
endpoint is not rolled back during eventual reviewed deployment.
Do not publish native account API as a side effect of public asset reconciliation.

## Live evidence
Direct public retrieval of version.json and discovery facts failed in the web
tool (inaccessible URLs); no origin HTTP status was established. Actual deployed
version, data counts, native-home, API cache permission and private web enrollment
settings remain unverified in this session. Owner confirmed public Google access.

## Read-only smoke
From a checkout of this exact branch or a trusted copy of the script:
`python3 tools/ua-native-public-smoke.py`
Optionally add `--map` for one pinned image download. Uses only fixed-origin
public GETs, no cookies, redirects, login attempts, secrets, database changes,
or file writes. Outputs HTTP status, contract state, count and version only.
17 sample requests across five languages and three scopes; one optional map.
Legacy online-only is not a full compatibility pass. Empty dated feed is not
by itself a failure. No exhaustive content validation, actual image dimensions
or private policy verification; no claim that every user-facing action works.
Run fixture tests offline: `python3 -m unittest discover -s tests -p 'test_native_public_smoke.py'`.
CI executes fixtures only, not live probes.

## 2026-12-12 — live public contract evidence and targeted reconciliation
Owner ran the pinned 8a9c598 public smoke checker over SSH on Hostinger. Live web version 0.6.0-alpha.73.12: initially 6/17 compatible, native-home 404, catalog/articles legacy online-only in five languages. Discovery endpoints all compatible. Owner checked installed catalog and guide-feed dependency hashes against the manifest, downloaded pinned catalog.php, articles.php and native-home.json, verified all three SHA-256 hashes and PHP/JSON syntax, backed up originals outside public root, installed only these three public files and reran the checker. Reported result: all 17 HTTP 200, all_compatible=true, UPDATE SUCCESS. Counts unchanged: catalogs TR/EN/FA/AR/RU 13/12/13/13/13, articles 50/46/50/50/50, facts 90, notices 8, opportunities 60, calendar 2, universities 61. Existing version unchanged. Discovery left untouched. Rollback backup retained on host outside public root; no credentials/database/private auth configuration or native login activation. This is owner-reported terminal evidence, not independent direct server access. Covers the sampled public envelopes only; broader app/device/account behavior and complete deploy reconciliation remain separate acceptance work. Do not overwrite the three public files with legacy versions in a future deployment.
