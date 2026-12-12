# Phase 10C.3B-R2 — Maintenance Plan Controller Correction

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.3B-R2 — Plan activation/deactivation correction and targeted regression
**Date:** 12 December 2026
**Verdict:** **PASS for the R2 scope.** The plan activation/deactivation defect is
fixed and targeted coverage verifies successful transitions, authorization,
audit events, baseline prerequisites, state preservation and repeated requests.
Full regression and browser acceptance remain deferred. TC19 remains not
accepted.

No dependency, migration, constraint, operational environment or committed
revision was changed. No commit or push was performed.

## 1. Recovered session state

The previous attempt had produced the correct controller change and a new test
file but had not created or verified a disposable environment, had not run the
tests and had not written the R2 documentation. Recovery found:

- Development HEAD and origin/main: `f2ea20bdd9937992bf94e495fb03bfcd485475e2`.
- Five expected uncommitted documents from 10C.3A/10C.3B/R1 preserved.
- Controller modified in the working tree only.
- `tests/Feature/MaintenancePlanActivationTest.php` untracked but complete.
- No `cmms10c3br2` directory, container, volume or network.
- No R2 evidence directory and no R2 report.

Implementation was therefore treated as **completed but unverified**; the
disposable environment, tests, Pint, evidence, preservation checks and
documentation were completed in this continuation.

## 2. Root cause

`app/Http/Controllers/PlanActivationController.php` used
`DB::transaction(function () use ($plan, $request) …)` in both actions, but
neither action accepted a `Request`. `$request->user()->id` therefore raised
`Undefined variable $request`. Both routes returned HTTP 500 after rolling back,
so the plan state and audit log were correctly unchanged.

## 3. Minimal controller correction

Only the following changed:

- Added `use Illuminate\Http\Request;`.
- Changed `store(MaintenancePlan $plan)` to
  `store(Request $request, MaintenancePlan $plan)`.
- Changed `destroy(MaintenancePlan $plan)` to
  `destroy(Request $request, MaintenancePlan $plan)`.

Authorization, baseline validation, transaction boundaries, audit payloads,
redirects, success messages and all other logic are untouched. The full diff is
retained in `evidence-10c3b-r2/r2-controller.diff`.

## 4. New regression coverage

`tests/Feature/MaintenancePlanActivationTest.php` uses only factory-created
users, assets and plans; it does not depend on seeded row ordering.

| Test | Coverage |
|---|---|
| Chief Engineer activates eligible inactive plan | Redirect, success message, persisted active state, exactly one activation event, actor/entity/before/after/reason |
| Chief Engineer deactivates eligible active plan | Redirect, success message, persisted inactive state, exactly one deactivation event, actor/entity/before/after/reason |
| Technician and Viewer cannot change activation state | 403 on both routes for both roles; state unchanged; zero audit events |
| Activation prerequisites are enforced | Calendar, hours and dual plans with missing baselines remain inactive, return validation errors and create no audit events |
| Activation does not create work orders or change baselines | No work-order row created; completion baselines and intervals unchanged |
| Repeated activation/deactivation keep state consistent | Repeated Chief Engineer requests leave the plan active/inactive as requested; no new business rule introduced |

Existing `Phase3AccessTest` authorization assertions were not weakened or
removed.

## 5. Targeted test results

Disposable project `cmms10c3br2`; `APP_ENV=testing`, `DB_DATABASE=cmms_test`,
`DB_USERNAME=cmms_test`.

| Run | Tests | Assertions | Failures | Errors | Warnings | Exit |
|---|---:|---:|---:|---:|---:|---:|
| New activation tests | 6 | 57 | 0 | 0 | 0 | 0 |
| `Phase3AccessTest` | 10 | 39 | 0 | 0 | 0 | 0 |
| `MaintenancePlanDueStatusTest` | 7 | 45 | 0 | 0 | 0 | 0 |
| `AuditLogTest` | 13 | 36 | 0 | 0 | 0 | 0 |
| **Total** | **36** | **177** | **0** | **0** | **0** | **0** |

No skips were reported. Logs are retained in `targeted-test-summary.txt`,
`r2-activation-tests.log`, `r2-phase3-access.log`, `r2-plan-due.log` and
`r2-audit-log.log`. The full 315-test suite was deliberately not run.

## 6. Authorization and audit verification

- Chief Engineer: both transitions succeed and write exactly one event with the
  expected actor, entity type, entity ID, before/after arrays and null reason.
- Technician and Viewer: both routes return 403; plan state is unchanged and no
  activation/deactivation event exists.
- Audit table remains append-only under the existing trigger; `AuditLogTest`
  passes unchanged.

## 7. Existing business rules preserved

- Calendar, hours and dual plans still require the applicable completion
  baselines before activation; the controller check and database CHECK remain.
- Activation does not create work orders, alter baselines or change intervals.
- Repeated requests keep the requested state; the existing audit-per-request
  behaviour was not changed or redefined by this phase.
- Redirects and success messages are unchanged.

## 8. Pint

`vendor/bin/pint --test` on the two changed PHP files: **PASS**, 2 files.
Retained in `pint.log`; exit 0.

## 9. Disposable test isolation

- Source snapshot: `git archive` of the approved `f2ea20b…` baseline plus the
  uncommitted R2 controller and test files. This is **not** a genuine clone of a
  committed R2 revision; provenance and file hashes are recorded in
  `source-provenance.txt`.
- New directory: `/home/zensworth/laravel/clean-install/CMMS_S79244-10c3br2`.
- Independent synthetic credentials generated locally; no operational secret
  was copied.
- Fresh `cmms10c3br2_pgdata` volume; no prior project resources existed.
- Only `db` and the one-off `test` service ran. The application service was not
  started and no host port was published (`5432/tcp` is container-internal).
- Test service received only `cmms_test_password`.
- Negative identity check: test user connection to `cmms` = **DENIED**;
  connection to `cmms_test` = **CONNECTED**.
- Existing bootstrap and `TestCase` safety gates remained active; all runs used
  `APP_ENV=testing` and `cmms_test`.

## 10. Existing installation preservation

The retry browser acceptance environment was not rebuilt, restarted or mutated.

- `cmms10c2retry` app and DB healthy; `/up` 200 on port 8082.
- DB ID `caa8c8a725e4`; volume `cmms10c2retry_pgdata` unchanged.
- Complete fingerprint `060c612c…a756b5`; auth-excluded fingerprint
  `8d589f7f…be989` — exact R1 values.
- 9 plans, 7 work orders, 13 audits, 17 readings, 13 movements, SP-001 `12.00`,
  SP-002 `6.00`, 0 sessions.
- Rotated demo credentials, database credentials and `APP_KEY` untouched.
- Original failed `cmms10c2` installation remains stopped.

Note: the retry fingerprint uses the 13-table set that includes
`stock_movement_requests`; the operational fingerprints use the previously
accepted 12-table set. Both match their respective accepted values.

## 11. Operational preservation

| Check | Result |
|---|---|
| Dev complete / auth fingerprint | `6cec5f8d…33e5c` / `a3f0ca8e…e3c453` — exact |
| Deploy complete / auth fingerprint | `4256a40d…f0678c` / `9b6fbe4d…9917ebb` — exact |
| Dev DB ID / deploy DB ID | `acc9da5575d2` / `7bbf69a56310` — unchanged |
| Operational SP-001 | `10.00` in both — unchanged |
| App DB users | `cmms_app` in both |
| Four operational containers | healthy |
| `/up` | 200 on 8080 and 8081 |
| Deployment HEAD | `639af0647b3430c3c606f6941f37d3cbcba85600` |
| Deployment status hash / entries | `1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18` / 14 — exact |
| Development HEAD / origin | `f2ea20b…` — unchanged |

No operational drift was detected.

## 12. Changed files

- `app/Http/Controllers/PlanActivationController.php`
- `tests/Feature/MaintenancePlanActivationTest.php`
- `docs/phase-10c-3b-r2-completion-report.md` (this report)
- `docs/phase-10c-progress.md`
- `docs/decision-log.md`

No `composer.json`, `composer.lock`, `package.json`, migration, constraint,
route, view or operational file changed.

## 13. Secret containment and cleanup

A file-fed 30-pattern scan compared the disposable credential set (four
database secrets, five demo passwords and `APP_KEY`) plus current user password
hashes against the changed files, accumulated documentation and sanitised
retained evidence; no exact match was found. A second 30-pattern scan repeated
after the final documentation edits, using the preserved environment credentials
and password hashes, also found no match. Test logs contain no secret or session
material.

Cleanup was limited to resources labelled `com.docker.compose.project=cmms10c3br2`
and the exact R2 directory; all three R2 volumes, the network, the database
container and the project test image were removed, leaving zero labelled
resources. Both existing clean-install environments, all operational resources
and the stopped failed installation were preserved. Post-cleanup fingerprints,
stock levels, IDs, health endpoints and deployment state were re-verified as
exact.

## 14. Remaining limitations

- Full 315-test regression is deferred until R3 dependency remediation.
- Browser acceptance of the corrected activation/deactivation workflow is
  deferred; TC19 remains unaccepted.
- The 19 Composer advisories affecting four runtime packages remain open for R3.
- Repeated requests still write an audit event per request; that existing
  behaviour was preserved and not redefined here.

## 15. Readiness for R3

R2 is complete and ready to support R3 dependency remediation. R3 may update the
four runtime packages, review the lockfile diff, run the full regression using
the accepted 315/1454 baseline, and then proceed to browser acceptance.
