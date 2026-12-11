# Phase 10C.3A — Fresh-Installation Regression and Test Isolation

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.3A — automated regression in the fresh installation
**Date:** 10 December 2026

**Verdict:** **FAIL for Phase 10C.3A.** The isolated test service worked and the
focused `UserSeeder` class passed, but the full suite was not green: one
order-dependent test failure. The normal application database remained
byte-for-byte unchanged and both operational environments were preserved. No
source or test was modified.

## 1. Tested revision and environment

- Tested commit `ae9d9969a9eedb2f0a1a0f5bae2873748d9e6c30`
  (`fix: secure PostgreSQL initialization and provisioning readiness`).
- Clone `/home/zensworth/laravel/clean-install/CMMS_S79244-10c2-retry`, tracked
  tree clean before and after.
- Project `cmms10c2retry`; app `cmms10c2retry-app-1`, db `cmms10c2retry-db-1`;
  application `http://localhost:8082`.
- The two operational environments were never used for testing.

## 2. Test command and service configuration

```sh
docker compose -p cmms10c2retry --profile ops run --rm test
```

Focused run:

```sh
docker compose -p cmms10c2retry --profile ops run -T --rm test \
  php artisan test --compact --filter=UserSeederTest
```

Service configuration: `APP_ENV=testing`, `DB_DATABASE=cmms_test`,
`DB_USERNAME=cmms_test`, `DB_PASSWORD_FILE=/run/secrets/cmms_test_password`;
only the test secret mounted; only the project `storage`/`bootstrap-cache`
volumes; no operational mounts or credentials. The actual run connected as
`cmms_test` (effective `cmms_test_owner`) and the identity cannot connect to the
normal `cmms` database (permission denied). PHPUnit and the bootstrap guards are
present.

## 3. Focused UserSeeder result — PASS

- 11 tests executed, 37 assertions, 0 failures, 0 skips, duration ~1.7 s.
- All 11 are reported as PHPUnit **warnings** rather than passes because each
  application boot emits `file_get_contents(/var/www/html/.env): Failed to open
  stream` from `vendor/vlucas/phpdotenv` via `tests/TestCase.php:38`. The image
  intentionally has no `.env`. The tests still ran and asserted successfully
  (exit 0); this is warning noise, not a failure.
- Coverage includes independent per-account credentials, hashing, roles and
  inactive state, missing/incomplete/duplicate/shared/malformed/pre-hashed/
  placeholder rejection, repeat-seeding preservation and legacy opt-in
  behaviour. Fixtures are synthetic.

## 4. Full regression result — FAIL

- Tests: 315 total — **1 failed, 291 warnings, 23 passed**.
- Assertions: **1447**; duration **93.19 s**; exit code 2.
- Errors: 0. Skipped: 0. Warnings: 291 (same missing-`.env` Dotenv warning).
- Failure: `Tests\Feature\Phase9A4UiTest::test_spare_movement_report_shows_signed_quantities_and_recorded_balance`
  — `UniqueConstraintViolationException`, `one_active_work_order_per_plan`,
  plan `…308` already had an active work order. The test creates a work order
  for `MaintenancePlan::firstOrFail()->id`; the seeded data contains active work
  orders for some plans (for example plan 308 has `WO-0004` submitted). Because
  `firstOrFail()` has no explicit ordering, the physical row chosen depends on
  suite/order state.
- The same test passed when run alone and the whole `Phase9A4UiTest` class
  passed when run alone (12 warnings, 102 assertions). This confirms an
  order-dependent test-fixture defect, not an application regression and not a
  database-permission or test-service failure.
- No committed source, test or safeguard was modified. Per the phase rules the
  run stopped and is reported rather than patched.

## 5. Comparison with the accepted baseline

Previous baseline: 306 tests / 1425 assertions. Current run: 315 tests / 1447
assertions, but 291 tests are classified as warnings (so a direct pass
comparison is not meaningful) and one test failed. The baseline is not
reproduced in this fresh installation until the warning cause and the
order-dependent fixture are resolved.

## 6. Database isolation and preservation

Pre-test normal `cmms` fingerprints (captured before testing, recorded in the
session log):

- complete `88a872c462b0f2ce5980e2a5062a61e14a7bed29be360ddaf8e87406f240e8a6`
- authentication-excluded `b1b282a2cbe34a0c8a7842b32e0cbb3c7109e5adc30a26c90fa79243e81283d4`

After the focused and full runs the values were recomputed and are **identical**;
all seed counts and integrity checks are unchanged: 1 vessel, 10 assets,
8 plans, 6 work orders, 6 spares, 5 users (4 active), 5 audits, 0 stock-ledger
rows, SP-001 `10.00`, 17 migrations, 5 triggers, 0 invalid constraints and no
synthetic audit. Only `cmms_test` was exercised.

Limitation: the `/tmp/opencode` fingerprint file and logs were lost when the host
session restarted between executions. The recorded hashes above are reused from
the completed pre-test command output, and the post-test recomputation matches
them exactly; no evidence is fabricated. The `cmms_test` database (20 public
tables) was preserved; no destructive cleanup was performed.

The retry application remained healthy (`/up` 200); both `cmms10c2retry`
containers are healthy, and no one-off test containers remain.

## 7. Operational and failed-installation preservation

- Operational fingerprints exact: dev `6cec5f8d…` / `a3f0ca8e…`; deploy
  `4256a40d…` / `9b6fbe4d…`.
- Dev DB `acc9da5575d2`, deploy DB `7bbf69a56310`; volumes unchanged; both apps
  `cmms_app`; 17/16 migrations, 6/5 audits, SP-001 `10.00`, 0 invalid; four
  healthy containers; `/up` 200 on 8081/8080; deployment HEAD/status hash/14
  entries unchanged; development HEAD and `origin/main` unchanged.
- Original failed `cmms10c2-db-1` remains `exited` (id `0c496b92c1ea…`); clone,
  volume and network preserved; never restarted or modified.

## 8. Remaining issues before 10C.3B

1. Test-service warning noise: application boot tries to read a non-existent
   `.env`, turning every executing test into a PHPUnit warning. A committed fix
   (for example an environment-safe dotenv load in the test bootstrap/TestCase)
   is needed for clean pass reporting; it must be reviewed before applying.
2. Order-dependent fixture in `Phase9A4UiTest`: `MaintenancePlan::firstOrFail()`
   can select a plan that the seeder already gave an active work order. A
   deterministic selection or per-test cleanup is required.
3. Neither issue is an application regression, but the full suite is not green,
   so TC19 remains not accepted.

## 9. Changed documentation

- `docs/phase-10c-3a-completion-report.md` (this report, new)
- `docs/phase-10c-progress.md`
- `docs/decision-log.md`

Earlier reports are preserved. Secret-containment scan: see the checkpoint
summary; no credential values were printed.
