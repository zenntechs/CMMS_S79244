# Phase 10B — Backup and Recovery Progress

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10B — Backup and recovery (10B.1–10B.3)
**Date:** 7 December 2026
**Status:** 10B complete. Encrypted archive verified, extracted package verified,
all four databases restored in isolated disposable PostgreSQL 18.7 resources,
and operational fingerprints preserved. Nine historical snapshots remain
unencrypted pending user action. No commit or push was made.

## 1. Backup inventory

Existing protected recovery material was inspected by filename, size, mode and
checksum only; contents were not displayed.

| Artifact | Purpose | Classification |
|---|---|---|
| `recovery-snapshots/phase-10a-2b-20261205-143029` | pre-10A.2B snapshot | historical |
| `recovery-snapshots/phase-10a-2c-2-20261205-075659` | pre-role-change snapshot | historical |
| `recovery-snapshots/phase-10a-2c-3-20261207-213843` | post-reconciliation snapshot | historical |
| `recovery-snapshots/phase-10a-2d-20261207-220210` | pre-APP_KEY-rotation snapshot | historical |
| `recovery-snapshots/phase5a-corrective-20261127-143130` | earlier corrective snapshot | historical |
| `recovery-snapshots/deployment-modified`, `deployment-untracked` | deployment working-tree preservation | historical |
| `recovery-snapshots/dev-modified`, `dev-untracked` | development working-tree preservation | historical |
| `.config/cmms-secrets/*` and `work/*` | current protected credentials, demo logins and seed/test env | current |
| `docs/phase-10a-*-completion-report.md`, `docs/phase-10-progress.md` | prior backup/recovery evidence | documentation |

No historical artifact was deleted or modified. Historical emergency snapshots
are distinct from the final recovery package described below and should also be
encrypted.

## 2. Final recovery package

Location (outside Git):

`/home/zensworth/laravel/recovery-snapshots/phase-10b-1-20261207-221759`

Scope:

- Fresh PostgreSQL custom-format dumps (`pg_dump -Fc`) of development `cmms`,
  development `cmms_test`, deployment `cmms`, deployment `cmms_test`.
- Roles (`pg_dumpall --roles-only`), role attributes, memberships and role-level
  settings.
- Database/schema/object ownership and ACLs; constraints, indexes, sequences and
  triggers; exact table row counts.
- `pg_hba.conf` and `pg_ident.conf` from both running containers.
- Development external Compose file, deployment Compose file, and both
  environment-specific runtime/init env files.
- Canonical provisioning scripts from `docker/postgres/`.
- Git checkpoints, development status, deployment status and tracked diff, and an
  archive of the 12 deployment untracked files (the deployment working tree has
  14 entries: 12 untracked plus 2 modified tracked files).
- Current protected credential files required for recovery.
- A protected historical-snapshot inventory (metadata only).
- A protected manifest and `SHA256SUMS`.

Excluded: caches, `vendor/`, `node_modules/`, build artifacts and temporary files.

### Dumps

| Environment | File | Bytes |
|---|---|---|
| Development | `dev/cmms.dump` | 68,900 |
| Development | `dev/cmms_test.dump` | 61,619 |
| Deployment | `deploy/cmms.dump` | 63,787 |
| Deployment | `deploy/cmms_test.dump` | 54,898 |

All four pass `pg_restore --list`. This proves the archives are readable, **not**
that restoration succeeds; Phase 10B.3 must restore them.

### Recovery configuration coverage

- PostgreSQL 18.7 on both environments.
- Docker projects `cmms_s79244-dev` and `cmms_s79244`; URLs
  `http://localhost:8081` and `http://localhost:8080`.
- Roles, memberships, ownership, ACLs and runtime grants.
- Authentication configuration and zero `trust` rules.
- APP_KEYs and runtime env values, held only in protected files.
- Application Git checkpoints and the deployment working-tree state.

### Manifest and checksums

`MANIFEST.md` records the creation time, PostgreSQL version, Git checkpoints,
database and project names, backup filenames/sizes, required restoration order,
the exact fingerprint definition, expected table counts, expected integrity
counts, historical-snapshot inventory and known limitations.

`SHA256SUMS` covers every package file (70 entries including the manifest) and
verifies cleanly. The manifest was scanned against current credential values and
contains no secret values.

### Permissions

- Directories: `0700`.
- Dumps, manifest, checksums, env/configuration and credential files: `0600`.
- Executable provisioning scripts: `0700`.

## 3. Preserved operational state

All four accepted fingerprints are exact before and after package creation:

| Environment | Complete | Authentication-excluded |
|---|---|---|
| Development | `6cec5f8dcd6e32c78ce73affb4651d3bbacdfa46fd85b5406c7b530f35d33e5c` | `a3f0ca8e59c5e988822dfbdf4c4c5a61f7938b1b8a4be81ccc15041a78e3c453` |
| Deployment | `4256a40dc27d1f5683e9160f38edc69a85b39cc50c783771a34de9d150f0678c` | `9b6fbe4d50ab7f30fbebf3535736b23b048a3e9dde44c72379fc4e7aa9917ebb` |

Expected restoration counts:

- Development: 17 migrations, `stock_movement_requests` 0 rows, 6 audits,
  synthetic audit row 6 exactly once, `SP-001` 10.00, 5 triggers, all
  constraints valid.
- Deployment: 16 migrations, `stock_movement_requests` absent, 5 audits, 0
  synthetic audits, `SP-001` 10.00, 5 triggers, all constraints valid.

Preservation checks: development database container `acc9da5575d2`, deployment
database container `7bbf69a56310`; volume creation timestamps
`2026-11-26T16:04:26+08:00` and `2026-11-20T14:12:03+08:00`; deployment HEAD
`639af0647b3430c3c606f6941f37d3cbcba85600` and status hash
`1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18`; both apps
connect as `cmms_app`; all four containers healthy; both `/up` endpoints return
HTTP 200. Accepted regression evidence remains 306 tests / 1425 assertions and
was not rerun.

## 4. User-assisted encryption

The user must run these commands privately in their Ubuntu terminal. The
passphrase is entered only at the GPG pinentry prompt; it is never passed as an
argument or written by OpenCode. `set -o pipefail` prevents a failed `tar` stage
from being hidden by a successful `gpg` stage.

```bash
set -euo pipefail
umask 077
SNAP=/home/zensworth/laravel/recovery-snapshots
OUT=/home/zensworth/laravel/recovery-snapshots-encrypted
PKG=phase-10b-1-20261207-221759
mkdir -p "$OUT" "$OUT/historical"
chmod 700 "$OUT" "$OUT/historical"

# Final recovery package (refuse to overwrite an existing archive)
[ ! -e "$OUT/final-$PKG.tar.gz.gpg" ] || { echo "refusing overwrite"; exit 1; }
tar -C "$SNAP" -czf - "$PKG" \
  | gpg --symmetric --cipher-algo AES256 --output "$OUT/final-$PKG.tar.gz.gpg"
gpg --decrypt "$OUT/final-$PKG.tar.gz.gpg" | tar -tzf - >/dev/null
echo "final_decrypt_list=ok"
sha256sum "$OUT/final-$PKG.tar.gz.gpg" > "$OUT/final-$PKG.tar.gz.gpg.sha256"

# Historical sensitive snapshots (each encrypted separately; no overwrite)
for d in \
  phase-10a-2b-20261205-143029 \
  phase-10a-2c-2-20261205-075659 \
  phase-10a-2c-3-20261207-213843 \
  phase-10a-2d-20261207-220210 \
  phase5a-corrective-20261127-143130 \
  deployment-modified deployment-untracked \
  dev-modified dev-untracked
do
  [ ! -e "$OUT/historical/$d.tar.gz.gpg" ] || { echo "refusing overwrite: $d"; exit 1; }
  tar -C "$SNAP" -czf - "$d" \
    | gpg --symmetric --cipher-algo AES256 --output "$OUT/historical/$d.tar.gz.gpg"
  gpg --decrypt "$OUT/historical/$d.tar.gz.gpg" | tar -tzf - >/dev/null
  echo "historical_decrypt_list_ok=$d"
done
sha256sum "$OUT"/historical/*.tar.gz.gpg > "$OUT/historical/SHA256SUMS"
```

Expected safe output: the GPG pinentry dialog, then
`final_decrypt_list=ok`, one `historical_decrypt_list_ok=...` line per directory,
and checksum files written silently. No passphrase or plaintext is printed. If
any stage fails, the pipeline exits non-zero; the plaintext originals remain
untouched.

Do not delete plaintext recovery artifacts until the encrypted archive is
decrypted, checksum-verified, restored into an isolated disposable environment
and removal is explicitly approved.

## 5. Planned isolated restoration (Phase 10B.3)

1. Decrypt `final-$PKG.tar.gz.gpg` into a protected `0600` temporary file and
   extract into a `0700` temporary directory; verify `SHA256SUMS`.
2. Start disposable PostgreSQL containers from the captured Compose
   configuration on separate project names and temporary volumes; never restore
   over `cmms_s79244-dev` or `cmms_s79244`.
3. Restore roles and ownership metadata, then `pg_restore` both operational dumps
   with `--role=cmms_owner` and `--no-owner`; apply `pg_hba.conf`/`pg_ident.conf`
   and runtime grants.
4. Recompute the calibrated fingerprints and expected counts in the isolated
   containers; compare them to the manifest.
5. Destroy only the disposable containers and temporary volumes after evidence is
   recorded.
6. Accept removal of plaintext copies only after explicit approval.

Protected temporary extraction pattern:

```bash
set -euo pipefail
umask 077
ARCH="$(mktemp /tmp/opencode/cmms-restore.XXXXXX.tar.gz)"; chmod 600 "$ARCH"
DIR="$(mktemp -d /tmp/opencode/cmms-restore.XXXXXX)"; chmod 700 "$DIR"
trap 'rm -f "$ARCH"; rm -rf "$DIR"' EXIT
gpg --decrypt /home/zensworth/laravel/recovery-snapshots-encrypted/final-phase-10b-1-20261207-221759.tar.gz.gpg > "$ARCH"
tar -tzf "$ARCH" >/dev/null
tar -C "$DIR" -xzf "$ARCH"
( cd "$DIR/phase-10b-1-20261207-221759" && sha256sum -c SHA256SUMS --quiet && echo checksum=ok )
```

## 6. Phase 10B.3 restoration result

The user encrypted the package privately with GPG AES256.CFB and then decrypted
it with a restarted `gpg-agent`, `--no-symkey-cache`, interactive pinentry and
pipeline failure detection. The encrypted archive checksum was OK; the extracted
package passed internal `SHA256SUMS`; `diff -qr` confirmed it matched the
original package. Restoration used the **extracted** files as its source.

Two disposable `postgres:18-alpine` clusters (PostgreSQL 18.7) were created with
independent volumes, no host ports and no network. All four databases were
restored: development `cmms`/`cmms_test` and deployment `cmms`/`cmms_test`, with
their captured owners. Roles were restored; the `GRANTED BY cmms` grantor check
was re-applied as `SET ROLE cmms` in the scratch cluster only. Because
`--no-owner` leaves schema ownership and database ACLs at defaults, `public`
ownership and database ACLs were applied explicitly from the captured metadata.

Results:

- Development complete/auth-excluded fingerprints exact; 17 migrations, stock 0,
  6 audits, synthetic record 6 once, `SP-001` 10.00, 5 triggers, 0 invalid
  constraints; all 20 table counts matched.
- Deployment complete/auth-excluded fingerprints exact; 16 migrations, 5 audits,
  0 synthetic, stock table absent, `SP-001` 10.00, 5 triggers, 0 invalid
  constraints; all 19 table counts matched.
- Both `cmms_test` databases matched the originals for fingerprints and table
  counts. Development test: 17 migrations/20 tables; deployment test: 16
  migrations/19 tables, no unique rows.
- Roles, memberships, role settings, database/schema/object ownership, 143/132
  object ACL entries, constraints, indexes, sequences (last values) and triggers
  all matched captured evidence.
- `cmms_app` has no memberships, can connect to `cmms`, cannot connect to
  `cmms_test`, and cannot create in `public`. Administrative peer recovery works;
  zero `trust` rules and zero `pg_hba` errors.
- All scratch containers, volumes and the decrypted extraction were removed.
  Original plaintext and encrypted packages were preserved. Removal is not claimed
  as forensic erasure.

## 7. Historical backup protection and remaining work

Nine historical recovery directories remain `0700` but **not encrypted**:
`deployment-modified`, `deployment-untracked`, `dev-modified`, `dev-untracked`,
`phase-10a-2b-20261205-143029`, `phase-10a-2c-2-20261205-075659`,
`phase-10a-2c-3-20261207-213843`, `phase-10a-2d-20261207-220210` and
`phase5a-corrective-20261127-143130`. A separate user-assisted GPG loop is
documented in `docs/phase-10b-completion-report.md`. No historical artifact was
deleted, and encryption is not claimed until the user executes and verifies it.

Remaining: user decision/execution for historical snapshot encryption; Phase 10C
clean-install verification; Phase 11 HTTPS/Secure-cookie/HSTS/proxy, CSP
tightening and deployment release alignment. No commit or push is performed until
the Phase 10B checkpoint is approved.
