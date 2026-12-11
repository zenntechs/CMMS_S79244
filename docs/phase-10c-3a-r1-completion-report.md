# Phase 10C.3A-R1 — Automated Testing Remediation

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.3A-R1 — correction of the two 10C.3A automated-testing defects
**Date:** 10 December 2026

**Verdict:** **PASS for the 10C.3A-R1 corrective scope.** Both confirmed defects
were corrected at source, and the targeted verification in a disposable isolated
environment passed with zero failures, zero errors and zero PHPUnit warnings.
The full regression suite was not rerun in this stage, so full regression and
TC19 remain unaccepted.

## 1. Confirmed root causes

### 1.1 Missing-`.env` warning classification

The clean-install app image intentionally excludes `.env`. Laravel's
`LoadEnvironmentVariables` bootstrap reads `APP_ENV`; because it was `testing`, it
looked for `.env.testing`. No such file existed, so it fell back to `.env`, which
also did not exist. Dotenv then emitted
`file_get_contents(/var/www/html/.env): Failed to open stream: No such file or
directory`, which PHPUnit classified as a warning for every application-booting
test. Assertions still executed, but clean pass reporting was impossible.

### 1.2 Order-dependent `Phase9A4UiTest` fixture

The failing test created a work order against
`MaintenancePlan::firstOrFail()->id`. The seeder already gives some plans an
active work order and `firstOrFail()` has no deterministic ordering, so the
selected plan could already have an open/in-progress/submitted work order. The
partial unique index `one_active_work_order_per_plan` then correctly rejected the
second active row. The test passed alone because the physical row order happened
to select a different plan; the defect was fixture non-determinism, not an
application regression.

## 2. Exact changed files

- `.env.testing` (new) — synthetic test-only environment file containing only
  `APP_ENV=testing`; no credentials or operational values.
- `.gitignore` — allow `/.env.testing` to be tracked.
- `.dockerignore` — allow `.env.testing` into the test image.
- `tests/Feature/Phase9A4UiTest.php` — create a deterministic factory plan for
  the spare-movement report test instead of selecting an arbitrary seeded plan.

No application code, migration, constraint, assertion or operational file was
changed.

## 3. Missing-`.env` correction

Added the smallest conventional environment file:

```dotenv
APP_ENV=testing
```

Laravel now finds `.env.testing` for `APP_ENV=testing` and does not attempt to
read a missing `.env`. Runtime environment variables supplied by PHPUnit and the
Compose test service remain authoritative because Dotenv is immutable; database
safety values (`DB_DATABASE=cmms_test`, `DB_USERNAME=cmms_test`, secret path) are
not overridden. The file contains no operational credentials. No PHP/PHPUnit
warnings are disabled or suppressed globally.

## 4. Deterministic fixture correction

```php
$plan = MaintenancePlan::factory()->create();
$workOrder = WorkOrder::factory()->create([
    'plan_id' => $plan->id,
    'assigned_to' => $this->technician()->id,
    'created_by' => $actor->id,
]);
```

The test now creates a fresh plan with no conflicting active work order. The
original signed spare movements, recorded balances and report assertions are
unchanged. The database's `one_active_work_order_per_plan` partial unique index
remains active; no constraint, lifecycle rule, authorization check, audit
requirement or stock-integrity rule was weakened.

## 5. Isolated verification environment

Created a disposable project `cmms10c3r1` at
`/home/zensworth/laravel/clean-install/CMMS_S79244-10c3r1` from the corrected
development source, excluding `.git`, operational `.env`, secrets, vendor,
`node_modules` and build output. Generated independent synthetic credentials and
built the app image through the normal portable Docker architecture. The image
contains `.env.testing` and no `.env`.

Test service values: `APP_ENV=testing`, `DB_DATABASE=cmms_test`,
`DB_USERNAME=cmms_test`, only `cmms_test_password` mounted. The normal `cmms`
database in this disposable environment had zero tables and the test identity
could not connect to it:

```text
CMMS_CONNECT=NO reason=PDOException
```

The command form was the committed-style service:

```sh
docker compose -p cmms10c3r1 --profile ops run -T --rm test php artisan test --compact ...
```

## 6. Targeted test results

| Check | Command target | Result | Assertions | Exit |
|---|---|---|---|---|
| A. Focused UserSeeder | `--filter=UserSeederTest` | 11 passed | 37 | 0 |
| B. Previously failing method | `--filter=test_spare_movement_report_shows_signed_quantities_and_recorded_balance` | 1 passed | 7 | 0 |
| C. Complete class | `--filter=Phase9A4UiTest` | 12 passed | 102 | 0 |
| D. Random order, seed 101 | `--filter=Phase9A4UiTest --order-by=random --random-order-seed=101` | 12 passed | 102 | 0 |
| D. Random order, seed 202 | same, seed 202 | 12 passed | 102 | 0 |
| D. Random order, seed 303 | same, seed 303 | 12 passed | 102 | 0 |

All checks reported zero failures, zero errors, zero PHPUnit warnings and no
missing-`.env` messages. The only warning-like line in any log was Docker
Compose's informational `buildx/Bake` message, not a test warning.

The complete class result preserves the earlier 102 assertions, confirming the
assertion surface was not reduced. The partial unique index was verified in
`cmms_test`:

```text
CREATE UNIQUE INDEX one_active_work_order_per_plan ON public.work_orders
USING btree (plan_id)
WHERE state = ANY (ARRAY['open'::work_order_state, 'in_progress'::work_order_state, 'submitted'::work_order_state])
```

The order-dependence check is stronger than a single isolated pass: the full
class passed under three different random orders with the same deterministic
fixture.

## 7. Successful retry environment preservation

`cmms10c2retry` was not rebuilt or modified. Its normal application database
fingerprints before and after the corrective work were identical:

- complete `88a872c462b0f2ce5980e2a5062a61e14a7bed29be360ddaf8e87406f240e8a6`
- authentication-excluded `b1b282a2cbe34a0c8a7842b32e0cbb3c7109e5adc30a26c90fa79243e81283d4`

Counts and integrity are unchanged: 1 vessel, 10 assets, 8 plans, 6 work orders,
6 spare items, 5 users (4 active), 5 audits, 0 stock-ledger rows, SP-001 `10.00`,
17 migrations, 5 triggers, 0 invalid constraints and no synthetic audit. App and
db containers are healthy, `/up` on `localhost:8082` returns HTTP 200, and no
one-off test containers remain. The tracked clone remains clean.

## 8. Original failed installation preservation

`cmms10c2-db-1` remains `exited` with id `0c496b92c1ea…`; its clone, network,
volume and credentials were not restarted, modified or reused.

## 9. Operational preservation

Accepted fingerprints match before and after the corrective work. The accepted
operational fingerprint set covers the 12 domain tables common to both
operational databases (the deployment database has no
`stock_movement_requests` table):

- Development complete
  `6cec5f8dcd6e32c78ce73affb4651d3bbacdfa46fd85b5406c7b530f35d33e5c`
- Development authentication-excluded
  `a3f0ca8e59c5e988822dfbdf4c4c5a61f7938b1b8a4be81ccc15041a78e3c453`
- Deployment complete
  `4256a40dc27d1f5683e9160f38edc69a85b39cc50c783771a34de9d150f0678c`
- Deployment authentication-excluded
  `9b6fbe4d50ab7f30fbebf3535736b23b048a3e9dde44c72379fc4e7aa9917ebb`

Also confirmed unchanged: dev DB id `acc9da5575d2`, deploy DB id `7bbf69a56310`,
operational volumes, both runtime identities (`cmms_app`), 17/16 migrations,
6/5 audits, SP-001 `10.00` in both, 0 invalid constraints, four healthy
containers, HTTP 200 on `localhost:8081/up` and `localhost:8080/up`, deployment
HEAD `639af0647b3430c3c606f6941f37d3cbcba85600` with status hash
`1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18` and 14
entries, and development HEAD plus `origin/main` at
`ae9d9969a9eedb2f0a1a0f5bae2873748d9e6c30`.

## 10. Documentation and secret containment

Created this report and updated `docs/phase-10c-progress.md` and
`docs/decision-log.md`. The original 10C.3A report is preserved. A file-fed
secret-containment scan covered all accumulated changed files and available
operational, failed-install, retry-install and corrective-fixture credentials,
before temporary credential files were removed. The scan covered 9 changed files
and 51 collected values. Result: **PASS, 0 matches**.

## 11. Disposable-resource cleanup

The `cmms10c3r1` containers, network, volumes and image were removed only after
verifying the exact Compose project labels. Neither `cmms10c2` nor
`cmms10c2retry` was touched. The temporary verification directory was removed
after the scan.

## 12. Remaining limitations

- The full regression suite was intentionally not rerun in this corrective
  stage; it must be rerun after review of this checkpoint.
- TC19 and browser/workflow acceptance remain unaccepted.
- The `.env.testing` file is a new tracked test-only artefact and should be
  reviewed as part of the corrective checkpoint.
- No commit or push was made; the development working tree contains the
  corrective changes and accumulated documentation for review.
