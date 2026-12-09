# Phase 10C.2A — Portable Installation Foundation Completion Report

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.2A — Portable Compose, credentials, environment templates and PostgreSQL provisioning configuration
**Date:** 9 December 2026

**Verdict:** **PASS** for the installation foundation, with runtime database
initialization still pending 10C.2C. The tracked repository no longer depends on
the external development Compose directory for a fresh installation. No
operational environment was touched. No commit or push was made.

## 1. Objective and scope

Make the tracked repository capable of provisioning a secure, portable Docker
installation. This phase implements the foundation only: Compose portability,
credential generation, environment contracts and PostgreSQL provisioning
configuration. It does not run the fresh installation, does not seed, and does
not perform application-level acceptance.

## 2. Portable Compose implementation

`compose.yaml` was rewritten to the hardened, portable design:

- All paths are relative (`.:/var/www/html`, `./docker/postgres/init`,
  `./docker/postgres/config`, `${CMMS_SECRETS_DIR:-./secrets}`). No `/home` or
  external directory reference.
- No top-level fixed project name and no `container_name`, so installations are
  scoped by `-p`/`COMPOSE_PROJECT_NAME` and can run in parallel.
- `app` binds only `127.0.0.1:${APP_PORT:-8080}:80`; `db` publishes no port.
- `db` uses `postgres:18-alpine`, `POSTGRES_PASSWORD_FILE`, `POSTGRES_TEST_DB`,
  `CMMS_PROVISION_TEST_DB=true`, `CMMS_POSTGRES_CONFIG_DIR`, a read-only config
  mount and a `pg_isready` health check.
- `app` depends on `db` being healthy and keeps the `/up` health check.
- Named volumes (`pgdata`, `vendor`, `assets`, `storage`, `bootstrap-cache`) are
  project-scoped automatically. The `assets` volume is retained here; frontend
  restructuring is deferred to 10C.2B.
- Docker secrets are declared with file-backed sources and mounted per service:
  `db` receives all four database secrets; `app` receives runtime, migration,
  test and demo credentials but **not** the administrator password.

## 3. Exact changed files

- `compose.yaml` — rewritten (portable, secrets-based).
- `.env.example` — portable project/port/admin variables, `*_FILE` credential
  contracts, `cmms_app` runtime identity, deprecated legacy seed password.
- `.gitignore` — ignores `secrets/*` except its `.gitignore`.
- `secrets/.gitignore` — new; keeps the directory, ignores generated files.
- `docker/entrypoint.sh` — resolves `DB_PASSWORD_FILE` and fails closed if set
  but unreadable.
- `scripts/install/generate-credentials.sh` — new executable credential
  generator.
- `scripts/install/README.md` — new install/migration/grants guide.
- `docs/phase-10c-progress.md` — new.
- `docs/phase-10c-2a-completion-report.md` — new (this file).
- `docs/decision-log.md` — additive ADR entries.
- Preserved: `docs/phase-10c-readiness-report.md`.

No business logic, migration, seeder, stock data or operational file was
modified.

## 4. Actual installation prerequisites

- Git
- Docker Engine
- Docker Compose v2
- A POSIX shell (`sh`; WSL or Git Bash on Windows)
- Network access for the first image pulls and dependency downloads

The host does **not** require PHP, Node.js, Composer, OpenSSL or PostgreSQL. This
is stated explicitly rather than claiming “only Git and Docker”.

## 5. Credential-generation design

`scripts/install/generate-credentials.sh`:

- Uses `postgres:18-alpine` (already required) for `od`/`/dev/urandom` and
  `base64`, so no host crypto tool is needed.
- Generates: PostgreSQL administrator password, runtime (`cmms_app`) password,
  migration (`cmms_migrator`) password, test (`cmms_test`) password, and one
  unique password per demo account (chief, tech1, tech2, viewer, inactive).
- Generates the Laravel `APP_KEY` (`base64:` + 32 random bytes) in `.env`.
- Creates `secrets/` at `0700`, every secret at `0600`, and `.env` at `0600`.
- Writes files atomically (temp + `mv`) and never prints values.
- Preserves any existing non-empty credential; refuses an existing empty file.
- Replaces `APP_KEY` only when empty/placeholder; keeps any other value.
- Produces only fixed status lines and a final `PASS`.

Credentials are delivered to containers as file-backed Docker secrets. The
runtime and migration passwords are read by `docker/entrypoint.sh` from
`DB_PASSWORD_FILE`/file secret and exported to the process environment of the
single command, so they never appear in `.env`, Compose config or argv.

## 6. Credential uniqueness and repeated-invocation results

Synthetic temporary installations under `/tmp/opencode` (removed afterwards):

| Check | Result |
|---|---|
| Second invocation preserves all secrets | PASS |
| Two independent installs differ on every secret | PASS |
| Directory `0700`, files `0600`, `.env` `0600` | PASS |
| Exactly one non-placeholder `APP_KEY` | PASS |
| Demo file: 5 lines, 5 unique values | PASS |
| Empty existing secret refused (non-zero exit) | PASS |
| No generated value in script output | PASS |

## 7. Secret permissions and readability findings

- Host files are `0600` inside a `0700` directory; `.gitignore` excludes them so
  they cannot be staged.
- Compose file-backed secrets are read-only mounts inside the container. The
  entry-point (running as root before dropping privileges) reads the required
  file and exports only the value the command needs; Apache workers inherit the
  already-resolved value. The `db` initialisation scripts read their secrets as
  root/postgres.
- Services receive only the secrets they need; the application container does
  not receive `postgres_admin_password`.
- Container-level readability is reasoned from the official entry-point and
  exec model; it is **not yet executed** and will be confirmed during 10C.2C.

## 8. PostgreSQL provisioning compatibility

The canonical scripts were inspected and **reused unchanged**:

- `docker/postgres/init/01-create-test-database.sh` and
  `02-provision-roles.sh` already expect `/run/secrets/{postgres_admin_password,
  cmms_app_password, cmms_migrator_password, cmms_test_password}`,
  `CMMS_PROVISION_TEST_DB`, and `/opt/cmms-postgres/config`; the new Compose file
  supplies exactly those. No database security logic was rewritten.
- `docker/postgres/provision-runtime-grants.sh` remains the post-migration step;
  `scripts/install/README.md` documents running it before normal use with
  `exec -T -u postgres db sh -s < docker/postgres/provision-runtime-grants.sh`.
- SCRAM-only, no `trust`, admin peer recovery, `cmms_owner` NOLOGIN, restricted
  `cmms_app`, separate migration and test identities, and no runtime access to
  `cmms_test` are preserved by the existing scripts.

## 9. Runtime/migration/test identity separation

- Administrator: `cmms` (superuser; peer recovery; password only via secret).
- Ownership: `cmms_owner` (NOLOGIN).
- Migration: `cmms_migrator` (member of `cmms_owner`, `SET ROLE`).
- Runtime: `cmms_app` (no memberships, restricted per-table grants, no
  `CREATE` on `public`, no access to `cmms_test`).
- Test: `cmms_test` / `cmms_test_owner`.

`.env.example` sets `DB_USERNAME=cmms_app`; migrations explicitly override to
`cmms_migrator` with its secret. The runtime never authenticates as the
administrator.

## 10. Project and resource isolation

No fixed container names; Compose defaults or `-p`/`COMPOSE_PROJECT_NAME` scope
containers, networks and named volumes per installation. Validation confirmed a
derived project-scoped network and resolved secret paths inside the project
directory. PostgreSQL has no published port. No operational mounts, env-file
reuse or external directory references.

## 11. Targeted validation results

- `sh -n` on the generator and `bash -n` on the entrypoint: PASS.
- Compose config parsed from a synthetic fixture (no operational project): PASS;
  `db` has no published ports; `app` is loopback-only; PostgreSQL 18 image;
  `POSTGRES_PASSWORD_FILE` set; `CMMS_PROVISION_TEST_DB=true`; config mount
  present; per-service secret scoping correct; no fixed container names;
  resolved secret paths inside the project.
- Portable paths: no `/home` references in tracked installation files: PASS.
- Git-ignore: `secrets/*` and `.env` ignored: PASS.
- Credential tests in §6: PASS.

Static validation is explicitly distinguished from actual PostgreSQL
initialization, which has not run.

## 12. Operational preservation

Read-only verification after the changes:

- Development complete `6cec5f8d…d33e5c` and auth-excluded `a3f0ca8e…8e3c453` —
  exact.
- Deployment complete `4256a40d…f0678c` and auth-excluded `9b6fbe4d…aa9917ebb` —
  exact.
- Dev: 17 migrations, stock 0, 6 audits, synthetic record 6 once, SP-001 10.00,
  5 triggers, 0 invalid constraints. Deploy: 16 migrations, 5 audits, 0
  synthetic, stock absent, SP-001 10.00, 5 triggers, 0 invalid constraints.
- DB containers `acc9da5575d2` / `7bbf69a56310`; volumes unchanged; both apps use
  `cmms_app`; four containers healthy; both `/up` 200.
- Deployment HEAD/status hash/14 entries unchanged; external Compose directory
  and deployment files untouched.

Accepted regression evidence (306 tests / 1425 assertions) is reused; the full
suite was not rerun for this configuration-only change.

## 13. Secret-containment results

A safe file-fed scan was run against all changed files using the reviewed
credential/key value set. No values are printed; the result is reported as a
fixed PASS/FAIL in the final response.

## 14. Remaining limitations and unverified behaviour

- No disposable stack was created, so PostgreSQL initialisation, role creation
  and container secret readability are not yet executed.
- Per-account demo seeding is not implemented yet; `CMMS_SEED_PASSWORD` remains a
  documented legacy fallback until 10C.2B. No existing user password or seed
  record was changed.
- The credential-safe test invocation and frontend asset refresh are 10C.2B.
- The fresh clone/install proof is 10C.2C; a successful clean installation is
  **not** claimed yet.

## 15. Phase 10C.2B readiness

Ready for 10C.2B: wire `UserSeeder` to `CMMS_DEMO_PASSWORDS_FILE` (independent
per-account passwords, legacy fallback, no hash overwrite), add the isolated
test invocation, and make frontend asset compilation reproducible. 10C.2C must
install from committed source, not untracked local changes.
