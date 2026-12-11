# Phase 10C.2C — Second Fresh-Clone Installation (Retry)

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.2C retry — genuine fresh clone of the corrected checkpoint
**Date:** 9 December 2026

**Verdict:** **PASS (installation acceptance only).** A genuine fresh clone of the
corrected commit installed successfully end to end: secured PostgreSQL
provisioning, migrations, runtime grants, seeding, application startup, HTTP
health, login page and baked assets. The isolated environment is left running for
Phase 10C.3. This is **not** full TC19 application acceptance; the regression
suite, focused seeder tests and browser workflows remain pending.

## 1. Provenance

- Repository `https://github.com/zenntechs/CMMS_S79244.git`, cloned directly into
  `/home/zensworth/laravel/clean-install/CMMS_S79244-10c2-retry`.
- Commit `ae9d9969a9eedb2f0a1a0f5bae2873748d9e6c30`
  (`fix: secure PostgreSQL initialization and provisioning readiness`).
- Remote, HEAD and tracked working tree verified; tracked tree clean before and
  after installation. No `.env`, `vendor`, `node_modules`, `public/build` or
  generated secrets were present at clone time; `secrets/` contained only the
  committed `.gitignore`. No host-path references in tracked installation
  configuration.

## 2. Resources (created, preserved for 10C.3)

- Project `cmms10c2retry`; port `8082` (loopback only).
- Containers `cmms10c2retry-app-1`, `cmms10c2retry-db-1` (both healthy); one-off
  migrate/seed/test containers were removed by `--rm`.
- Network `cmms10c2retry_default`.
- Volumes `cmms10c2retry_pgdata`, `cmms10c2retry_storage`,
  `cmms10c2retry_bootstrap-cache`.
- No collision with `cmms10c2`, `cmms` or `cmms_s79244` resources.

## 3. Documented commands and results

| Step | Command (project explicit) | Result |
|---|---|---|
| Configure | edit `.env`: `COMPOSE_PROJECT_NAME=cmms10c2retry`, `APP_PORT=8082`, `APP_URL=http://localhost:8082`, `APP_DEBUG=false`, `SESSION_COOKIE=cmms10c2retry_session` | PASS |
| Credentials | `scripts/install/generate-credentials.sh` | PASS |
| Build | `docker compose -p cmms10c2retry build` | PASS |
| DB init | `docker compose -p cmms10c2retry up -d --wait db` | PASS, healthy, restarts 0 |
| Migrate | `docker compose -p cmms10c2retry --profile ops run --rm migrate` | PASS, 17 migrations |
| Grants | `docker compose -p cmms10c2retry exec -T -u postgres db sh -s < docker/postgres/provision-runtime-grants.sh` | PASS |
| Seed | `docker compose -p cmms10c2retry --profile ops run --rm seed` | PASS |
| App | `docker compose -p cmms10c2retry up -d app` | PASS, healthy, restarts 0 |

Normal build-layer caching was used; no operational image, configuration,
credential, dependency or database content was reused.

## 4. Credentials and actual readability

- Four independent database passwords, five independent demo passwords, demo
  values distinct from database values, valid `base64:` `APP_KEY`, no
  placeholders and no reuse of operational credentials — all PASS, checked
  file-fed.
- Host `secrets/` mode `0700`; secret files and `.env` mode `0600` — unchanged
  after the installation.
- The `db` container's `/run/cmms-secrets` is a real tmpfs mount
  (`rw,nosuid,nodev,noexec,mode=700`), directory `0700 postgres`, files
  `0400 postgres`. The `postgres` user reads all four; it cannot read the
  original `/run/secrets/*` files. The copies persist for the container lifetime,
  matching the documented R1 behaviour (not cleaned immediately after init).
- `app` mounts only `/run/secrets/cmms_app_password`; the administrative,
  migration, test and demo files are absent from that container.

## 5. R1 correction and readiness in the actual install

- PostgreSQL 18.7; server running as `postgres` (non-root).
- Completion marker `/var/lib/postgresql/18/docker/.cmms-provisioned`, mode
  `0600`, content `cmms-provisioning-v1`.
- Health check reported `provisioning ready`; the container became healthy only
  after provisioning with `restarts=0` (no masked init).
- Hardened HBA active: 0 `trust` rules, 0 parse errors, 7 `scram-sha-256` rules,
  `password_encryption=scram-sha-256`.
- Administrative peer recovery works (`postgres` OS user → `cmms` role).
- PostgreSQL publishes no host port.
- Note: the health script's `pg_isready` probe produces benign
  `Peer authentication failed ... authenticated as root` log lines every 5 s,
  because `pg_isready` does not authenticate; readiness itself uses
  `gosu postgres psql` and passed. These lines are not a provisioning failure.

## 6. Roles and database security

- Databases `cmms`, `cmms_test`; owners `cmms_owner`, `cmms_test_owner`.
- Roles: `cmms_owner` NOLOGIN, `cmms_migrator` login non-superuser,
  `cmms_app` login non-superuser, `cmms_test` login non-superuser,
  `cmms_test_owner` NOLOGIN; administrator `cmms` login superuser.
- Memberships: `cmms_migrator` → `cmms_owner`; `cmms_test` →
  `cmms_test_owner`. Default-role settings make the effective identities
  `cmms_owner` and `cmms_test_owner` respectively.
- Negative checks (safe, isolated): runtime→`cmms_test` denied; test→`cmms`
  denied; runtime cannot create tables/schemas; runtime cannot update/delete
  `audit_events`, `plan_baseline_history`, `spare_movements` or `work_orders`;
  runtime cannot `ALTER ROLE`; runtime is not a superuser.

## 7. Migrations, ownership and grants

- 17 migrations applied as `cmms_migrator` (effective `cmms_owner`).
- All 20 public tables owned by `cmms_owner`; `cmms` schema objects owned by
  `cmms_owner`; test schema/database owned by `cmms_test_owner`.
- 52 public indexes; 5 integrity triggers; 0 invalid constraints.
- Runtime grants permit the normal application (login page and app credential
  query work as `cmms_app`) without DDL or history-write privileges.

## 8. Seed data

| Item | Expected | Actual |
|---|---|---|
| Vessels | 1 | 1 |
| Assets | 10 | 10 |
| Ship systems | ≥3 | 8 |
| Maintenance plans | 8 (3 calendar, 3 hours, 2 dual) | 8 (3/3/2) |
| Work orders | 6 | 6 |
| Spare items | 6 | 6 |
| Accounts | 5 (4 active, 1 inactive) | 5 (4/1) |
| Roles | Chief Engineer, Technician, Viewer | `chief_engineer` 1, `technician` 2, `viewer` 2 |
| Demo passwords | 5 independent | 5, all `password_verify` PASS |
| Stock ledger | empty | 0 rows |
| SP-001 | 10.00 | 10.00 |
| Synthetic dev audit | absent | 0; 5 legitimate seed audits only |

Seeding used the protected per-account credential file; hash matching was checked
file-fed without printing passwords or hashes. Fresh-install fingerprints were
not compared with operational fingerprints.

## 9. Application startup and HTTP

- `app` and `db` healthy, restarts 0; no startup exceptions in sanitised logs.
- Runtime identity `cmms_app`; `APP_DEBUG=false`; `APP_ENV=local`.
- `http://localhost:8082/up` → 200; `/login` → 200 with a form; session cookie
  name `cmms10c2retry_session`.
- Binding `127.0.0.1:8082 → 80` only.
- No dependency on host `public/build`; frontend assets come from the image.

## 10. Frontend assets

- `public/build/manifest.json` present in the image (9 resource files).
- All 9 manifest assets returned HTTP 200.
- All 4 asset references on the rendered login page returned HTTP 200; no missing
  assets.

## 11. Test-service readiness

- `APP_ENV=testing`, `DB_DATABASE=cmms_test`, `DB_USERNAME=cmms_test`,
  `DB_PASSWORD_FILE=/run/secrets/cmms_test_password`; only the test secret is
  mounted.
- PHP 8.4.28 CLI; `vendor/bin/phpunit` present; bootstrap guards present; test
  identity cannot connect to `cmms`.
- The test suite was not run; the 306-test/1425-assertion baseline is not claimed
  to validate this packaging. That remains Phase 10C.3.

## 12. Preservation

- Original failed `cmms10c2-db-1` remains `exited` (id `0c496b92c1ea…`), volume,
  network and clone at `4673e47…` preserved; never restarted or modified.
- Both operational fingerprint pairs exact; DB IDs `acc9da5575d2` /
  `7bbf69a56310`; volumes unchanged; both apps `cmms_app`; 17/16 migrations,
  6/5 audits, SP-001 `10.00`, 0 invalid; four containers healthy; `/up` 200 on
  8081 and 8080; deployment HEAD/status hash/14 entries unchanged; development
  HEAD and `origin/main` unchanged.

## 13. Remaining limitations

- Full regression (306/1425 baseline), focused UserSeeder suite, browser and
  application workflow acceptance remain for 10C.3.
- TC19 is not passed by this installation alone.
- Historical backup encryption and off-device storage remain outstanding.
