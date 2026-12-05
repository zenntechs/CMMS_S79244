# Phase 10A.2B.1 — Secure Recovery Preparation and File Permissions

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10A.2B.1 — secure recovery preparation and permission remediation
**Parent checkpoint:** `3a0fdd646d684877fb4c6f79e1a37e7df4b042ed`
**Status:** COMPLETE — pending review; no commit, push or credential rotation
**Date:** 5 December 2026

## 1. Verdict

**PASS.** Trusted dependency installation was reproduced from the approved lockfile,
both operational databases were backed up, checksummed and independently restored
into an isolated scratch PostgreSQL instance with matching fingerprints, and
confirmed sensitive files/directories were restricted without breaking either
application. No credential was rotated, no environment value changed, no database
role or grant changed, and no operational data moved.

## 2. Trusted dependency installation

- Trusted executable: Ubuntu package `composer` 2.9.5-1 from the signed
  `resolute/universe` archive, maintainer Ubuntu Developers, homepage
  `https://getcomposer.org/`. The previously downloaded temporary PHAR is gone and
  is not used or committed.
- `composer.json` was reviewed first. Scripts are Laravel-standard
  (`post-autoload-dump` runs `package:discover`); the only allow-listed plugins are
  `pestphp/pest-plugin` and `php-http/discovery`. No unexpected script or plugin was
  introduced by this task.
- `composer.lock` was not modified: checksum before and after
  `4b8ccee4b464da04941c7389880263ed04bb27efb9fa991d2221107b86edcaec`.
- The vendor volume contents were removed and reinstalled from the lockfile using
  the trusted Composer 2.9.5 inside the development container. The prior vendor
  directory was archived first as an **emergency rollback artifact only**; it is not
  a trusted clean dependency source. Normal recovery is to reinstall from the
  approved lockfile with trusted tooling.
- Installed Laravel: `v13.44.1` (matching `vendor/composer/installed.json`).
- `composer validate`: valid.
- `composer audit --locked`: no advisories.
- `composer check-platform-reqs --lock`: PHP 8.4.28 and all extensions pass.
- `composer install --dry-run`: nothing to install, update or remove.
- Full regression after the clean installation: **306 passed / 1425 assertions**.
- Development `/up`: HTTP 200 after installation.
- A clean reinstall reduces uncertainty about installed package contents; it does
  not prove that a previously executed program made no host-level changes. No
  suspicious process, untrusted tooling or host anomaly was found during this task.

## 3. Sensitized sensitive-file inventory

Paths, ownership and modes only; no contents were printed.

| Artifact | Owner/group | Mode before | Category |
|---|---|---|---|
| `dev/CMMS_S79244/.env` | zensworth:zensworth | 0644 | APP_KEY, DB and seed credentials |
| `dev-CMMS_S79244/.env` (Compose) | zensworth:zensworth | 0644 | same development secrets |
| `CMMS_S79244/.env` (deployment) | zensworth:zensworth | 0644 | deployment APP_KEY, DB and seed credentials |
| `recovery-snapshots/*` (60 files) | zensworth:zensworth | 0644 (except two 0600) | current/previous env secrets, dumps, worktree archives |
| `recovery-snapshots/*` (7 dirs) | zensworth:zensworth | 0755 | browsable private recovery data |
| `CMMS_S79244/backups/*.dump` | zensworth:zensworth | 0644 | operational data and password hashes |
| `phase9_3-pre-migration-*.dump`, `cmms-backup-pre-recovery.dump.gz` | zensworth:zensworth | 0600 | already restricted |
| `/tmp` credential artifacts | — | — | none remain |

Runtime compatibility: both application containers run Apache workers as
`www-data` (uid/gid 33) while master runs as root. Laravel reads `.env` in worker
processes, so plain `0600` would have broken runtime access. A narrowly scoped
group-read solution was used instead for the two live `.env` files.

## 4. Exact permission changes

**File-permission remediation: COMPLETE.** The deliberate exception is live
application `.env` files at `0640` with group `www-data` read, required by the
Apache worker processes; all other confirmed sensitive artifacts are owner-only.

| Path | Before | After | Reason |
|---|---|---|---|
| `dev/CMMS_S79244/.env` | 0644 zensworth:zensworth | **0640 zensworth:www-data** | minimum readable mode for `www-data` workers |
| `CMMS_S79244/.env` | 0644 zensworth:zensworth | **0640 zensworth:www-data** | same requirement in deployment |
| `dev-CMMS_S79244/.env` | 0644 | **0600 zensworth:zensworth** | consumed by Compose CLI only |
| `recovery-snapshots` and subdirectories | 0755 | **0700** | private recovery data |
| all recovery-snapshot files | 0644 (2 already 0600) | **0600** | secret-bearing/private |
| deployment `backups/*.dump` | 0644 | **0600** | operational data and hashes |

No recursive `chmod`/`chown` was applied to repositories, PostgreSQL data
directories, Docker-managed volumes or unrelated files. Deployment tracked source
is unchanged; its status hash and 10 entries were preserved.

## 5. Secure recovery directory

`/home/zensworth/laravel/recovery-snapshots/phase-10a-2b-20261205-143029/`

Created with umask `077`, directories `0700`, files `0600`, outside both
repositories and outside PostgreSQL data volumes. Historical artifacts were not
deleted or overwritten. Available disk space was verified before backup creation.

## 6. Backup inventory

All files `0600`, directories `0700`. Timestamp `20261205-143403`.

| Environment | File | Bytes | SHA-256 |
|---|---|---|---|
| dev | `dev/cmms-dev-20261205-143403.dump` | 70589 | `7506bdfa105a83974b5eb4dd8546c8d7c0b32eeb86cfdce2c729ba2ec9558f07` |
| deploy | `deploy/cmms-deploy-20261205-143403.dump` | 58586 | `60cf4c4dd8830f6fff46793caca3f657b2a7c91fdf7e4e90538352fd29bcdd1a` |
| dev | `dev/vendor-pre-10a2b1.tgz` (emergency rollback only) | 13532107 | `fa50952679735e22bcaa441874c4d0a935b55b37ae0ff0e1963b63045d56867e` |

Environment copies and PostgreSQL role files are also stored here at `0600`;
their checksums remain only in the restricted local manifest and are intentionally
not reproduced in tracked documentation.

Also captured: Compose files, table owner/ACL metadata (`acl-*`), a full checksum
manifest (`manifests/sha256sums-*.txt`) and a non-secret recovery manifest.
`pg_restore --list` succeeded for both dumps (146 and 137 entries); dump headers
confirm `dbname: cmms`, server/pg_dump 18.7. Role metadata is retained only in the
restricted directory and was never printed or committed.

## 7. Scratch restoration results

An isolated `postgres:18-alpine` container with `--network none`, no published
ports and no mounted volume was used. A temporary `cmms` login role was created and
two dedicated scratch databases were restored. No restore targeted development
`cmms`, deployment `cmms`, either `cmms_test` or any operational volume.

| Check | Development | Deployment |
|---|---|---|
| pg_restore errors | 0 | 0 |
| Restored fingerprint | `e75a5211…ae00bf` (exact match) | `0843aec3…b7821c` (exact match) |
| Public tables | 20 | 19 |
| Migrations | 17 | 16 |
| `stock_movement_requests` | 0 | Not present |
| Synthetic audit records | 1 | 0 |
| Audit record 6 | `test.variants|test` | n/a |
| Audit total | 6 | 6 |
| Users / work orders | 5 / 6 | 5 / 6 |
| Maintenance plans / meter readings | 8 / 16 | 8 / 16 |
| `SP-001` | 10.00 | 10.00 |
| Enabled non-internal triggers | 5 | 5 |
| Sequences | 5 | 5 |

Demonstration user records restored without displaying hashes. Constraints,
sequences, owners (via role) and append-only triggers were preserved. The scratch
container was removed explicitly; no prune or `down -v` was used. These restores
prove database-level recovery only; they do not certify cluster-level role
recovery, globals restore or full disaster recovery, which remain Phase 10B/10C.

## 8. Encryption status and limitations

The backups are **permission-restricted plaintext, not encrypted**. Encryption is
outstanding.

Available trusted tools: GnuPG 2.4.8 and OpenSSL 3.5.5. `age`, `pass`,
`keepassxc-cli` and `secret-tool` are absent. No secure local password manager was
detected, so an encryption passphrase cannot be generated and stored automatically.

- Recommended workflow: `gpg --symmetric --cipher-algo AES256` (or `age` after
  installation) with a strong user-supplied passphrase, key material stored offline
  or in an approved password manager, and a tested decrypt-and-restore drill.
- A user-controlled passphrase or key is required. It must be entered locally by
  the user, never pasted into this AI conversation.
- No plaintext backup was deleted. The only copies of the new backups remain
  restricted `0600` files inside a `0700` directory, pending an approved encryption
  workflow. Encryption must be verified by decryption and restoration before any
  plaintext copy is removed.

## 9. Recovery and rollback procedure

1. To restore an operational database, stop application writes, verify the target
   container/database explicitly, and use `pg_restore` from the matching 18.7
   tooling into a new database first; never restore over `cmms` without approval.
2. Verify the restore with the fingerprint query set and the counts in section 7.
3. To roll back the clean dependency installation, extract
   `dev/vendor-pre-10a2b1.tgz` into the development vendor volume, or reinstall from
   the unchanged lockfile and re-run the checks. The lockfile itself is unchanged.
4. To roll back permissions, restore the recorded prior modes; the `.env` runtime
   access relies on group `www-data` read, so do not set `0600` on the live files
   without an ownership change.
5. Do not use `docker compose down -v`, broad prune, or a restore into `cmms_test`.

## 10. Regression and security results

- Full regression (development `cmms_test` only): **306 passed / 1425 assertions**.
- `composer validate`: valid. `composer audit --locked`: clean.
  Platform requirements: pass. `npm audit --omit=dev`: 0 vulnerabilities.
- Pint and Vite build were not re-run because no PHP or frontend source changed;
  the accepted Phase 10A.2A evidence remains valid.
- Security headers/CSP unchanged in development.

## 11. Application health

- Development `/up`: HTTP 200; `/login`: HTTP 200.
- Deployment `/up`: HTTP 200; `/login`: HTTP 200.
- Live database connectivity confirmed from both app containers after the
  permission change.
- No unexpected permission errors were observed.

## 12. Complete database fingerprints

Verified before and after this phase; unchanged.

- Development: `e75a5211b6bbc0b85fcbde17b55f66f39880593c42666d08af58654e89ae00bf`
- Deployment: `0843aec3816e600173a93ab18db5d08bce98b0145f2dde847721f4db27b7821c`

Development migrations 17; `stock_movement_requests` 0; one synthetic audit
record; record 6 intact; audit total 6; `SP-001` 10.00. Deployment synthetic audit
records 0; `SP-001` 10.00. Append-only triggers active (`O`) in both.

## 13. Deployment preservation

- HEAD: `639af0647b3430c3c606f6941f37d3cbcba85600`
- Status hash: `7003c1dec26f058109330b327f0aa73b6889d2a9a98eac4a0a69c8811c7e98a3`
- All 10 working-tree entries preserved; tracked source and `composer.lock`
  (`ea519076…`) untouched. Only untracked backup dumps changed mode to `0600`.

## 14. Historical credential exposure findings

| Artifact | Classification |
|---|---|
| Current dev `.env` and dev Compose `.env` | Current, byte-identical |
| `recovery-snapshots/dev-.env`, Phase 5A `dev-compose-env-before`, `dev-source-env-before` | Current secrets (same APP_KEY/DB/seed); older `APP_URL` |
| `recovery-snapshots/deployment-.env`, `deployment-.env.before-production`, Phase 5A `deploy-source-env-before` | Current deployment secrets |
| Current and historical database dumps | Current or previous password hashes; validity uncertain for older dumps |
| `docs/phase-5a-environment-report.md` | Contains **literal historical seed passwords** and a literal placeholder DB password. The seed values do not match current `.env` values; classify as previous credentials of uncertain validity. |
| `docs/phase-9-2-*` and `docs/phase-9-3-*` reports | Discuss credentials and remediation but contain no literal assigned secret values; references only. |
| `.env.example` / implementation plan | Public placeholders such as `DB_PASSWORD=change-me`; not live secrets. |

All identified secret-bearing artifacts are now `0600`/`0700`. The tracked Phase 5A
report still contains historical literal seed values, so the earlier claim that no
historical document contained credentials is withdrawn. No artifact was deleted, no
Git history was rewritten and no tracked document was redacted; redaction and
retention remain for Phase 10A.2B.2.

## 15. Proposed credential-rotation procedure (Phase 10A.2B.2)

1. Reconfirm health, fingerprints and deployment status; keep these backups.
2. Generate independent development and deployment database passwords, matching
   PostgreSQL init passwords and seed passwords outside Git; store only in an
   approved local secret store.
3. Update development source `.env` and Compose `.env` together, and deployment
   `.env`; keep `0640`/group-`www-data` compatibility for live files.
4. Apply `ALTER ROLE cmms PASSWORD` in each live database; do not recreate volumes.
   This belongs with init/live reconciliation and least-privilege work only once
   separately approved; Compose init-mount drift stays in Phase 10A.2C.
5. Restart only the app containers; verify login, `/up`, DB connectivity and both
   operational fingerprints.
6. Rotate the five demonstration accounts through a one-time approved command;
   deliver each password to the user through a `0600` local file, never chat or Git.
7. As part of the same approved rotation, invalidate all database sessions and
   remember-me tokens (truncate `sessions`, clear `remember_token`), then verify each
   demonstration login. Distinct cookie names and final session configuration remain
   Phase 10A.2D.
8. Roll back by restoring the prior env copies and prior live role password;
   restore a dump only if data damage is proven.
9. Verify approved authentication changes separately from operational preservation:
   compare the fingerprint (`users.password`/`remember_token` excluded) and confirm
   each role logs in.

**APP_KEY assessment:** the exposed copies match the current development and
deployment APP_KEYs, so any local host user could previously read them and could
forge signed/encrypted session cookies. No encrypted database casts or encrypted
payload columns were identified, but this alone does not prove that all application
encryption usage is absent. Before rotation, Phase 10A.2B.2 must inspect `Crypt`
usage, encrypted configuration, signed URLs, queued/serialised payloads, cookies,
remember-me handling and relevant dependency encryption. Rotation would then
invalidate sessions, remember-me tokens and encrypted cookies; it is recommended
alongside the approved session invalidation, is not automatic, and does not require
a database restore.

## 16. Repository changed files

After documentation: **3 files**, all documentation.

- `docs/phase-10a-2b-1-completion-report.md` (added)
- `docs/phase-10-progress.md` (modified)
- `docs/decision-log.md` (modified)

No application source, `composer.json`, `composer.lock`, frontend asset,
environment value, permission-tracked file, migration, route, policy, middleware or
configuration change. Backup and recovery artifacts are outside the repositories.

## 17. Remaining security blockers

- Credential rotation and demonstration-account handling (10A.2B.2).
- Encryption of retained plaintext backups and historical snapshot redaction.
- PostgreSQL application superuser and ownership; init/live reconciliation and
  deployment Compose init-mount drift (10A.2C).
- Distinct session cookies and explicit session invalidation (10A.2D).
- Older deployment source and its six dependency advisories (release process).
- HTTPS, Secure cookies, HSTS, trusted proxies and final APP_URL (Phase 11).
- CSP nonce hardening and clean-install `public/build` ownership.
- Final backup/restore disaster-recovery and clean-install verification (10B/10C).

## 18. Phase 10A.2B.2 readiness

**Ready for approval only.** Recovery backups are verified and permissions are
restricted. Credential rotation, account rehashing, session invalidation, backup
encryption and historical redaction have not started. No commit or push has been
performed.
