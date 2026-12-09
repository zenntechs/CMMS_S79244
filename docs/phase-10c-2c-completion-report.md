# Phase 10C.2C — Fresh-Clone Installation Verification

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.2C — Genuine fresh GitHub clone installation
**Date:** 9 December 2026

**Verdict:** **FAIL (blocking installation defect).** The fresh clone built and
started PostgreSQL, but the canonical role-provisioning step could not read the
file-backed Docker secrets, so the isolated installation is not usable or
secure. Migrations, grants, seeding, application startup and test execution were
not attempted. Operational environments were preserved exactly. No committed
source, container image or database was modified for this run.

## 1. Provenance

- Cloned directly from `https://github.com/zenntechs/CMMS_S79244.git`
  (authenticated mechanism reused; no token printed).
- Directory: `/home/zensworth/laravel/clean-install/CMMS_S79244-10c2`.
- Commit: `4673e47b5b5932e27c23a0439fe736364caf715c`
  (`feat: package secure reproducible CMMS installation`).
- Tracked working tree clean; no `.env`, `vendor`, `node_modules`,
  `public/build` or generated secrets in the clone; `secrets/` contained only
  the committed `.gitignore`.
- No reference to the operational Compose directory in tracked installation
  files.

## 2. Resources (created, preserved for review)

- Project `cmms10c2`; directory as above.
- Network `cmms10c2_default`.
- Volume `cmms10c2_pgdata`.
- Container `cmms10c2-db-1` (running, reported healthy).
- Not created: `cmms10c2-app-1`, `cmms10c2_storage`,
  `cmms10c2_bootstrap-cache` (app was never started).
- Port `8082` was free and remains unpublished by the stack.
- No collision with `cmms`/`cmms_s79244` operational resources.

## 3. Documented sequence attempted

1. `.env` created from `.env.example` by the generator, then configured with
   `COMPOSE_PROJECT_NAME=cmms10c2`, `APP_PORT=8082`, `APP_URL=http://localhost:8082`,
   `APP_DEBUG=false` and `SESSION_COOKIE=cmms10c2_session` (local installation
   configuration; committed source unchanged).
2. `scripts/install/generate-credentials.sh` — PASS.
3. `docker compose -p cmms10c2 build` — PASS (application image built,
   including the Node 22/Vite asset stage).
4. `docker compose -p cmms10c2 up -d --wait db` — returned success and reported
   `healthy`, but PostgreSQL initialisation had failed internally.
5. Migrations, grants, seeding and `app` startup were **not** run because the
   database was not provisioned.

## 4. Credential generation results

| Check | Result |
|---|---|
| APP_KEY valid `base64:` shape and length | PASS |
| Four independent DB passwords | PASS |
| Five independent demo passwords | PASS |
| Demo passwords distinct from DB passwords | PASS |
| No placeholder/shared values | PASS |
| No reuse of operational credentials or APP_KEY | PASS |
| `secrets/` mode `0700`, files mode `0600`, `.env` `0600` | PASS |
| Git-ignore protection of `.env` and `secrets/*` | PASS |
| Only `secrets/.gitignore` tracked | PASS |

All checks were file-fed; no value was printed.

## 5. Actual container secret readability

Inside `cmms10c2-db-1`:

- as `root`: all four DB secret files readable;
- as `postgres` (uid 70): all four files **not readable**.

Compose file-backed secrets are bind mounts that preserve the host owner
(uid 1000) and mode `0600`. The official `postgres:18-alpine` entrypoint
re-executes as the `postgres` user (uid 70) before running
`/docker-entrypoint-initdb.d/*`. A probe confirmed Compose silently ignores
service-level secret `uid`, `gid` and `mode` (warning: not supported).

## 6. PostgreSQL initialisation result

- PostgreSQL **18.7** started from a new empty volume; `cmms` and `cmms_test`
  databases were created.
- `01-create-test-database.sh` succeeded.
- `02-provision-roles.sh` failed:
  `cat: can't open '/run/secrets/cmms_app_password': Permission denied`.
- Role inventory contains only the administrator `cmms`; `cmms_owner`,
  `cmms_migrator`, `cmms_app`, `cmms_test` and `cmms_test_owner` are absent.
- The custom hardened `pg_hba.conf`/`pg_ident.conf` were never installed.
  Effective HBA rules are initdb defaults: local and loopback **trust**, plus a
  scram rule; admin peer-recovery mapping is absent.
- Because the container restart policy restarted PostgreSQL after the failed
  init, the service reported `healthy` even though provisioning never completed.
  `up -d --wait db` therefore produced a false-positive readiness result.

This violates the required SCRAM-only, no-trust, peer-admin and least-privilege
model; no migration or application step was permitted to proceed.

## 7. Not executed (blocked)

- Migrations as `cmms_migrator`, runtime grants, demo seeding.
- Ownership/ACL verification after migration and grants.
- Application startup, `/up`, login page, asset HTTP responses.
- Test-service execution; static review confirms the committed `test` service
  targets `cmms_test` with `APP_ENV=testing` and no privileged secrets.
- Seed-data counts and SP-001 verification.

## 8. What did pass

- Fresh-clone provenance and clean tracked tree.
- Credential generation, permissions, uniqueness and Git protection.
- Docker image build including baked frontend assets: `public/build/manifest.json`
  present (32 manifest keys), `vendor/bin/phpunit` present, no `node_modules`.
- Resource isolation names exactly as expected for `cmms10c2`.

## 9. Blocking defect and proposed minimal correction

**Root cause:** file-backed Compose secrets preserve host `0600` ownership, while
the PostgreSQL init scripts run as uid 70. The init failure is masked by the
`restart: unless-stopped` policy, so readiness succeeds without provisioning.

**Proposed correction (not applied):**

1. Add a small root-run wrapper entrypoint for the `db` service that copies
   `/run/secrets/*` into a postgres-owned directory (for example
   `/run/cmms-secrets`, mode `0400`, owner `postgres`), exports
   `CMMS_INIT_SECRETS_DIR`, then `exec`s the official
   `docker-entrypoint.sh "$@"`.
2. Point `01`/`02` at `${CMMS_INIT_SECRETS_DIR:-/run/secrets}`.
3. Add a provisioning readiness check (or sentinel) that fails the health check
   unless the required roles and hardened HBA are present, so a failed init can
   never be reported as healthy.
4. Re-run 10C.2C from a new clone and a new empty volume after approval.

Do not weaken secret permissions or switch authentication to trust.

## 10. Operational preservation

Both operational fingerprint pairs were exact after the attempt; database and
container identities, volume timestamps, counts, SP-001 `10.00`, roles
`cmms_app`, four healthy containers and both `/up` 200 responses were unchanged.
Development HEAD and `origin/main` remained
`4673e47b5b5932e27c23a0439fe736364caf715c` with a clean tree; deployment HEAD,
status hash and all 14 entries were unchanged.

## 11. Preservation for review

The isolated clone, `cmms10c2_default`, `cmms10c2_pgdata` and `cmms10c2-db-1`
are intentionally left in place with sanitised diagnostics. No destructive
troubleshooting or repeat recreation was performed.

## 12. Remaining verification

All installation acceptance items in sections 6–9 above remain pending a fixed
installation. Phase 10C.3 (full regression, browser/application acceptance,
TC19) cannot begin until 10C.2C succeeds. Historical backup encryption and
off-device storage remain outstanding.

## 13. TC19 status

The installation portion of TC19 is **not passed**. A successful installation
that depends on uncommitted corrections must not be reported as TC19 PASS.
