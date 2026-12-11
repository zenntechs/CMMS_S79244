# Phase 10C — Reproducible Clean Installation

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C — Clean-installation readiness and portable installation
**Date:** 9 December 2026
**Status:** 10C.1 accepted; 10C.2A accepted; 10C.2B accepted; 10C.2C-R1
corrective checkpoint `ae9d9969a9eedb2f0a1a0f5bae2873748d9e6c30` accepted. The
second 10C.2C fresh-clone installation **PASSED installation acceptance** and the
isolated `cmms10c2retry` environment is running. 10C.3A focused UserSeeder tests
**PASSED**, but the full suite **FAILED** with one order-dependent test failure
and 291 missing-`.env` warning classifications; that FAIL is accepted. 10C.3A-R1
corrected both defects and **PASSED targeted isolated verification**; the full
regression and TC19 remain pending. The normal application database and all
operational environments were preserved. The original failed `cmms10c2`
environment is preserved.

## Milestones

- 10C.1 — Clean-installation readiness audit — **complete, accepted**.
  See `docs/phase-10c-readiness-report.md`.
- 10C.2A — Portable Compose, environment templates, secure credential
  generation and PostgreSQL provisioning configuration — **implemented,
  statically verified and accepted**.
- 10C.2B — Independent demo credentials, least-privilege secret isolation,
  APP_KEY safety, reproducible frontend build, safe test invocation and full
  installation documentation — **implemented and statically verified**.
  See `docs/phase-10c-2b-completion-report.md`.
- 10C.2C — Fresh Git clone and isolated installation from an approved
  checkpoint — **FAILED (blocking defect); resources preserved for review**.
  See `docs/phase-10c-2c-completion-report.md`.
- 10C.2C-R1 — Correct PostgreSQL secret readability and provisioning readiness —
  **accepted; checkpoint `ae9d996…`**. See
  `docs/phase-10c-2c-r1-completion-report.md`.
- 10C.2C retry — Genuine fresh clone of the corrected checkpoint —
  **PASSED installation acceptance**; environment left running. See
  `docs/phase-10c-2c-retry-completion-report.md`.
- 10C.3A — Fresh-installation automated regression and test isolation —
  **FAIL: focused UserSeeder PASS; full suite 1 failure + warning noise**;
  source unchanged and environments preserved. See
  `docs/phase-10c-3a-completion-report.md`.
- 10C.3A-R1 — Automated-testing remediation — **PASS for targeted scope**;
  deterministic fixture and test-only `.env.testing`; zero failures/errors/test
  warnings in the disposable `cmms10c3r1` verification. See
  `docs/phase-10c-3a-r1-completion-report.md`.
- 10C.3B — Application/browser acceptance, full regression and final evidence —
  **not started; full suite rerun required after review**.

## 10C.2A result

The tracked repository can provision a secure, portable Docker installation
without the external development Compose directory:

- `compose.yaml` uses Docker secrets, `POSTGRES_PASSWORD_FILE`, a read-only
  PostgreSQL config mount, `CMMS_PROVISION_TEST_DB`, relative paths, a
  loopback-only configurable app port, and no fixed container names or database
  port publication. A unique project identity is supplied with
  `-p`/`COMPOSE_PROJECT_NAME`.
- `scripts/install/generate-credentials.sh` generates independent per-install
  PostgreSQL administrator, runtime, migration and test passwords plus one
  password per demo account, and the Laravel `APP_KEY`, using
  `postgres:18-alpine` for randomness. It keeps existing credentials on repeat
  runs, refuses empty/partial files, and prints no values.
- `.env.example` separates non-secret configuration from credentials via
  `*_FILE` contracts; runtime uses `cmms_app`, never the administrator.
- `.gitignore` and `secrets/.gitignore` prevent generated secrets from being
  staged.
- `docker/entrypoint.sh` resolves `DB_PASSWORD_FILE` at start-up, so runtime and
  migration credentials never appear in `.env`, Compose output or argv.

## 10C.2B result

- **Least-privilege secret scoping.** `app` now mounts only the runtime secret.
  `migrate`, `seed` and `test` are one-off `ops`-profile services with only the
  secret each operation needs. The administrator password is confined to `db`
  initialisation. `seed` receives migration plus demo credentials and explicitly
  disables the legacy fallback; `test` uses `cmms_test` and `APP_ENV=testing`.
- **APP_KEY safety.** The generator preserves valid keys, rejects malformed,
  undersized or inconsistent keys instead of rotating them, and allows empty
  initialisation only for a newly created `.env` or with
  `CMMS_ALLOW_APP_KEY_INIT=1`. No secret values are printed.
- **Independent demo seeding.** `UserSeeder` reads plaintext per-account
  passwords from `CMMS_DEMO_PASSWORDS_FILE` (`email<TAB>password`), validates the
  complete set before writing any record, rejects missing/duplicate/shared/
  pre-hashed/malformed entries, hashes with `Hash::make`, and never overwrites an
  existing password. Legacy shared seeding requires
  `CMMS_ALLOW_LEGACY_SEED_PASSWORD=true`.
- **Reproducible frontend.** Assets are built in the `Dockerfile` `node:22`
  stage with `npm ci` and `vite build`, then baked into the application image.
  There is no source bind mount, no `public/build` volume and no host Node.js
  requirement. `.dockerignore` excludes `public/build`, `node_modules`,
  `vendor`, `.env*` and `secrets`, so `COPY . .` cannot reintroduce stale assets
  or bake credentials into the image.
- **Safe test invocation.** A dedicated `test` Compose service runs the suite as
  `cmms_test` against `cmms_test` with `APP_ENV=testing` and reuses the existing
  bootstrap/`TestCase` safety gates.
- **Documentation.** `README.md` is now project-specific; `scripts/install/README.md`
  documents the same workflow in detail.

Existing operational installations were not modified: their external Compose
files, `.env` files, credentials, containers and volumes were not touched, and
their long-running application behaviour is unchanged. Re-seeding an existing
installation now additionally requires
`CMMS_ALLOW_LEGACY_SEED_PASSWORD=true`; this is a deliberate fail-closed change
and is documented in the installation guide.

## 10C.2C result — FAIL (blocking)

A genuine fresh clone at commit `4673e47…` built successfully and PostgreSQL
18.7 started from an empty volume, but `02-provision-roles.sh` could not read
the file-backed secrets (`Permission denied`). The Compose restart policy
restarted PostgreSQL, which then reported `healthy` without the required roles
or hardened `pg_hba.conf`. Migrations, grants, seeding, application startup and
tests were therefore not attempted. Both operational environments remained
unchanged. The isolated clone and database resources are preserved. Proposed
correction: a root-run `db` entrypoint that makes the mounted secrets readable
by the postgres init user plus a provisioning health check. Details are in
`docs/phase-10c-2c-completion-report.md`.

## 10C.2C-R1 result — PARTIAL (correction verified, not yet re-proven)

Root causes confirmed: host `0600` secrets owned by uid 1000 versus postgres uid
70 at init, plus a `pg_isready`-only health check masking the failed init.
Corrections: a root-run `db` wrapper stages secrets into a postgres-owned tmpfs
directory (uid/gid read from the image), `02-provision-roles.sh` consumes
`CMMS_INIT_SECRETS_DIR` and writes a completion marker, and a provisioning-aware
health check verifies roles, memberships, non-superuser runtime, SCRAM and the
absence of trust rules or HBA parse errors. Isolated `cmms10c2r1` proved
successful init (exit 0), restart persistence and no credential regeneration;
`cmms10c2r1fail` proved a controlled provisioning failure fails closed with no
marker. App/migrate/seed/test secret scoping was checked via the built image and
static inspection. Operational fingerprints were exact. Both fixtures were
removed; the failed `cmms10c2` environment is preserved. No commit or push.
Details are in `docs/phase-10c-2c-r1-completion-report.md`.

## 10C.2C retry result — PASS (installation acceptance)

A genuine clone of `ae9d996…` installed end to end: credentials generated,
image built, PostgreSQL 18.7 provisioned from an empty volume with
provisioning-aware readiness (restarts 0), migration identity applied 17
migrations, runtime grants applied, seed created the expected dataset, and the
normal app started as `cmms_app` with `APP_DEBUG=false`. `/up` and `/login`
returned 200; the `cmms10c2retry_session` cookie is set; the manifest and all
referenced assets returned 200; the app binds only to `127.0.0.1:8082`. Negative
permission checks passed, the stock ledger is empty, SP-001 is `10.00` and no
synthetic audit exists. The test service is correctly configured but its suite
was not run. Operational fingerprints were exact; the original failed `cmms10c2`
environment remains stopped and preserved. Details are in
`docs/phase-10c-2c-retry-completion-report.md`.

## Verification performed

- Shell syntax, PHP syntax and Pint; Compose configuration parsed from a
  synthetic fixture with per-service secret scoping checks.
- Credential generator: new-install key generation, repeat preservation,
  malformed/empty refusal, explicit opt-in, raw-key preservation, secret
  preservation and no output leakage.
- Frontend: isolated `node:22` `npm ci && npm run build` produced a manifest
  (9 entries) from a temporary copy of the source.
- Git-ignore, portable-path and no-DB-port checks.
- Focused seeder tests were authored; database-dependent execution is pending an
  approved isolated environment (10C.2C).

## 10C.3A result — FAIL (focused PASS, full suite not green)

The committed test service ran against `cmms_test` in `cmms10c2retry` and could
not reach `cmms`. Focused `UserSeederTest` passed (11 tests, 37 assertions, 0
failures). The full suite reported 315 tests / 1447 assertions: 1 failed, 291
warnings and 23 passed (93.19 s). Every application-booting test is classified as
a warning because the image has no `.env` and Dotenv emits
`file_get_contents(/var/www/html/.env)`. The failure is
`Phase9A4UiTest::test_spare_movement_report_shows_signed_quantities_and_recorded_balance`:
creating a work order for `MaintenancePlan::firstOrFail()` hit the
`one_active_work_order_per_plan` constraint because the seeded plan already had an
active work order. The same test and class pass in isolation, identifying an
order-dependent fixture, not an application regression. No source was changed.
The normal `cmms` fingerprints and seed counts were identical before and after;
operational and failed environments were preserved. Details are in
`docs/phase-10c-3a-completion-report.md`.

## 10C.3A-R1 result — PASS (targeted correction, full suite still pending)

Root causes were confirmed as an absent `APP_ENV=testing` environment file and a
non-deterministic `MaintenancePlan::firstOrFail()` fixture. Added a tracked
test-only `.env.testing` containing only `APP_ENV=testing`, and replaced the
arbitrary plan selection with a factory-created plan. A disposable
`cmms10c3r1` environment verified the corrections: UserSeeder 11 tests / 37
assertions, the previously failing method 1 / 7, the complete `Phase9A4UiTest`
12 / 102, and three random-order class runs each 12 / 102 — all passed with zero
failures, errors or PHPUnit warnings. The `one_active_work_order_per_plan` index
remains active, the test identity could not reach `cmms`, and only `cmms_test`
was exercised. `cmms10c2retry`, the failed `cmms10c2` install and both
operational environments were preserved exactly. The full regression suite was
intentionally not rerun. Details are in
`docs/phase-10c-3a-r1-completion-report.md`.

## Remaining limitations

- The 10C.2C isolated stack was created but PostgreSQL role provisioning
  failed, so migrations, grants, seeding, application startup and focused/full
  tests are unexecuted. The failed resources are preserved for review.
- 10C.2C-R1 corrected secret staging and provisioning readiness and proved them
  in an isolated PostgreSQL-only fixture.
- The 10C.2C retry now passes installation acceptance in `cmms10c2retry`.
- 10C.3A exposed a test-service warning classification (missing `.env`) and an
  order-dependent `Phase9A4UiTest` fixture; 10C.3A-R1 corrected both and verified
  them in isolation, but the full suite has not yet been rerun.
- Full regression, browser/workflow acceptance, remediation evidence and TC19
  remain pending.
- Frontend visual acceptance of the baked assets is pending.

## Carried-forward items

- 10C.3B: review the 10C.3A-R1 corrective checkpoint, rerun the full regression
  suite in a fresh isolated environment, then browser/workflow acceptance and
  the TC19 decision.
- Historical Snapshot encryption and off-device backup storage (housekeeping).
- Phase 11 HTTPS/Secure cookies/HSTS/proxy, CSP tightening and deployment
  release alignment.
- Decision on the pre-existing deployment `cmms_test` database under separate
  approval.
