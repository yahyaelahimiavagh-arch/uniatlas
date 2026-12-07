# Host-owned media storage

Git: code, tests, source metadata, schemas, migration/import tools, essential reproducible development assets. Host: persistent production media. Never put credentials, private data or backups in the public repo. Maintain independently recoverable media backup and verify restoration before deleting any staging copy. Existing covers/fonts/maps stay in place until individually migrated with regression tests. Keep old versioned asset paths for rollback; normal deployment must not purge unmanaged media. Confirm updater behavior before promotion.

## Initial logo import (28 files)

PR #83 is superseded; keep its temporary branch until host and backup validation. The approved catalog records exact source revision and SHA-256, dimensions, license and attribution. Use the PHP CLI script from this code-only PR, with the adjacent JSON catalog, on the host outside the web root. Use the actual document root of UniAtlas (not the main site's root). You may stage both small tools manually before activating the new renderer; the ordinary code deploy also installs them in tools/. Verify the installer layout first.

```sh
php /actual/private/tools/ua-import-university-logos.php --public-root=/actual/uniatlas/public-root --bootstrap
php /actual/private/tools/ua-import-university-logos.php --public-root=/actual/uniatlas/public-root --check
```

Alternatively download the temporary branch archive and upload its PNG directory to a private staging location, then use `--from-dir=/actual/staging/university-logos` in place of `--bootstrap`. Bootstrap only contacts the fixed, pinned public GitHub commit, verifies all PNG bytes/dimensions and writes immutable files under assets/university-logos. No arbitrary URLs, no credentials, no overwrite/delete, no web endpoint. A partial failure is retryable; check is read-only. Require 28 verified and 0 missing/failed before activation. If media has not yet been installed, UI shows monograms, never pulls remote logos. Verify same-origin HTTP 200 and image rendering in desktop/mobile five locales. Save a verified independent backup including the media catalog. Do not delete staging until backup/restore verified. Host root and SSH availability not yet known; no actual host write performed.

Future production media batches: independently stage approved source files, use short-lived artifacts only if needed, verify identity/rights, extend catalog/import tooling without binary commits. Do not deploy whole Git clone or purge media on a code update. Media ingestion for news/audio/PDF and migration of existing packs remain separate milestones.
