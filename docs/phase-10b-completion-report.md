# Phase 10B — Backup and Recovery Completion Report

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10B.3 — Encrypted backup restoration and verification
**Date:** 7 December 2026

**Verdict:** **PASS** — the encrypted recovery archive decrypted, the extracted
package verified, all four included databases restored into isolated disposable
PostgreSQL 18.7 resources, and the restored operational databases matched the
accepted fingerprints and recovery metadata. No operational database, container,
volume, tracked deployment file, credential or APP_KEY was modified. No commit or
push was performed.

## 1. Encrypted archive verification

- Archive:
  `/home/zensworth/laravel/recovery-snapshots-encrypted/final-phase-10b-1-20261207-221759.tar.gz.gpg`
- Size: 76,747 bytes; mode `0600`; owner `1000:1000`.
- Checksum file: same name plus `.sha256`; mode `0600`.
- `sha256sum -c`: **OK**.
- The archive and checksum file were not modified or overwritten.

## 2. Protected extraction and internal verification

The user decrypted privately with `gpg-agent` restarted, `--no-symkey-cache`,
interactive pinentry, `--output`/pipe failure detection and `umask 077`. The
passphrase was never requested, captured or stored.

- Reported GPG output: `AES256.CFB encrypted data`, `encrypted with 1 passphrase`.
- Extraction directory: `0700`, outside Git.
- Extracted package: `phase-10b-1-20261207-221759`.
- Internal `SHA256SUMS`: **OK** (71 files: 68 at `0600`, 3 scripts at `0700`).
- `diff -qr` against the original recovery package: identical.
- Required recovery configuration files, manifest, checksums, Git checkpoints,
  deployment diff/archive, roles/ACLs, Compose files and provisioning scripts were
  present.

**The extracted package was the actual restoration source.** The original
plaintext package was used only for the completeness comparison, not for restore.

## 3. Isolated restoration environment

- Image: `postgres:18-alpine` (PostgreSQL 18.7, matching both environments).
- Two disposable containers, one per environment:
  `cmms10b3dev-db` and `cmms10b3dep-db`.
- Independent temporary volumes: `cmms10b3dev_pgdata`,
  `cmms10b3dep_pgdata`.
- `--network none`; no host ports; no operational volume mounts; no connection to
  operational application containers.
- No operational database was used as a restore target.

## 4. Restoration procedure and results

Restored databases:

| Environment | Database | Owner | Result |
|---|---|---|---|
| Development | `cmms` | `cmms_owner` | restored |
| Development | `cmms_test` | `cmms_test_owner` | restored |
| Deployment | `cmms` | `cmms_owner` | restored |
| Deployment | `cmms_test` | `cmms` | restored |

Procedure:

1. Restored roles from the extracted `roles.sql`.
2. Recreated databases with the captured owners.
3. Restored each custom dump with
   `pg_restore --no-owner --role=<owner> --exit-on-error`.
4. Applied captured `pg_hba.conf`/`pg_ident.conf` and reloaded PostgreSQL.
5. Applied explicit schema ownership and database ACLs, because `--no-owner`
   left the `public` schema owned by the default role and database ACLs at their
   defaults. This is recorded as a recovery-procedure finding, not a backup
   defect.

Role-grantor compatibility: `roles.sql` contains membership grants `GRANTED BY
cmms`. When replayed as the scratch `postgres` superuser, PostgreSQL correctly
rejected the grantor check. The memberships were re-applied as `SET ROLE cmms`
inside the disposable container only; the extracted files were not edited. This
is a scratch-environment compatibility step.

All `pg_restore` runs and role restores completed with no restore errors. The
only initial role-script error was the expected scratch grantor check, resolved
as above.

## 5. Restored operational fingerprints

| Environment | Complete | Authentication-excluded | Match |
|---|---|---|---|
| Development | `6cec5f8dcd6e32c78ce73affb4651d3bbacdfa46fd85b5406c7b530f35d33e5c` | `a3f0ca8e59c5e988822dfbdf4c4c5a61f7938b1b8a4be81ccc15041a78e3c453` | exact |
| Deployment | `4256a40dc27d1f5683e9160f38edc69a85b39cc50c783771a34de9d150f0678c` | `9b6fbe4d50ab7f30fbebf3535736b23b048a3e9dde44c72379fc4e7aa9917ebb` | exact |

The exact calibrated definition from the manifest was used; no fingerprint was
redefined.

## 6. Counts, integrity and test databases

Development restored `cmms`:

- 17 migrations; `stock_movement_requests` 0 rows; 6 audit events; synthetic
  audit record `id=6` exactly once; `SP-001` 10.00; 5 triggers; 0 invalid
  constraints; all 20 table counts matched the manifest.

Deployment restored `cmms`:

- 16 migrations; 5 audit events; 0 synthetic audits; `stock_movement_requests`
  absent; `SP-001` 10.00; 5 triggers; 0 invalid constraints; all 19 table counts
  matched the manifest.

Both restored `cmms_test` databases matched the original test databases for the
same calibrated fingerprints and all table counts. Development `cmms_test` has
17 migrations and 20 tables; deployment `cmms_test` has 16 migrations and 19
tables. The deployment test database contains no unique application rows.

Constraints, indexes, sequences (including last values), triggers and `public`
schema metadata matched the captured recovery files/original databases exactly.

## 7. Roles, ownership, ACLs and authentication

Verified in both restored scratch clusters:

- Custom role attributes matched the captured roles metadata.
- Memberships matched, including `cmms_owner -> cmms_migrator` with `SET` option
  and development `cmms_test_owner -> cmms_test`.
- Role-level settings matched.
- Database owners matched.
- `public` schema owner/ACL matched.
- All object owners and object ACLs matched (development 143 ACL entries,
  deployment 132).
- `cmms_app` has no memberships, can connect to `cmms`, cannot connect to
  `cmms_test`, and cannot create objects in `public`.
- Administrative peer recovery works through the captured
  `pg_hba`/`pg_ident` mapping.
- Zero `trust` rules and zero `pg_hba` parse errors.

## 8. Recovery configuration coverage

Confirmed present and consistent in the extracted package: both Compose files,
both runtime env files with distinct non-empty application keys, both `pg_hba`
and `pg_ident` templates, all role/ACL/membership metadata, provisioning
scripts, Git checkpoints (`63edf3e…` development, `639af06…` deployment),
deployment tracked diff, 12-file untracked archive, manifest and checksums.
Deployment status file contains 14 entries and its sorted hash matches the
accepted `1c43370c…` value.

## 9. Historical backup protection status

The nine historical recovery directories remain protected by filesystem
permissions (`0700`) but are **not encrypted**:

`deployment-modified`, `deployment-untracked`, `dev-modified`, `dev-untracked`,
`phase-10a-2b-20261205-143029`, `phase-10a-2c-2-20261205-075659`,
`phase-10a-2c-3-20261207-213843`, `phase-10a-2d-20261207-220210`,
`phase5a-corrective-20261127-143130`.

User-assisted encryption for these (passphrase entered only at pinentry; no
overwrite):

```bash
set -euo pipefail
umask 077
SNAP=/home/zensworth/laravel/recovery-snapshots
OUT=/home/zensworth/laravel/recovery-snapshots-encrypted/historical
mkdir -p "$OUT"; chmod 700 "$OUT"
for d in \
  deployment-modified deployment-untracked dev-modified dev-untracked \
  phase-10a-2b-20261205-143029 phase-10a-2c-2-20261205-075659 \
  phase-10a-2c-3-20261207-213843 phase-10a-2d-20261207-220210 \
  phase5a-corrective-20261127-143130
do
  [ ! -e "$OUT/$d.tar.gz.gpg" ] || { echo "refusing overwrite: $d"; exit 1; }
  tar -C "$SNAP" -czf - "$d" \
    | gpg --no-symkey-cache --symmetric --cipher-algo AES256 --output "$OUT/$d.tar.gz.gpg"
  gpg --no-symkey-cache --decrypt "$OUT/$d.tar.gz.gpg" | tar -tzf - >/dev/null
  echo "historical_decrypt_list_ok=$d"
done
sha256sum "$OUT"/*.tar.gz.gpg > "$OUT/SHA256SUMS"
```

Plaintext historical snapshots were not deleted. Encryption coverage is not
claimed until the user executes and verifies these commands.

## 10. Cleanup

Removed only:

- `cmms10b3dev-db`, `cmms10b3dep-db` containers.
- `cmms10b3dev_pgdata`, `cmms10b3dep_pgdata` volumes.
- The temporary decrypted extraction directory and transient restore logs.

Verified zero `cmms10b3` containers/volumes and zero temporary plaintext package
directories. The encrypted archive, its checksum and the original plaintext
recovery package were preserved. Removal of temporary files is not claimed as
forensic erasure.

## 11. Operational preservation

After restoration and cleanup:

- All four operational fingerprints remain exact.
- Development database container `acc9da5575d2`; deployment `7bbf69a56310`.
- Volume creation timestamps unchanged (`2026-11-26T16:04:26+08:00` and
  `2026-11-20T14:12:03+08:00`).
- Both applications connect as `cmms_app`; administrative peer recovery works.
- Deployment HEAD `639af0647b3430c3c606f6941f37d3cbcba85600`; status hash
  `1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18`; 14 entries.
- Four operational containers healthy; both `/up` endpoints return HTTP 200.
- No unexpected Docker resources.

Accepted regression evidence remains 306 tests / 1425 assertions; it was not
rerun because this was an isolated restoration exercise.

## 12. Reproducible secret-free recovery outline

1. Verify the encrypted archive checksum.
2. Decrypt privately with interactive pinentry into a protected `0700` directory;
   extract; verify `SHA256SUMS`.
3. Start disposable PostgreSQL 18.x containers with independent volumes and no
   host ports.
4. Restore `roles.sql`; if `GRANTED BY` fails in scratch, re-apply memberships as
   `SET ROLE cmms` inside the disposable container only.
5. Create `cmms` and `cmms_test` with their captured owners.
6. `pg_restore --no-owner --role=<owner> --exit-on-error` each dump.
7. Apply captured `pg_hba.conf`/`pg_ident.conf`; reload.
8. Apply explicit `public` schema ownership and database ACLs captured in
   `acls.txt`.
9. Recompute the four fingerprints and compare expected table counts,
   constraints, indexes, sequences and triggers.
10. Remove only disposable containers, volumes and extraction files; retain all
    originals until removal is approved.

## 13. Limitations

- Logical dumps are PostgreSQL 18.7-specific.
- Restoration used a scratch grantor workaround and explicit ACL/schema
  ownership step; both are documented above.
- This verifies database recovery, not full application clean-install or HTTP
  behaviour. Full application verification remains Phase 10C.
- Successful archive listing is not treated as proof of recoverability; this
  report relies on an actual isolated restore.
- Historical snapshots remain unencrypted until the user completes the
  historical encryption step.

## 14. Phase 10B conclusion

The encrypted final recovery package is proven decryptable and restorable. All
four databases, roles, ownership, ACLs, authentication configuration and
operational data survive the recovery process, with restored operational
databases matching the accepted fingerprints exactly. Phase 10B is complete,
subject to the user's decision on encrypting the nine historical snapshots.

## 15. Phase 10C readiness

Ready for Phase 10C clean-install verification. Remaining known items: historical
snapshot encryption (user-assisted), production HTTPS/Secure cookies/HSTS/proxy
and CSP tightening (Phase 11), and deployment release alignment (Phase 11).
