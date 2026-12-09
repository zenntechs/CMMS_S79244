# Phase 10C.1 — Clean-Installation Readiness Report

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.1 — Clean-installation readiness audit
**Date:** 9 December 2026
**Type:** Read-only audit and implementation plan. No source, configuration, database or resource was modified.

**Parent state:** development `507044ed878bfad2feb4401b9a35eb7550949036`
(`origin/main` identical); deployment `639af0647b3430c3c606f6941f37d3cbcba85600`
with status hash `1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18`
and 14 working-tree entries preserved.

## 1. Readiness verdict

**PARTIAL — ready to implement fixes; not yet ready to perform a clean install.**

The application itself is complete and reproducible in principle: Dockerfile,
Compose, migrations, seeders, tests and frontend build all exist and work in the
operational environments. The **tracked repository is not yet self-contained**:
the working stack depends on an external untracked Compose directory and secret
files, the tracked `compose.yaml` cannot drive the current role-provisioning
scripts, the README has no project install guide, and there is no
credential-generation workflow. These are packaging/documentation gaps, not
application defects. Phase 10C.2 is required before a genuine fresh-clone
installation can succeed.

## 2. Confirmed blocking issues

1. **Tracked `compose.yaml` is incompatible with
   `docker/postgres/init/02-provision-roles.sh`.** The script requires the Docker
   secrets `postgres_admin_password`, `cmms_app_password`,
   `cmms_migrator_password` (and `cmms_test_password` when
   `CMMS_PROVISION_TEST_DB=true`), a mounted `docker/postgres/config` directory
   and `CMMS_PROVISION_TEST_DB=true`. The tracked Compose file provides none of
   these; it uses a plaintext `POSTGRES_PASSWORD` and `DB_USERNAME=cmms`. A fresh
   `docker compose up` would fail or fall back to an unprovisioned superuser.
2. **The operational development stack lives in the external directory
   `/home/zensworth/laravel/dev-CMMS_S79244`** (its own `docker-compose.yaml`,
   `.env.app`, and `CMMS_SECRETS_DIR` files). None of this is tracked. A fresh
   clone cannot reproduce the running environment.
3. **`README.md` is the default Laravel readme.** TC19 requires "follow README in
   a clean environment"; there are no project prerequisites, install, seed, test
   or troubleshooting instructions.
4. **No installation-time credential/APP_KEY generation.** `.env.example` ships
   an empty `APP_KEY` and obvious placeholder values for the database and seed
   passwords; no script creates the four database secrets or a unique
   `APP_KEY`.
5. **Test-database authentication is not reproducibly documented.** The runtime
   role `cmms_app` has no `CONNECT` on `cmms_test` (verified live: `permission
   denied for database "cmms_test"`). The suite must run as the `cmms_test` role,
   but no tracked/documented command supplies those credentials, so the accepted
   306/1425 run used an undocumented invocation.
6. **Demo accounts share one password.** `UserSeeder` hashes a single
   `CMMS_SEED_PASSWORD` for all five accounts, contrary to the target of
   independent per-account, per-installation credentials.

## 3. Optional improvements

- Remove the `assets` named volume and build `public/build` on the host as the
  invoking user, eliminating both stale-asset risk and root-owned artifacts
  (see §8). This is strongly recommended but the image-built path still works for
  a first `up` on a brand-new project.
- Add a convenience `scripts/install/doctor.sh` preflight (Docker/Compose
  versions, port availability, file modes) — nice-to-have.
- Add `COMPOSE_PROJECT_NAME` to `.env.example` so project naming is explicit.
- Add a `make`/`composer` alias for the documented install sequence.

## 4. Proposed files to create or modify during Phase 10C.2

Create:

- `compose.yaml` (rewrite tracked file to the portable, secrets-based version).
- `.env.example` (add `DB_TEST_USERNAME`, `DB_TEST_PASSWORD`,
  `CMMS_DEMO_PASSWORDS_FILE`, `COMPOSE_PROJECT_NAME`; clarify placeholders).
- `scripts/install/generate-credentials.sh` (POSIX `sh`, `umask 077`).
- `scripts/install/build-assets.sh` (node:22 one-off container, host UID).
- `scripts/install/README.md` (or fold into the main README; no new base folder —
  `scripts/` already exists).
- `secrets/.gitignore` (ignore generated files; keep the directory).

Modify:

- `README.md` — replace default Laravel content with project install/run/test
  guide (TC19).
- `database/seeders/UserSeeder.php` — per-account password source with backward
  compatibility.
- `config/cmms.php` — add `demo_passwords_file` (keep `seed_password`).
- `tests/bootstrap.php` — force test connection identity from `DB_TEST_*` when
  present.
- `.gitignore` — ignore `secrets/*` (except `.gitignore`) and any generated
  credential files.
- `tests/Feature/UserSeederTest.php` — cover per-account passwords and fallback.

No new top-level base folder is introduced; `scripts/` and `secrets/` sit within
existing conventions (`secrets/` is a protected, Git-ignored data directory, not a
code module).

## 5. Secure installation architecture

Prerequisites: **Git**, **Docker Engine**, **Docker Compose v2** only. No host
PHP, Node, Composer or PostgreSQL is required; all builds happen in containers.

Sequence (`scripts/install/install.sh`, idempotent):

1. Copy `.env.example` → `.env` if absent (`0600`).
2. `scripts/install/generate-credentials.sh`:
   - create `secrets/` at `0700` if absent; each file at `0600`;
   - generate `postgres_admin_password`, `cmms_app_password`,
     `cmms_migrator_password`, `cmms_test_password` with
     `openssl rand -base64 32` (fallback `/dev/urandom` + `base64`), no overwrite;
   - generate `secrets/demo-credentials.txt` with one `email<TAB>password` line
     per demo account (unique random password each);
   - never echo values; never pass them on a command line.
3. Write non-secret values into `.env` (DB names, `DB_USERNAME=cmms_app`,
   `DB_TEST_USERNAME=cmms_test`, `CMMS_DEMO_PASSWORDS_FILE`) and generate
   `APP_KEY` without printing it (`docker compose run --rm app php artisan
   key:generate`).
4. `docker compose up -d --build` (project name from `COMPOSE_PROJECT_NAME` or
   `-p`).
5. `scripts/install/build-assets.sh` (see §8).
6. Provision/migrate as the migrator role: `docker compose exec -T app php artisan
   migrate --force`.
7. Seed: `docker compose exec -T app php artisan db:seed --force`.
8. Print the health URL and the **path** to `secrets/demo-credentials.txt` only.

Portability: all paths relative (`./secrets/...`, `./docker/postgres/config`),
no absolute host paths. PostgreSQL has **no published port**. App binds only
`127.0.0.1:<port>:80`.

## 6. Credential-generation design

- **Independence:** APP_KEY, four database passwords and five demo passwords are
  generated per installation; nothing is reused from another environment.
- **Storage:** `secrets/` (`0700`) with `0600` files; Git-ignored. This mirrors the
  already-proven operational pattern (`CMMS_SECRETS_DIR` + Docker secrets) and
  avoids plaintext secrets in `compose.yaml` or the environment.
- **Transport:** Compose `secrets: file:` mounts them as `/run/secrets/*`;
  `02-provision-roles.sh` already reads exactly those names. No password appears
  in `docker compose config`, process args or logs.
- **Retrieval:** a documented local command that the installer runs explicitly
  (`cat secrets/demo-credentials.txt` or `scripts/install/show-demo-credentials.sh`).
  Values are never printed by install/seed scripts or CI.
- **Per-account demo passwords:** `UserSeeder` reads
  `CMMS_DEMO_PASSWORDS_FILE`; each line maps an email to its own password and is
  hashed independently. **Backward compatibility:** if the file variable is
  absent, the seeder falls back to the existing `CMMS_SEED_PASSWORD` behaviour, so
  existing installations are unaffected. Re-seeding still never overwrites an
  existing hash. Only emails (never passwords) may be logged.
- **Rotation:** not performed in this phase; no operational credential changes.

## 7. PostgreSQL provisioning design

- Keep the existing hardened model unchanged: `postgres:18-alpine`; SCRAM only;
  no `trust`; `pg_hba` peer map gives administrative local recovery to `cmms`;
  runtime `cmms_app` restricted; separate `cmms_migrator` and `cmms_test` roles.
- Tracked Compose adds: `POSTGRES_PASSWORD_FILE`, the `secrets:` block, a
  read-only `./docker/postgres/config:/opt/cmms-postgres/config` mount with
  `CMMS_POSTGRES_CONFIG_DIR`, and `CMMS_PROVISION_TEST_DB=true`.
- `01-create-test-database.sh` creates `cmms_test`; `02-provision-roles.sh`
  creates/owner-maps `cmms_owner`, `cmms_migrator`, `cmms_app`, `cmms_test_owner`,
  `cmms_test`, applies database/schema ownership and ACLs, installs
  `pg_hba`/`pg_ident` and reloads via SCRAM.
- `provision-runtime-grants.sh` runs once after migrations (documented step) to
  assign object ownership and the per-table runtime matrix.
- Database port stays unpublished; only the app port is bound to loopback.

## 8. Frontend build solution

Problem: the image's `assets` stage produces `public/build`, but Compose overlays
a named `assets` volume at that path. First creation seeds the volume from the
image (works once); subsequent rebuilds keep the stale volume, and legacy host
`public/build` is root-owned.

Recommended (minimal, reproducible):

- Remove the `assets` named volume from `compose.yaml` so `/var/www/html/public/build`
  resolves through the project bind mount to the host directory.
- Add `scripts/install/build-assets.sh` that runs a one-off `node:22` container
  as the invoking user (`--user "$(id -u):$(id -g)"`) with a cached
  `node_modules` volume, executing `npm ci --ignore-scripts && npm run build`.
  Output lands in host `public/build` owned by the invoking user — no `chmod 777`,
  no root-owned artifacts.
- Refresh is simply rerunning the script; no dependency on another installation's
  prebuilt assets. The production image still builds assets in its `assets` stage.
- `vite.config.js` inputs (`resources/css/app.css`, `resources/js/app.js`) and
  Tailwind v4 plugin are tracked, so the build is self-contained.

## 9. Seed-data and SP-001 findings

Seed compliance against the assignment (verified from seeders):

| Requirement | Expected | Seeded | Status |
|---|---|---|---|
| Vessel | 1 | 1 | pass |
| Assets across ≥3 systems | 10 / ≥3 | 10 / 7 subsystems | pass |
| Plans | 8 | 8 (3 calendar, 3 hours, 2 dual) | pass |
| Work orders | 6 suitable states | 6 (Open, InProgress, 2 Submitted, 2 Closed) | pass |
| Spare items | 6 | 6 (incl. below reorder and shortage cases) | pass |
| Roles | Chief, Technician, Viewer | present; accounts 4 active + 1 inactive | pass |

**SP-001 accounting:** `SpareItemSeeder` sets `qty = 10.00`; `SpareMovementSeeder`
records one issue `-2.00` with `balance_after = 10.00`, and the audit event records
`before = 12.00`, `after = 10.00`. This is internally consistent with an implied
opening balance of 12.00 minus an issue of 2.00 = 10.00, matching the accepted
operational balance. The only limitation is that SP-001 has no explicit opening
**receipt** movement (unlike SP-002–005). **No correction, additional deduction
or stock-history change is required or proposed.** This is a documented
seed-history limitation only.

## 10. Exact proposed isolated installation resources (not created yet)

- Directory: `/home/zensworth/laravel/clean-install/CMMS_S79244-10c2`
  (outside both operational repositories).
- Docker Compose project name: `cmms10c2`.
- Containers: `cmms10c2-app-1`, `cmms10c2-db-1`.
- Network: `cmms10c2_default`.
- Volumes: `cmms10c2_pgdata` (empty at start), `cmms10c2_vendor`,
  `cmms10c2_storage`, `cmms10c2_bootstrap-cache`; asset build uses a disposable
  `node_modules` volume. No operational volume mounts.
- Localhost port: `8082` (verified free; 8080/8081 in use by operations).
- Credentials: independently generated per §6; separate `cmms` and `cmms_test`
  databases; no operational `.env`/secret reuse; no backup restoration; no
  Cloudflare Tunnel or public exposure.

## 11. Recommended implementation order

- **10C.2A** — Portable Compose rewrite, `.env.example` additions, Git-ignored
  `secrets/`, `generate-credentials.sh`, test-identity wiring, PostgreSQL
  provisioning parity. (Confirmed as a correct, self-contained stage.)
- **10C.2B** — Per-account demo seeding with backward compatibility, frontend
  build script + `assets` volume removal, documented install/test commands,
  project README, `UserSeederTest` update. (Confirmed; keep test invocation here.)
- **10C.2C** — Commit the approved 10C.2 changes, then perform a **fresh Git
  clone from that committed checkpoint** into the isolated directory and install
  from committed source only (no untracked local fixes, no copied operational
  config). (Confirmed.)

Adjustment: the fresh clone in 10C.2C must come from a pushed/committed candidate
checkpoint. If push is not authorised at that point, clone from a local commit
(`git clone file:///…/dev/CMMS_S79244`) of the committed candidate, but the
default is `origin/main`. **10C.3** then performs application-level acceptance,
full regression, documentation of evidence and disposable-resource cleanup. The
proposed division is retained with this clarification.

## 12. Acceptance matrix (10C.2 / 10C.3)

| # | Criterion | Method | Phase |
|---|---|---|---|
| 1 | Lecturer requirements / TC19 traceable | Check against requirements-analysis FR-56/FR-62 and TC19 | 10C.2 |
| 2 | Fresh Git clone from approved checkpoint | `git clone` + `git rev-parse` match | 10C.2C |
| 3 | Documented prerequisites only (Git, Docker, Compose v2) | Follow README on clean dir | 10C.2C |
| 4 | Dependencies install inside containers | `composer install`, `npm ci` in build | 10C.2C |
| 5 | Frontend compiles and is served | `npm run build`; assets load in browser | 10C.2C |
| 6 | Secure credential generation | `secrets/` 0700/0600; unique values; no echo | 10C.2A/C |
| 7 | PostgreSQL init, roles, SCRAM, peer admin | role/ACL/`pg_hba` inspection; zero trust | 10C.2C |
| 8 | Migrations + seeders succeed | 17 migrations; seed counts below | 10C.2C |
| 9 | Seed counts & integrity | 1 vessel, 10 assets, 8 plans, 6 WOs, 6 spares, 5 users; SP-001 10.00; 5 triggers; 0 invalid constraints | 10C.2C |
| 10 | Health endpoint | `GET /up` → 200 | 10C.2C |
| 11 | Active demo logins + inactive rejection | Login all active accounts; `inactive@cmms.test` denied | 10C.3 |
| 12 | RBAC server-side | Viewer/Technician denied privileged endpoints | 10C.3 |
| 13 | Core workflows | Plan scheduling, meter reading, WO lifecycle, spare receipt/issue | 10C.3 |
| 14 | Dashboard, reports, CSV, audit | UI + export + audit views | 10C.3 |
| 15 | Full regression on isolated `cmms_test` | `php artisan test --compact`; baseline 306/1425 | 10C.3 |
| 16 | Dependency security audits | `composer audit --locked`; `npm audit --omit=dev` | 10C.3 |
| 17 | No unexpected browser/app errors | Browser logs clean | 10C.3 |
| 18 | Safe cleanup | Remove `cmms10c2` containers/volumes/network + clone; preserve originals | 10C.3 |

The 306/1425 baseline is the reference, not a substitute for fresh-install
verification.

## 13. Operational preservation results

Targeted read-only checks (reused from the accepted baseline; no mutation):

- Development complete `6cec5f8d…d33e5c` and auth-excluded `a3f0ca8e…8e3c453` —
  **exact**.
- Deployment complete `4256a40d…f0678c` and auth-excluded `9b6fbe4d…aa9917ebb` —
  **exact**.
- Dev: 17 migrations, stock 0, 6 audits, synthetic record 6 once, SP-001 10.00,
  5 triggers, 0 invalid constraints. Deploy: 16 migrations, 5 audits, 0 synthetic,
  stock absent, SP-001 10.00, 5 triggers, 0 invalid constraints.
- DB containers `acc9da5575d2` / `7bbf69a56310`; volumes unchanged; both apps use
  `cmms_app`; both `/up` return 200; all four containers healthy.
- Deployment HEAD/status hash/14 entries unchanged. Development tree clean.

## 14. Changed files and secret-containment scan

Changed files: **`docs/phase-10c-readiness-report.md` only** (new). No source,
configuration, database or resource was modified.

Secret-containment scan: the new report is scanned against the reviewed
credential/key value set using the file-fed mechanism; results are reported as
fixed PASS/FAIL with no values printed.

## 15. Phase 10C.2 readiness

**Ready to implement the fixes in §4/§5–§8.** Not yet ready to execute a
successful fresh installation, because the tracked repository remains
dependent on the external Compose directory and lacks the installer, README and
credential workflow. Once 10C.2A/10C.2B are committed and 10C.2C clones from that
committed checkpoint, the acceptance matrix in §12 becomes executable. No
operational credential, database or resource was changed; no commit or push was
performed.
