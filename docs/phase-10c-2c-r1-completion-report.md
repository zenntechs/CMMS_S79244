# Phase 10C.2C-R1 — PostgreSQL Secret Readability and Provisioning Readiness

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.2C-R1 — bounded corrective stage for the confirmed 10C.2C blockers
**Date:** 9 December 2026

**Verdict:** **PARTIAL — corrective implementation verified in an isolated
PostgreSQL-only environment; clean-install acceptance is not claimed.** The root
causes were confirmed and corrected, and targeted successful-initialisation,
restart-persistence and failed-initialisation scenarios passed. The full
fresh-clone installation and Phases 10C.3/TC19 have not been run.

## 1. Baseline and working-tree reconciliation

- Working directory: `/home/zensworth/laravel/dev/CMMS_S79244`.
- HEAD and `origin/main` were both
  `4673e47b5b5932e27c23a0439fe736364caf715c` when the corrective work started.
- The previous 10C.2C report stated the tracked tree was clean at clone time. The
  development repository had three uncommitted documentation changes after that
  report was written (`docs/phase-10c-2c-completion-report.md`,
  `docs/phase-10c-progress.md`, `docs/decision-log.md`). This report reconciles
  that: the *clone* was clean; the *dev repository* carried the preserved
  failed-attempt documentation. The failed-attempt report is retained unchanged.
- Deployment repository unchanged: HEAD
  `639af0647b3430c3c606f6941f37d3cbcba85600`, status hash
  `1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18`, 14
  entries.

## 2. Containment of the failed installation

Verified exact identities before acting:

- Directory `/home/zensworth/laravel/clean-install/CMMS_S79244-10c2`, commit
  `4673e47…`, tracked tree clean, source untouched.
- Container `cmms10c2-db-1` id `0c496b92c1ea…`, labels `cmms10c2|db`.
- Volume `cmms10c2_pgdata` created `2026-12-09T12:38:18+08:00`, label
  `cmms10c2|pgdata`.
- Network `cmms10c2_default` label `cmms10c2`.

Only the failed database container was stopped (now `exited`) because its
hardened security configuration was never installed. The container, volume,
network, clone directory and generated credentials were preserved. Nothing was
removed or re-initialised; both operational environments were left running.

## 3. Confirmed root causes

1. **Secret readability.** Compose file-backed secrets are bind mounts that keep
   the host owner (uid 1000) and mode `0600`. The `postgres:18-alpine` entrypoint
   re-executes as `postgres` (uid 70) before running
   `/docker-entrypoint-initdb.d/*`, so `02-provision-roles.sh` could not read
   them. Compose silently ignores secret `uid`/`gid`/`mode` (confirmed with a
   probe warning).
2. **False-positive readiness.** `pg_isready` only proves the server accepts
   connections. After the failed init the `restart: unless-stopped` policy
   restarted PostgreSQL, which then reported `healthy` without roles or hardened
   HBA.
3. **Init-time TCP assumption (found during correction).** The initialisation
   cluster listens only on the Unix socket, so the previous
   `psql -h 127.0.0.1` reload failed with `Connection refused`. Reload now uses
   the local socket (peer recovery via `admin_map`).
4. **Compose entrypoint override clears the image command.** When `entrypoint:`
   is set without `command:`, the container received no server argument. The
   wrapper now defaults to `postgres` when invoked without arguments.

## 4. Corrective architecture

### 4.1 Secret staging (db only)

`docker/postgres/config/db-entrypoint.sh` (new) runs as root, then:

- reads the postgres uid/gid from the image with `id -u postgres` /
  `id -g postgres` (no hardcoded 70);
- creates `CMMS_INIT_SECRETS_DIR` (default `/run/cmms-secrets`), a tmpfs-backed
  directory, mode `0700`, owned by postgres;
- copies each mounted source secret (default `/run/secrets`) via a temporary
  file, `chown`s it to postgres and `chmod 0400`, then atomically renames it;
- exports `CMMS_INIT_SECRETS_DIR` and `exec`s
  `/usr/local/bin/docker-entrypoint.sh "$@"`, defaulting to `postgres`.

The official entrypoint therefore keeps its normal init and privilege-drop
behaviour: the server ultimately runs as `postgres`. Signal handling and process
lifecycle are inherited from `exec`.

Configuration contract: `CMMS_SECRETS_SOURCE_DIR` (default `/run/secrets`) and
`CMMS_INIT_SECRETS_DIR` (default `/run/cmms-secrets`). The original host files
remain `0600`/`0700`; only copies in the tmpfs are made postgres-readable, and
those copies disappear with the container. Nothing is written to PGDATA or image
layers. `compose.yaml` declares the tmpfs at mode `0700`.

**Staged-copy lifetime.** The copies are not deleted immediately after
provisioning. They persist for the lifetime of the `db` container (the wrapper
re-stages on every start into the tmpfs, which is recreated). They reside only in
RAM-backed tmpfs, are owned by `postgres` at mode `0400`, are removed when the
container is removed, and are never written to disk, PGDATA or a named volume.
The security implication is that the `postgres` process can read the four
provisioning secrets for as long as the container runs; this is required for the
official entrypoint's initialisation path and is bounded to the database
container, which already holds those credentials. Immediate cleanup after init
was not implemented because the init scripts run inside the official entrypoint
after the wrapper execs it, and deleting the files earlier would race with later
initialisation steps. No immediate-cleanup claim is made.

### 4.2 Provisioning scripts

`docker/postgres/init/02-provision-roles.sh` now reads from
`SECRETS_DIR="${CMMS_INIT_SECRETS_DIR:-/run/secrets}"`, preserving compatibility
with the operational environments (which set neither variable). The HBA reload
uses the local socket. After roles, test provisioning (when enabled), hardened
HBA install and reload succeed, it writes `$PGDATA/.cmms-provisioned` (mode
`0600`), scoped to the cluster.

### 4.3 Provisioning-aware readiness

`docker/postgres/config/db-readiness.sh` (new) replaces the bare `pg_isready`
health check. It fails closed unless all hold:

- server accepts connections as the admin role;
- the completion marker exists;
- `cmms_owner` (NOLOGIN), `cmms_migrator`, `cmms_app` exist;
- `cmms_app` and `cmms_migrator` are not superusers;
- `cmms_migrator` is a member of `cmms_owner`;
- HBA has zero `trust` rules and zero parse errors;
- HBA has at least one `scram-sha-256` rule;
- `password_encryption = scram-sha-256`;
- when test provisioning is enabled: `cmms_test_owner`/`cmms_test` exist,
  membership is correct and `cmms_test` exists.

It inspects the live cluster, so a stale marker alone cannot pass. It needs no
application tables, so the migrate service can still run. A failed init never
becomes healthy on restart and prints `provisioning not ready: <reason>`.

## 5. Changed files

| File | Change |
|---|---|
| `compose.yaml` | db entrypoint, tmpfs staging dir, `CMMS_*` secret-contract env, provisioning-aware health check, longer start period. |
| `docker/postgres/config/db-entrypoint.sh` | New root-run wrapper staging secrets for postgres. |
| `docker/postgres/config/db-readiness.sh` | New provisioning-aware health check. |
| `docker/postgres/init/02-provision-roles.sh` | Configurable secrets dir, socket-based reload, completion marker. |
| `README.md` | Credential-first order, `APP_DEBUG`/`SESSION_COOKIE`, readiness/recovery guidance. |
| `scripts/install/README.md` | Same guidance in the install guide. |
| `docs/phase-10c-2c-r1-completion-report.md` | This report. |
| `docs/phase-10c-progress.md`, `docs/decision-log.md` | Status and decisions. |

No operational Compose file, deployment file, database, volume, credential or
`APP_KEY` was modified.

**Reconciliation of the checkpoint file count.** The actual checkpoint contains
**10** files: the nine corrective/documentation files above plus the preserved
`docs/phase-10c-2c-completion-report.md` from the failed 10C.2C attempt. The
earlier secret scan covered ten paths because it also scanned that retained
prior report; that is the reconciliation of the "nine corrective files, ten
scanned" discrepancy.

## 6. Host and container permission results

- Host: `secrets/` `0700`, each secret file `0600` before and after every
  scenario (unchanged).
- In the successful container: `/run/cmms-secrets` `drwx------ postgres
  postgres`; each staged file `-r-------- postgres postgres`.
- As `postgres`: all four staged secrets readable; all four original
  `/run/secrets/*` files **not readable**. As `root`: readable. This is the
  intended least-privilege split.
- tmpfs mount type confirmed for `/run/cmms-secrets`.

## 7. PostgreSQL process identity

`ps` shows PID 1 and the server/worker processes running as `postgres`, not
root, in both the successful and failed fixtures.

## 8. Successful initialisation test (project `cmms10c2r1`)

New isolated `/tmp/opencode/cmms10c2r1`, unique network/volume, freshly generated
synthetic credentials, no host ports, no operational mounts or credentials.
`docker compose -p cmms10c2r1 up -d --wait db` → **exit 0**, `healthy`,
`restarts=0`.

Verified: `cmms` and `cmms_test` exist; roles
`cmms_owner`/`cmms_migrator`/`cmms_app`/`cmms_test`/`cmms_test_owner` = 5;
`cmms_owner` NOLOGIN; `cmms_app` and `cmms_migrator` not superusers;
`cmms_migrator` in `cmms_owner`; `cmms_test` in `cmms_test_owner`; HBA 0
trust/parse-error rules and 7 `scram-sha-256` rules; `password_encryption =
scram-sha-256`; marker present and `0600 postgres`; peer admin query returns
`cmms`; PostgreSQL publishes no host port.

## 9. Restart-persistence test

`docker compose -p cmms10c2r1 restart db` → exit 0, returned `healthy`. Marker
hash unchanged (`f836f769…`), role/password fingerprint unchanged (credentials
not regenerated), five provisioned roles still present, 0 trust/parse errors,
server running as `postgres`.

## 10. Failed-initialisation test (project `cmms10c2r1fail`)

Separate uniquely scoped fixture with the same generated credentials but the
test password intentionally omitted, forcing a controlled provisioning failure.
`up -d --wait db` → **exit 1**, reported unhealthy; log showed
`cat: can't open '/run/cmms-secrets/cmms_test_password': No such file or
directory`. After a restart the service remained unhealthy (failing streak,
`provisioning not ready: completion marker missing`); no completion marker was
created. No secret value was written to logs. Partial roles from the interrupted
run do not satisfy readiness, so the cluster fails closed.

**Partial-initialisation determination.** The failure occurred *after* PGDATA
initialisation, not before it. The log shows `initdb` completing, the temporary
server starting, `01-create-test-database.sh` running, and
`02-provision-roles.sh` running until it failed at the test-password read; a
partial role (`cmms_app`) existed afterwards while the marker was absent. On the
restart the log reported `PostgreSQL Database directory appears to contain a
database; Skipping initialization`, confirming a partially initialised cluster
rather than an uninitialised one. This therefore reproduces the original
partial-init failure mode and proves fail-closed readiness; the existing
evidence is reused and no duplicate fixture was run.

## 11. App/migrate/seed/test secret readability

- Actual runtime probe on the built application image: processes start as
  `root` (image has no `USER`), can read a `0600` mounted secret, while
  `www-data` cannot. `docker/entrypoint.sh` reads `DB_PASSWORD_FILE` as root,
  exports it, and Apache drops to `www-data`; the same entrypoint runs
  migrate/seed/test commands as root.
- `UserSeeder` reads `CMMS_DEMO_PASSWORDS_FILE` while running as root under the
  `seed` service, so the `0600` demo file is readable there.
- Compose keeps least privilege: `app` receives only `cmms_app_password`;
  `migrate` only `cmms_migrator_password`; `seed` migrator + demo credentials;
  `test` only `cmms_test_password`; `db` only the provisioning secrets. No
  corrective change to these services was required.
- Static inspection complemented the app-image probe; the `migrate`/`seed`/`test`
  services themselves were not started (no full stack).

## 12. Documentation updates

`README.md` and `scripts/install/README.md` now document: generate credentials
first, then set `COMPOSE_PROJECT_NAME`/`APP_PORT`/`APP_URL`/`APP_DEBUG=false`/
unique `SESSION_COOKIE`; the provisioning-aware readiness check; safe recovery by
removing only the confirmed project's container and `pgdata` volume; and the
distinction between stopping containers and deleting volumes. They explicitly
warn against targeting an operational project and against `down -v` without
confirming identity. No `chmod 777`, world-readable secrets, trust auth or
privileged runtime roles are recommended.

## 13. Operational preservation

Checked before and after the corrective work; all exact:

- Fingerprints: dev complete `6cec5f8d…`, auth-excluded `a3f0ca8e…`; deploy
  complete `4256a40d…`, auth-excluded `9b6fbe4d…`.
- Dev DB `acc9da5575d2`, deploy DB `7bbf69a56310` unchanged.
- Dev volume `2026-11-26T16:04:26+08:00`, deploy volume
  `2026-11-20T14:12:03+08:00` unchanged.
- Both runtime identities `cmms_app`; 17/16 migrations, 6/5 audits, SP-001
  `10.00`, 0 invalid constraints; dev stock rows 0, deploy table absent.
- Four operational containers healthy; `/up` 200 on 8081 and 8080.
- Dev HEAD/origin unchanged; deployment HEAD, status hash and 14 entries
  unchanged.

## 14. Secret containment

Scanned all 10 changed/new files against 31 available operational and
failed-install credential values (the two temporary corrective fixtures were
already removed, so their values were not available to the final scan; they were
never written to any repository file). Fixed result: **PASS**, 0 matches. No
credential values were printed at any point; all checks were file-fed.

## 15. Disposable cleanup

Both corrective fixtures (`cmms10c2r1`, `cmms10c2r1fail`) were removed with
`docker compose -p <project> down -v` after confirming their
`com.docker.compose.project` labels; remaining containers/volumes/networks = 0.
The original failed `cmms10c2` environment remains present (db stopped; volume,
network and clone preserved).

## 16. Remaining limitations

- This is a PostgreSQL-only correction proof, not a clean-install proof.
- The full application stack, migrations, grants, seeding, HTTP/asset
  acceptance and the regression suite were not run.
- A second genuine fresh-clone installation (10C.2C retry) from a committed
  checkpoint is required, followed by 10C.3.
- TC19 is **not** passed.

## 17. Proposed corrective Git checkpoint

Commit the changed files in §5 (no operational or deployment files) as a
corrective checkpoint, then re-run 10C.2C from a fresh clone of that checkpoint
and a new empty volume. No commit or push has been made in this stage.
