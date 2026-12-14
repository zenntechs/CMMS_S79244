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
corrected both defects and **PASSED targeted isolated verification**. The
corrected checkpoint `f2ea20bdd9937992bf94e495fb03bfcd485475e2` then **PASSED the
complete regression twice** (normal and fixed-seed random order) in a disposable
fresh clone. 10C.3B browser/workflow acceptance **FAILED on plan scheduling**:
plan activation and deactivation return HTTP 500 because the controller captures
an undefined request variable. All other exercised auth, RBAC, workflow,
reporting, audit and visual checks passed. **TC19 is not recommended.** 10C.3B-R1
then investigated the credential findings: one isolated demo password had
entered the execution transcript, so all five isolated demo passwords were
rotated, old credentials were rejected, browser workflow data was preserved and
operational credentials were untouched. 10C.3B-R2 then corrected the plan
activation/deactivation controller defect and **PASSED targeted isolated
verification**: 36 tests / 177 assertions across the new activation coverage and
the relevant authorization, maintenance-plan and audit suites, with zero
failures, errors or warnings. Full regression and browser acceptance remain
deferred. 10C.3B-R3 then resolved all 19 Composer runtime advisories with a
minimal six-package lockfile update and **PASSED** validation, zero-advisory
complete and production audits, npm production audit, image build, PHP 8.4
platform checks and 52 focused compatibility tests (258 assertions). Operational
and retry environments were preserved exactly. The normal application database
and all operational environments were preserved. The original failed `cmms10c2`
environment is preserved. 10C.3C.1 then created the genuine GitHub clone
`cmms10c3accept` at the combined checkpoint `6d05b74…` and **PASSED final
installation and complete regression**: 321 tests / 1511 assertions in normal
order and again with fixed random seed 424242, with zero failures, errors,
warnings or skips. Fresh seed, PostgreSQL security, dependency audits, frontend
assets and all preservation fingerprints passed. Browser acceptance and TC19
remain pending.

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
- 10C.3A retry — Corrected full regression on `f2ea20b…` in the disposable
  `cmms10c3verify` clone — **PASS: 315 tests / 1454 assertions**, normal and
  fixed-seed random order, zero failures/errors/warnings. See
  `docs/phase-10c-3a-retry-completion-report.md`.
- 10C.3B — Application/browser acceptance and final TC19 evidence —
  **FAIL: plan activation/deactivation HTTP 500**; all other exercised
  browser/RBAC/workflow/report/audit/visual checks passed. See
  `docs/phase-10c-3b-completion-report.md`.
- 10C.3B-R1 — Credential containment investigation — **PASS**. One isolated
  demo password was confirmed in the transcript and rotated along with all five
  demo passwords; old credentials rejected, workflow data preserved, no
  operational involvement. See
  `docs/phase-10c-3b-r1-completion-report.md`.
- 10C.3B-R2 — Plan activation/deactivation correction — **PASS for targeted
  scope**. Minimal `Request` injection restores both actions; 36 tests / 177
  assertions passed in disposable `cmms10c3br2`, Pint passed, operational and
  retry environments were preserved unchanged. See
  `docs/phase-10c-3b-r2-completion-report.md`.
- 10C.3B-R3 — Targeted dependency security remediation — **PASS for R3
  scope**. Six minimal runtime package updates clear all 19 Composer
  advisories; complete and production audits and the npm production audit
  report zero; image build and 52 focused tests / 258 assertions pass.
  See `docs/phase-10c-3b-r3-completion-report.md`.
- 10C.3C.1 — Genuine final clean installation and complete regression on
  `6d05b74…` — **PASS: 321 tests / 1511 assertions** in both normal and
  fixed-seed random order; fresh seed, security, audits, frontend and
  preservation checks passed. Browser acceptance and TC19 remain pending. See
  `docs/phase-10c-3c-1-completion-report.md`.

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

## 10C.3A retry result — PASS (corrected full regression)

The corrected checkpoint `f2ea20bdd9937992bf94e495fb03bfcd485475e2` was cloned
from GitHub into the disposable `cmms10c3verify` project and tested with the
committed test service. Focused `UserSeederTest` passed (11 tests / 37
assertions) and the previously failing spare-movement method passed (1 / 7).
The first complete suite passed **315 tests / 1454 assertions** in 117.10 s,
exit 0, zero failures, errors, warnings or skips. A second complete suite with
fixed random seed **424242** also passed **315 / 1454** in 108.57 s, exit 0.
The normal disposable `cmms` database stayed at zero application tables; only
`cmms_test` was exercised. All operational, retry-install and failed-install
resources remained preserved. Details are in
`docs/phase-10c-3a-retry-completion-report.md`.

## 10C.3B result — FAIL (plan scheduling), all other browser checks pass

The retry clone was aligned from `ae9d996…` to `f2ea20b…`, the app image was
rebuilt, and only the app container was recreated; the database container and
volume were preserved. Pre-alignment and post-realignment fingerprints matched
the accepted installation exactly.

All four active demo accounts authenticated and the inactive account was
rejected. Technician and Viewer RBAC probes returned 403 for asset, plan,
work-order, spare and user-administration create routes. Assigned/unassigned
work-order scoping was correct. Meter reading, work-order creation, the complete
open → in-progress → submitted → closed lifecycle, spare receipt, spare issue,
all report pages, CSV export, and audit list/detail passed.

Plan creation succeeded, but activating the new plan and deactivating a seeded
active plan both returned HTTP 500. Laravel logs `Undefined variable $request`
from the transaction closures in `PlanActivationController`; the closures
capture a request object that neither action receives. No activation or
deactivation audit event was written and the transactions rolled back. The
committed regression exercises these routes only as non-Chief users asserting
403, so the success path is untested. This blocks acceptance criterion 13 and
produces two unexpected 500s against criterion 17.

Browser acceptance legitimately changed the retry database: complete fingerprint
`79333e45…d25e2`, auth-excluded `8d589f7f…be989`, 9 plans, 7 work orders, 13
audits, 17 readings, 13 movements, SP-001 `12.00` and SP-002 `6.00`. The changes
are documented, not restored. Composer audit reports 19 advisories (16 medium, 3
low, none high/critical) affecting four packages; `npm audit --omit=dev` reports
zero. No dependency was upgraded. Operational fingerprints, deployment
HEAD/status hash/14 entries, container/volume IDs, health endpoints, the failed
install and the zero-residual check all remained exact. Details are in
`docs/phase-10c-3b-completion-report.md`.

## 10C.3B-R1 result — PASS (credential containment)

The apparent credential-like transcript output was a valid isolated
`cmms10c2retry` demo password, not a hash or token; it did not match database
secrets, `APP_KEY`, user password hashes, remember tokens or any operational
credential. Playwright had navigated to the credential file, so plaintext
exposure could not be excluded; the `.playwright-mcp` snapshots and the
temporary `retry-login.html` had already been deleted at the end of 10C.3B and
were unavailable for retrospective inspection.

All five isolated demo passwords were rotated with a reviewed file-fed script
(no Tinker, no printed values). Hash verification rejected 5/5 old passwords
and accepted 5/5 new ones; HTTP login accepted all four active accounts and
rejected the inactive account; the previously exposed value was rejected. The
protected file was replaced atomically at mode `600`; all sessions and remember
tokens were invalidated. Identity, role, active flag and created timestamps were
preserved. Only authentication columns changed: the auth-excluded fingerprint
stayed `8d589f7f…be989`, while the complete fingerprint moved to
`060c612c…a756b5`. The 9 plans, 7 work orders, 13 audits, 17 readings, 13
movements, 2 stock requests, 23 work-order events, 3 baselines, SP-001 `12.00`
and SP-002 `6.00` were unchanged.

A broader scan of 16 isolated credential values found zero exact matches in
retained docs, both evidence directories and the Playwright profile. The old
demo password remains in historical transcript/shell-capture storage (3
occurrences) but is no longer valid; no forensic erasure is claimed. Operational
fingerprints, IDs, SP-001 `10.00`, health endpoints, deployment HEAD/status
hash/14 entries, development HEAD and the stopped failed installation were all
exact. Details are in `docs/phase-10c-3b-r1-completion-report.md`.

## 10C.3B-R2 result — PASS (targeted correction)

The defect was a missing `Request` on both `PlanActivationController` actions
combined with `use ($request)` closures, which raised `Undefined variable
$request`. The fix adds `Illuminate\Http\Request` and injects it into `store()`
and `destroy()` only; authorization, prerequisite checks, transactions, audit
payloads, redirects, messages and all other behaviour are unchanged.

New `tests/Feature/MaintenancePlanActivationTest.php` coverage uses factory
records only and asserts successful activation and deactivation, persisted
state, exactly one audit event per transition with actor/entity/before/after/
reason, `403` for Technician and Viewer with no state or audit change, missing
prerequisite rejection for calendar/hours/dual plans, no work-order creation or
baseline mutation, and consistent state across repeated requests.

The disposable `cmms10c3br2` snapshot received synthetic credentials, a fresh
volume, no published host port and only the `db` and one-off `test` services.
The test identity connected to `cmms_test` and was **DENIED** access to `cmms`.
Results: 6 new tests / 57 assertions; `Phase3AccessTest` 10 / 39;
`MaintenancePlanDueStatusTest` 7 / 45; `AuditLogTest` 13 / 36 — **36 tests / 177
assertions, zero failures, errors, warnings or skips**. `pint --test` on the two
changed PHP files passed. The full 315-test suite and browser acceptance were
not run.

The preserved `cmms10c2retry` environment kept its exact R1 complete and
auth-excluded fingerprints, counts, stock levels, container/volume identity and
health. The development and deployment databases kept their exact fingerprints,
SP-001 `10.00`, IDs and health; deployment HEAD/status hash and 14 entries were
unchanged. A 30-pattern file-fed scan of disposable secrets, demo credentials,
`APP_KEY` and current password hashes found no match in the changed files or
retained R2 evidence. R2 disposable resources were then removed; only the R2
directory and evidence were deleted. Details are in
`docs/phase-10c-3b-r2-completion-report.md`.

## 10C.3B-R3 result — PASS (targeted dependency remediation)

Fresh `composer audit --locked` reproduced the accepted 19 advisories (16
medium, 3 low) across `laravel/framework` `v13.44.1`, `guzzlehttp/guzzle`
`8.5.2`, `league/commonmark` `2.10.7` and `nesbot/carbon` `3.15.1`; all are
runtime dependencies. A plain `--with-dependencies` resolution would have moved
29 unrelated Symfony/polyfill packages, so the approved minimum was applied:

- `laravel/framework` `v13.44.1` → `v13.46.0`
- `guzzlehttp/guzzle` `8.5.2` → `8.6.4`
- `guzzlehttp/promises` `3.1.0` → `3.2.0`
- `guzzlehttp/psr7` `3.5.0` → `3.6.1`
- `league/commonmark` `2.10.7` → `2.10.9`
- `nesbot/carbon` `3.15.1` → `3.15.2`

The resolution used explicit minimum versions, `--with-dependencies
--minimal-changes` and `--no-install`; it produced exactly six updates, zero
installs and zero removals. `composer.json` and its content hash are unchanged;
the package count remains 115 with no additions or removals.

`composer validate` passes. Complete and production (`--no-dev`) audits both
report zero advisories. `npm audit --omit=dev` reports zero vulnerabilities. The
development image built successfully with the committed Dockerfile and updated
lockfile; the actual container runs PHP 8.4.28, passes the Composer autoload
platform check and has all required extensions.

Disposable `cmms10c3br3` received synthetic credentials, a fresh volume, no
published host port, only `db` and one-off `test` services, and only
`cmms_test_password`; the test identity was denied access to `cmms`. Focused
compatibility results: `AuthenticationTest` 7 / 35, `MaintenancePlanActivationTest`
6 / 57, `WorkOrderLifecycleTest` 26 / 130 and `AuditLogTest` 13 / 36 — **52
tests / 258 assertions, exit 0, zero failures, errors, warnings or skips**. The
full regression was not run; the expected combined suite is 321 tests.

R2 controller and test hashes are unchanged. `cmms10c2retry` retained its exact
fingerprints, nine plans, seven work orders, 13 audits, 17 readings, 13
movements, SP-001 `12.00`, SP-002 `6.00` and rotated credentials. Operational
fingerprints, SP-001 `10.00`, IDs, `cmms_app`, health, deployment state and the
stopped failed installation were exact. Operational applications still use their
previously built vendor directories; no operational patch is claimed.

A 61-pattern file-fed scan before disposal and a final 46-pattern scan of the
completed documentation found no credential match in the scanned files,
lockfiles or retained evidence. Only `cmms10c3br3` resources and its directory
were removed; zero labelled resources remain. Details are in
`docs/phase-10c-3b-r3-completion-report.md`.

## 10C.3C.1 result — PASS (final clean installation and complete regression)

A genuine GitHub clone of `6d05b7485ed81e80ae18f1059f437295e223fcdd` was created
at `/home/zensworth/laravel/clean-install/CMMS_S79244-10c3-accept` as project
`cmms10c3accept`. The tracked worktree was clean and no vendor, node_modules,
compiled assets, environment files or volumes were copied. Independent synthetic
credentials and `APP_KEY` were generated, the image built, PostgreSQL 18.7
provisioned, all 17 migrations applied, runtime grants applied, the application
seeded and the app started on loopback port 8083 only.

Security checks passed: `APP_DEBUG=false`, independent database credentials and
`APP_KEY`, `0700` secret directory and `0600` files, `0400` staged secrets,
readiness marker, zero trust rules, zero HBA parse errors, SCRAM authentication,
working peer administration, `cmms_app` runtime identity, cross-database denial
for runtime and test identities, and denial of DDL, privilege escalation,
append-only history mutation and meter-reading mutation. Grant attempts that
required grant option produced no ACL change.

The fresh seed contains one vessel, ten assets across eight subsystems, eight
plans (three calendar, three running-hour, two dual), six work orders, six spare
items, five users (four active, one inactive), 17 migrations, five append-only/
monotonicity trigger names (10 trigger rows), zero invalid constraints, an empty
stock movement request ledger, five legitimate seed audits and SP-001 `10.00`.
All five demo passwords matched their hashes and were distinct.

The application and database were healthy, `/up` and `/login` returned 200, the
Vite manifest had nine entries and all nine referenced files returned 200, and
there were no unexpected restarts. Installed versions were Laravel `13.46.0`,
Guzzle `8.6.4`, promises `3.2.0`, PSR-7 `3.6.1`, CommonMark `2.10.9` and Carbon
`3.15.2`. Composer validation, complete audit, production audit and npm
production audit all passed with zero advisories/vulnerabilities.

The complete suite passed in normal order — **321 tests / 1511 assertions**, exit
0, zero failures/errors/warnings/skips, 96.16 s — and in randomized order with
seed 424242 — **321 / 1511**, exit 0, zero failures/errors/warnings/skips,
01:44.484. An initial randomized harness invocation bypassed the image
entrypoint and therefore the test secret; it was discarded, corrected and the
suite rerun. The fresh application database retained its pre-test complete and
auth-excluded fingerprints, seed counts, five audits, empty ledger and SP-001
`10.00`.

Development and deployment fingerprints, database IDs, `cmms_app`, SP-001
`10.00`, healthy containers, 8080/8081 `/up`, deployment HEAD
`639af064…`, status hash `1c43370c…6e18` and all 14 entries were exact.
`cmms10c2retry` remained at `f2ea20b…` with its expected fingerprints, counts,
SP-001 `12.00`, SP-002 `6.00` and 8082 health. The original failed `cmms10c2`
remained stopped.

A 51-pattern file-fed scan of the completed documentation and six retained
evidence directories found zero credential matches. One internal diagnostic
config dump briefly included the fresh,
disposable acceptance `APP_KEY`; the evidence was redacted, the synthetic key was
rotated, the app container was recreated and both complete suites were rerun
against the new key. No operational credential was involved. The previous value
remains in historical transcript storage and cannot be erased. The acceptance
application and its credentials remain preserved for browser acceptance. TC19 is
still not accepted.

Details are in `docs/phase-10c-3c-1-completion-report.md`.

## 10C.3C.2 result — PASS (browser and workflow acceptance)

Browser and representative workflow acceptance ran against the preserved
`cmms10c3accept` installation at revision `6d05b74…` on `http://localhost:8083`.
A credential-safe local Playwright script (protected-file read through `fs`,
in-memory values, localhost-only navigation, no traces/videos, sanitised output)
exercised guest/inactive handling, four active logins, logout invalidation,
CSRF rejection, Chief/Technician/Viewer RBAC, the corrected plan
activation/deactivation path, asset/meter-reading, spare receipt/issue/
adjustment with insufficient-stock rejection, the full work-order lifecycle,
and reports/CSV/audit. All required checks passed with no HTTP 500 or unexpected
JavaScript error. Three scripted checks required harness correction (absolute-URL
prefix, maintenance report needs an active plan, submit asserted a Chief-only
button in the Technician context); each underlying behaviour was confirmed
against persisted state. `WO-0007` reached `closed` with the `work_order.submitted`
event and saved completion data, confirming the submit succeeded.

Mutation accounting is exact: 19 new audit events reconcile with the mutations,
rejected operations left no side effect or audit, all five append-only/guard
triggers remain enabled, zero invalid constraints, and SP-001 stays `10.00`.
Acceptance-only records (`A99`, `P10C3C2A/B/C`, `WO-0007`, `SP10C3C2`) are
identifiable and preserved; seeded records are intact. The rotated acceptance
`APP_KEY` is in force (`MATCH`), no `APP_PREVIOUS_KEYS` is retained, and final
authenticated sessions and remember tokens are `0`. Operational, deployment and
retry fingerprints, IDs, counts, stock, health and deployment HEAD/status hash
all remain exact; the failed `cmms10c2` install remains stopped. The file-fed
secret scan over retained docs/evidence is clean (0 hits; binary screenshots and
terminal transcripts are outside coverage).

Details are in `docs/phase-10c-3c-2-completion-report.md`. TC19 is recommended
for external approval but is not formally closed; no commit, push, reset,
operational rebuild, Phase 10D or Phase 11 work was performed.

## Remaining limitations

- The 10C.2C isolated stack was created but PostgreSQL role provisioning
  failed, so migrations, grants, seeding, application startup and focused/full
  tests are unexecuted. The failed resources are preserved for review.
- 10C.2C-R1 corrected secret staging and provisioning readiness and proved them
  in an isolated PostgreSQL-only fixture.
- The 10C.2C retry now passes installation acceptance in `cmms10c2retry`.
- 10C.3A exposed a test-service warning classification (missing `.env`) and an
  order-dependent `Phase9A4UiTest` fixture; 10C.3A-R1 corrected both and the
  corrected full regression has now passed twice.
- 10C.3B found a blocking plan activation/deactivation defect (`Undefined
  variable $request`); the suite covered only the 403 path. 10C.3B-R2 corrected
  it and added successful activation/deactivation plus audit-event regression
  coverage. 10C.3B-R3 cleared all 19 Composer runtime advisories, and 10C.3C.1
  passed the combined suite twice (321 tests / 1511 assertions).
- Operational applications still run their previously built dependencies; the
  patched lockfile is not yet released to them.
- The original 10C.3B secret scan covered retained docs/evidence only; R1
  confirmed one isolated demo password in the transcript and rotated all five
  demo passwords. The historical transcript still holds the old invalid value.
- One internal 10C.3C.1 diagnostic capture briefly included the fresh,
  disposable acceptance `APP_KEY`; it was not operational. The evidence was
  redacted, the synthetic key was rotated, and both full suites were rerun. The
  previous value remains in historical transcript storage.
- TC19 browser acceptance has now been repeated against `cmms10c3accept` at
  `6d05b74…` and passed; TC19 is recommended for external approval but not yet
  formally closed.
- Frontend visual acceptance otherwise passed, including settled light/dark and
  mobile layouts.

## Carried-forward items

- The combined corrective checkpoint `6d05b74…` is accepted; the genuine final
  installation, complete regression and 10C.3C.2 browser/workflow acceptance
  have passed. TC19 may be recommended for external approval; do not formally
  close it without separate approval.
- Preserve `cmms10c3accept` and its acceptance data until TC19 is approved; do
  not reset, reseed or restore it.
- Adopt the R1 credential-safe Playwright login method; never navigate to the
  protected credential file again and clear the MCP browser profile before the
  next browser stage.
- Use the rotated acceptance `APP_KEY` and preserve `cmms10c3accept` until
  browser acceptance is complete.
- Align operational/deployment dependencies with the patched lockfile under
  separate approval; do not rebuild operational applications in R3.
- Historical Snapshot encryption and off-device backup storage (housekeeping).
- Phase 11 HTTPS/Secure cookies/HSTS/proxy, CSP tightening and deployment
  release alignment.
- Decision on the pre-existing deployment `cmms_test` database under separate
  approval.

## Phase 10C final evidence reconciliation — PASS (TC19 recommended)

The C.2 browser/workflow acceptance was accepted within its scope. Closure work
reconciled ten targeted evidence items without repeating the installation,
regression or completed browser workflows:

1. Asset and plan editing — covered by `Phase3AccessTest` at the current revision
   (asset update PUT; plan edit preserves baseline when not supplied).
2. Report filters and role/CSV scope — covered by `ReportTest` and
   `CsvExportTest` (filters, date boundaries, invalid filters, technician scope,
   read-only), with C.2 browser report/CSV rendering.
3. Audit detail and redaction — `AuditLogTest` (detail, `[redacted]`, escaping,
   append-only, 403) plus a closure current-revision audit-detail check (200).
4. Mobile dark mode — closure targeted read-only browser run at the current
   revision (dashboard/assets/work-orders, no overflow).
5. Negative-role mutations and seed preservation — C.2 403/419 checks plus exact
   seed counts preserved.
6. 24 vs 14 images — the scan's `binary_files_skipped=24` was 14 C.2 plus 10
   earlier 10C.3B screenshots across scan roots, not 24 C.2 images; closure
   added 4 current-revision images.
7. Three harness defects — absolute-URL prefix, active-plan-only maintenance
   report, Chief-only button asserted in Technician context; each confirmed by
   persisted state.
8. 8-value vs 51-value scans — different value/target sets; a consolidated scan
   used 59 distinct available values across 8 roots with 0 hits.
9. APP_KEY and sessions — runtime vs protected `MATCH`; no `APP_PREVIOUS_KEYS`;
   authenticated sessions and remember tokens `0`.
10. Fingerprint definitions — operational dev/deploy use the frozen 12-table
    Phase 10B definition (dev also contains `stock_movement_requests` but its
    accepted baseline excludes it); acceptance/retry use the 13-table definition
    including `stock_movement_requests`; recorded verbatim and re-verified.

Acceptance fingerprints are unchanged by the read-only closure checks. Operational
dev/deploy fingerprints, database IDs (`acc9da5575d2`/`7bbf69a56310`), volumes,
`cmms_app` identity, health endpoints and SP-001 `10.00` are exact; retry remains
at `f2ea20b…` with its accepted state; failed `cmms10c2` remains stopped.
Deployment HEAD `639af064…` and 14-entry status hash `1c43370c…` are unchanged.

Details are in `docs/phase-10c-completion-report.md`. **TC19 is formally accepted
within the verified clean-installation, security and functional scope, and the
Phase 10C technical scope is complete.** Resource cleanup remains separately
deferred; operational release alignment and public HTTPS/TC20 remain pending,
and Phase 10D has not started. No commit, push, deletion, operational rebuild or
Phase 10D/11 work was performed before the final documentation checkpoint.
