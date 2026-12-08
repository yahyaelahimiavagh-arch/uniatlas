# UniAtlas Alpha.71.15 — restricted account release runbook

## Release boundary

One consolidated development PR (#124). Merge only after both required jobs pass on the final head. Deploy to the existing restricted pilot through the established main-to-deploy PR. No automatic schema migration, public registration, expanded allowlist, billing change, or destructive production test. The existing Alpha.71.14 live release remains available until deployment.

The previous code head ed1597f12e1fe334c7e14abdf2ece9774b6ab369 passed both validate and student-session-mysql in run 48064587028. The subsequent overlapping PHP request fixture requires fresh CI. It exercises actual independent PHP processes and shared files-session state, not the real Google provider or concurrent production database writes.

## Before deployment

- Record the currently deployed version and known-good deployment commit.
- Independently export the UniAtlas database in the hosting control panel or an authorized private backup workflow. Keep the backup outside the public web root and repository, with restricted access. Verify the export is readable and includes the foundation, student account, identity, session and academic-profile tables. Verify restoration using an isolated database, never by overwriting production.
- Retain existing private settings, allowlist, provider budget and authentication keys. Never print or copy secrets into GitHub or chat.
- Do not create the deletion settings file as part of deployment. If present from an earlier trial, review it privately and disable it unless a disposable-account test is explicitly approved.

## Restricted deployment and optional schema

After the reviewed deployment, verify the public version endpoint reports 0.6.0-alpha.71.15. First verify ordinary account login, profile and session management without new schema changes. The new extras features stay unavailable until schema checks pass.

On the hosting shell, use the existing private directory:

```sh
cd "$HOME/domains/elahimiavagh.com/uniatlas_private"
php tools/ua-student-academic-schema.php --toolkit-check
```

Expected state: missing for a fresh installation, present if already correctly installed. Stop on mismatch or a failed check. Only after independent verified backup, when missing:

```sh
php tools/ua-student-academic-schema.php --toolkit-apply --backup-confirmed
php tools/ua-student-academic-schema.php --toolkit-check
```

Require present. This creates the optional ua_student_account_extras table; the command must not repair or drop an unexpected schema. The flag records the operator's confirmation, not automatic backup verification. No SQL commands are necessary for ordinary installation. Never rerun a failed migration blindly.

## Acceptance matrix

Use a disposable pilot identity and non-sensitive fixture data where practical. Do not use the owner's real profile to test account deletion.

| Area | Expected result |
|---|---|
| Guest and account login | No new third-party image request without avatar opt-in; existing Google login and risk step-up retain their policy and cap. |
| Existing profile | University, program, degree, language and display name survive deployment and schema installation. |
| Manual transfer | Check cloud revision, upload a test checklist/budget/bookmark/date snapshot, restore on a second browser, verify exact contents. |
| Revision conflict | Two browsers start at same revision; first saves; second stale save is rejected without replacing its local copy. |
| Automatic transfer | Explicitly opt in with matching copies, keep account tab open and edit in another tab. Verify local-only upload and remote-only restore, divergent changes stop without overwriting local data, stopping ends future polling. |
| Avatar | Opt in, select same Google identity, verify image or fallback; remove and reload. Wrong identity does not change the photo. |
| Sessions | List current and other sessions, revoke a second session, verify current remains. Verify all-session revocation using disposable identity. |
| Overlapping requests | CI fixture verifies cancellation and supersession with actual independent PHP processes. Real browser/provider latency and concurrent DB operations still need controlled acceptance. |
| Responsive/locale | Check desktop and mobile, TR/EN/FA/AR/RU, RTL, empty states, error states, and controls. |

A synced toolkit snapshot is not a backup of the entire account. Local tools remain in the browser after sign-out. Automatic sync is disabled by default, tab-bound, limited to 15 minutes, checks every two minutes, and stops on conflict or cloud deletion; it is not a background or atomic cross-tab synchronization service.

## Destructive deletion: separately controlled trial only

After all non-destructive acceptance checks pass, an operator may separately authorize one disposable identity that already belongs to the restricted pilot. The private file student-delete-settings.json must have mode 0600 and exactly the object keys enabled (true) and test_email (canonical email of the disposable identity). Never put a real address or the file into the repository. A global enabled-only gate is invalid.

Verify wrong identity/expired/replayed challenge fails; confirm deletion only for the disposable account; verify the account, linked identity, academic data, extras and sessions are removed from the active database. Test identity may create a new account on a later sign-in. Remove/disable the private gate after the trial. Backups, browser storage, Google/Telegram records and infrastructure logs are not erased by this function.

A fresh signed Google credential bound to a one-time nonce verifies the linked identity again; it is not a guarantee of password or MFA re-entry.

## Stop and recovery criteria

Stop deployment on failing checks, missing backup, schema mismatch, failed sign-in, cross-account exposure, unintended data replacement or deletion. Disable the new destructive gate. For application rollback, use the established deployment workflow to restore the known-good code and verify the version; keep the additive extras table and backups intact. Do not drop tables or restore over live data merely to roll back code. Investigate any schema/DB recovery with an authorized operator and an isolated restore.

## Public release gate (not part of pilot activation)

Keep the private allowlist. The local 100/month provider-assessment cap is a local guard, not a Google pricing claim; additional verification/retries consume capacity. Public registration is not approved or enabled. Before wider release, verify actual provider quota and cost, trusted peer/rate-limiting behavior, concurrency and load, account enumeration/abuse protections, recovery/deletion, retention/consent and backup restore. Obtain operator approval for any policy or budget change. No new paid service is required for this restricted release.
