# Phase 10C.3B — Browser, Workflow and TC19 Readiness Report

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.3B — Application/browser acceptance on the isolated retry installation
**Date:** 11 December 2026
**Status:** **Execution complete; application acceptance FAILED on plan
scheduling.** All other exercised browser, RBAC, workflow, reporting, audit and
visual checks passed. **TC19 is not recommended.**

## 1. Scope and environment

This phase exercised the isolated retry installation only:

| Item | Value |
|---|---|
| Clone | `/home/zensworth/laravel/clean-install/CMMS_S79244-10c2-retry` |
| Compose project | `cmms10c2retry` |
| Application URL | `http://localhost:8082` |
| Revision before alignment | `ae9d9969a9eedb2f0a1a0f5bae2873748d9e6c30` |
| Revision after alignment | `f2ea20bdd9937992bf94e495fb03bfcd485475e2` |
| App container | `cmms10c2retry-app-1` |
| Database container | `cmms10c2retry-db-1` (`caa8c8a725e4`) |
| Database volume | `cmms10c2retry_pgdata` (created `2026-12-09T18:28:00+08:00`) |

No operational application on ports 8080 or 8081 was browser-mutated. The
deployment repository and both operational environments were read-only checked.

## 2. Alignment and installation preservation

The retry clone was clean at `ae9d996…`. The reviewed diff to `f2ea20b…`
contained only the approved test/documentation changes:

- `.dockerignore`, `.env.testing`, `.gitignore`
- `tests/Feature/Phase9A4UiTest.php`
- four Phase 10C reports and the progress/decision logs

No `app/`, `config/`, `database/`, `docker/`, `compose.yaml` or route file
changed. The clone was fast-forwarded to `f2ea20b…`, the app image was rebuilt
and only the app container was recreated. The database container and volume were
not recreated.

Before browser mutation, the retry installation retained its accepted state:

- complete fingerprint `88a872c462b0f2ce5980e2a5062a61e14a7bed29be360ddaf8e87406f240e8a6`
- auth-excluded fingerprint `b1b282a2cbe34a0c8a7842b32e0cbb3c7109e5adc30a26c90fa79243e81283d4`
- 1 vessel, 10 assets, 8 plans, 6 work orders, 6 spares, 5 users (4 active)
- 5 audits, 16 meter readings, 11 spare movements, 17 migrations
- SP-001 `10.00`, 5 triggers, 0 invalid constraints
- `/up` 200, `/login` 200, compiled CSS 200, `APP_DEBUG=false`, runtime `cmms_app`

## 3. Authentication and RBAC acceptance

All credentials were read from the protected demo-credentials file through the
browser's `file://` loader into memory. No value was printed, logged or written
to evidence.

| Account | Result |
|---|---|
| `chief@cmms.test` | PASS — dashboard, full privileged UI |
| `tech1@cmms.test` | PASS — dashboard, assigned work-order scope |
| `tech2@cmms.test` | PASS — dashboard, assigned work-order scope |
| `viewer@cmms.test` | PASS — dashboard, read-only UI |
| `inactive@cmms.test` | PASS — rejected with the generic inactive/credentials message |

Server-side RBAC probes (deliberate negative tests):

| Probe | Technician | Viewer |
|---|---|---|
| `GET /assets/create` | 403 | 403 |
| `GET /plans/create` | 403 | 403 |
| `GET /work-orders/create` | 403 | 403 |
| `GET /spares/create` | 403 | 403 |
| `GET /admin/users` | 403 | 403 |
| Unassigned work order | 403 for both technicians | n/a |
| Assigned work order | 200 | 200 (Viewer may view all) |

The User accounts navigation item was absent for both non-chief roles. Viewer
work-order pages rendered no start, submit, close or spare-issue controls.

## 4. Workflow acceptance

### Passed

- **Dashboard / vessel / assets:** all pages returned 200 with the expected
  headings and seeded data.
- **Meter reading:** Technician 1 recorded A01 at `1266.50`; the reading and note
  appear in history and the dashboard due status recalculated.
- **Work-order lifecycle:** Technician 1 started WO-0001, issued SP-002, and
  submitted completion with date `2026-12-11` and hours `1273.00`. The Chief
  Engineer then approved and closed it; the plan baseline advanced.
- **Work-order creation:** the Chief Engineer created WO-0007 from P01 and
  assigned Technician 2; the flash and redirect were correct.
- **Spare receipt:** the Chief Engineer received `2.00` of SP-001 with a reason;
  the balance moved from `10.00` to `12.00`.
- **Spare issue:** Technician 1 issued `1.00` of SP-002 against WO-0001; the
  balance moved from `7.00` to `6.00`.
- **Reports and audit:** all five report pages returned 200; the maintenance CSV
  downloaded with a header and eight rows; audit list and detail both returned
  200.

### Failed — plan scheduling (blocking)

Plan creation succeeded and produced an inactive P09 with a
`maintenance_plan.created` audit event. Activating P09 returned **HTTP 500**.
Deactivating the seeded active P06 also returned **HTTP 500**.

- No `maintenance_plan.activated` or `.deactivated` audit event was written.
- P06 remained active and P09 remained inactive after the transactions rolled
  back.
- The Laravel log records `Undefined variable $request` three times.
- Root cause: `app/Http/Controllers/PlanActivationController.php` lines 28 and 49
  capture `$request` in the transaction closure, but neither `store()` nor
  `destroy()` receives a request argument. `$request->user()` then fails.
- The committed regression suite has no activation/deactivation route coverage,
  which is why the accepted 315-test run did not detect this path.

This violates acceptance matrix criterion 13 (plan scheduling) and criterion 17
(unexpected application errors). No source change was made during this
acceptance phase.

## 5. Database changes caused by acceptance

Browser acceptance legitimately mutated the isolated retry database. The changes
were not restored; the retry environment is disposable and remains isolated.

| Measure | Before browser acceptance | After browser acceptance |
|---|---|---|
| Complete fingerprint | `88a872c4…e8a6` | `79333e453153f536115e65a9a307dd21cd78a44d9f4d18df8f182eff0a0d25e2` |
| Auth-excluded fingerprint | `b1b282a2…83d4` | `8d589f7f0ea68bb9a4aa641d7955eb30b7b8c2847e781ca62eabdd7d35dbe989` |
| Plans | 8 | 9 (P09 inactive) |
| Work orders | 6 | 7 (WO-0001 closed, WO-0007 open) |
| Audits | 5 | 13 |
| Meter readings | 16 | 17 |
| Spare movements | 11 | 13 |
| Stock movement requests | 0 | 2 |
| Work-order events | — | 23 |
| Plan baseline history | — | 3 |
| SP-001 / SP-002 | `10.00` / `7.00` | `12.00` / `6.00` |

New audit actions: work-order created, spare received, meter reading recorded,
work order started, spare issued, work order submitted, work order closed,
maintenance plan created. The absence of activation/deactivation events confirms
the rollback.

Integrity remained sound: 17 migrations, 5 triggers, 0 invalid constraints, 4
active users, P06 active, P09 inactive.

## 6. Visual acceptance

Desktop at 1280×800 and mobile at 390×844 were checked in light and dark themes.
Settled dark mode has correct dark surfaces and readable text. Mobile layouts
remained usable with no clipped controls.

One minor observation: at a 390px viewport, the headless browser reports a
document width of 377 against a 375px client width because of a 1.5px card
overflow under a 15px classic scrollbar. Content is not clipped; this is not
classified as an acceptance failure, but it is recorded for visual housekeeping.

Evidence includes dashboard, asset, spare report, work-order, audit and 500
screenshots under `evidence-10c3b/`.

## 7. Browser console

The combined browser run produced:

- 0 JavaScript `pageerror` events.
- 30 error console lines: 28 deliberate 403 RBAC probes and 2 unexpected 500
  responses from plan activation/deactivation.
- No asset, Vite, or unexpected resource failures.

Criterion 17 therefore fails only because of the plan-scheduling 500s.

## 8. Regression evidence

The corrected full regression evidence from 10C.3A retry is reused. No source
changed during 10C.3B, so the suite was not rerun unnecessarily:

- `315 tests / 1454 assertions`
- normal order and fixed-seed random order `424242`
- zero failures, errors, warnings and skips; both runs exit 0.

This regression result remains valid but is insufficient to detect the
uncovered activation/deactivation route.

## 9. Dependency security audits

Commands run against the retry revision; no dependency was upgraded.

| Audit | Result |
|---|---|
| `composer audit --locked` | **19 advisories affecting 4 packages** — 16 medium, 3 low, 0 high, 0 critical |
| `npm audit --omit=dev` | **0 vulnerabilities** |

Affected Composer packages and installed versions:

- `laravel/framework` `v13.44.1` — 10 medium advisories
- `guzzlehttp/guzzle` `8.5.2` — 2 medium, 2 low
- `league/commonmark` `2.10.7` — 2 medium, 1 low
- `nesbot/carbon` `3.15.1` — 2 medium (one with CVE-2026-141398, one with
  CVE-2026-140253)

Full machine-readable evidence is retained in `composer-audit.log`,
`npm-audit.json` and `npm-audit.err`.

## 10. Operational preservation

Read-only checks after browser acceptance:

- Development fingerprints `6cec5f8d…33e5c` / `a3f0ca8e…e3c453` — exact.
- Deployment fingerprints `4256a40d…f0678c` / `9b6fbe4d…9917ebb` — exact.
- Deployment HEAD `639af0647b3430c3c606f6941f37d3cbcba85600`, status hash
  `1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18`, 14
  entries — exact.
- Development HEAD/origin `f2ea20b…`; only the three expected uncommitted 10C
  documents differ.
- Operational DB containers `acc9da5575d2` (dev) and `7bbf69a56310` (deploy)
  remain healthy; both apps still use `cmms_app`; `/up` returns 200 on 8080 and
  8081.
- Original failed `cmms10c2-db-1` remains `exited` with ID `0c496b92c1ea…`.
- No `cmms10c3r1` or `cmms10c3verify` container, volume or network remains.
- Retry `/up` returns 200 and the retry DB/volume IDs are unchanged.

## 11. Secret containment

The report and evidence were scanned with the file-fed comparison against the
11 protected credential/key values. All changed documentation and retained text
files returned **zero exact secret matches**; 109 placeholder/prose hits
(such as the word "password" in narrative or package descriptions) are
informational only. No credential, password hash, token, session cookie or
`APP_KEY` value appears in the changed documentation or retained text evidence.
Passwords were never rendered into screenshots or console output.

## 12. TC19 assessment

TC19 requires a clean checkout to reproduce build → migrate → seed → login →
workflow. Installation, seeding, login, RBAC and almost all workflows pass, but
the core plan-scheduling workflow returns 500 on both activation and
deactivation.

**TC19 is therefore NOT passed, and acceptance is not recommended.** Remediation
must first correct `PlanActivationController` request handling, add regression
coverage for both activation and deactivation, re-run the complete suite, and
repeat browser verification of the corrected route. Only then can TC19 be
reconsidered.

## 13. Stop point and resources

Per instruction, no final cleanup, no commit/push, no Phase 10D and no TC19
acceptance were performed. The retry environment, the original failed install
and both operational environments remain in place for review.

## 14. Evidence index

Retained under `/home/zensworth/laravel/clean-install/evidence-10c3b/`:

- `desktop-light-dashboard.png`, `desktop-dark-dashboard.png`
- `mobile-light-dashboard.png`, `mobile-dark-assets.png`,
  `mobile-dark-workorders.png`
- `desktop-light-workorder-submitted.png`,
  `desktop-light-workorder-closed.png`
- `desktop-light-reports-spares.png`, `desktop-light-audit-detail.png`
- `plan-activate-500.png`
- `maintenance-report.csv`
- `plan-scheduling-defect.txt`, `app-error-summary.txt`,
  `browser-console-errors.txt`, `browser-console-summary.txt`
- `db-post-acceptance.txt`, `preservation.txt`
- `composer-audit.log`, `npm-audit.json`, `npm-audit.err`
- `secret-scan.txt`

The app rebuild log is retained separately at
`evidence-10c3verify/retry-app-build.log`.

## 15. Post-review clarification (added by 10C.3B-R1)

Two statements in this report were incomplete and are corrected here; the
original findings are preserved.

1. **Test coverage wording.** Section 4 says the suite has no
   activation/deactivation route coverage. In fact `Phase3AccessTest` calls both
   routes as Technician and Viewer and asserts `403`, but the success path is
   never entered. There is no Chief Engineer activation/deactivation test and no
   audit-event assertion, which is why the closure defect escaped the suite.
2. **Secret-containment wording.** Section 11 describes an 11-value scan without
   stating its scope. The scan covered the five demo passwords, four isolated
   database secret files, one stray `.gitignore` value and `APP_KEY`, but only
   changed documentation and retained text evidence. It did **not** cover the
   execution transcript, OpenCode shell captures, temporary HTTP artefacts,
   browser profile, password hashes, session identifiers or CSRF tokens. R1
   confirmed that one isolated demo password was exposed in the transcript,
   rotated all five demo passwords, and re-scanned the broader artefact set.
   See `docs/phase-10c-3b-r1-completion-report.md`.
