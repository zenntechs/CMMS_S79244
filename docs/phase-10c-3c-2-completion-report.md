# Phase 10C.3C.2 — Browser and Workflow Acceptance

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.3C.2 — Final browser and workflow acceptance against the preserved fresh installation
**Date:** 14 December 2026
**Verdict:** **PASS for the browser and workflow acceptance scope.** Browser
acceptance and representative end-to-end workflows passed against
`cmms10c3accept` at revision `6d05b7485ed81e80ae18f1059f437295e223fcdd`,
including the previously defective plan activation/deactivation path. This
scope was subsequently reconciled and TC19 was formally accepted within the
verified clean-installation, security and functional scope; Phase 10C technical
scope is complete. Resource cleanup is separately deferred; operational release
alignment, public HTTPS/TC20 and Phase 10D remain pending (Phase 10D not
started). All acceptance-only mutations are accounted for and preserved,
operational and retry environments are byte-identical to their expected
fingerprints, the rotated acceptance `APP_KEY` is in force with no prior key or
live session retained, and the file-fed secret scan is clean. No commit, push,
operational rebuild, reset, or Phase 10D/11 work was performed in this stage.

## 1. Verdict and scope

- Scope limited to browser and workflow acceptance; the clean installation and
  full automated regression were accepted in 10C.3C.1 and not repeated.
- Authorised installation only: `/home/zensworth/laravel/clean-install/CMMS_S79244-10c3-accept`,
  project `cmms10c3accept`, URL `http://localhost:8083`, revision
  `6d05b7485ed81e80ae18f1059f437295e223fcdd`, cookie `cmms10c3accept_session`.
- No operational application (8080/8081/8082) was browser-tested or mutated.
- Result: every required authentication, RBAC, workflow, reporting, CSV, audit
  and visual check passed; three scripted checks needed harness correction and
  were re-verified against persisted state (see §3 and §10). No HTTP 500 or
  unexpected JavaScript error occurred.

## 2. APP_KEY remediation verification

- The synthetic acceptance `APP_KEY` rotated after the internal 10C.3C.1
  evidence capture is the active key.
- Runtime key versus protected current configuration: **MATCH** (compared as
  SHA-256 digests; no value printed).
- `APP_PREVIOUS_KEYS`: not configured in either the protected environment or
  the runtime container (`no`/`no`); the exposed prior key is not retained.
- The previous key is not present in the retained docs/evidence set (file-fed
  scan, §14).
- Pre-rotation state before browser work: authenticated sessions `0`, remember
  tokens `0`. After browser work: contexts closed and logged out, transient
  session rows cleared (sessions are not workflow data), final authenticated
  sessions `0`, remember tokens `0`.
- No further credential rotation was performed; no new exposure occurred.

## 3. Browser method and safety

- Credential-safe local Playwright/Node script (`scripts/acceptance.js`,
  `scripts/acceptance-resume.js`, `scripts/acceptance-completion.js`).
- Demo passwords read from `secrets/demo-credentials.txt` through Node `fs`
  only, held in process memory, never printed or persisted.
- Navigation and subresources restricted to `http://localhost:8083`; all other
  origins aborted.
- Traces, videos, HAR and request-body logging disabled. Screenshots taken only
  after authentication on non-credential pages.
- Independent browser contexts per role; every context closed in a `finally`
  block. No credential file URL was visited and no credential field was
  screenshotted.
- Outputs sanitised (hex tokens and query strings redacted).

## 4. Authentication and RBAC

- Guest: unauthenticated `/dashboard` redirected to `/login`.
- Inactive account (`inactive@cmms.test`): generic rejection message shown; no
  session established.
- Four active accounts authenticated: Chief Engineer, Technician One,
  Technician Two, Viewer.
- Logout: Tech Two logout invalidated the session and a replayed pre-logout
  cookie was rejected; remaining sessions also logged out.
- Chief Engineer reached `/admin/users`, `/audit`, `/plans/create`,
  `/assets/create`, `/spares/create`, `/work-orders/create` (all 200).
- Technician received `403` on all privileged pages and on another
  technician's work order; the technician list showed only own work orders
  (WO-0001/0003/0005).
- Viewer is read-only: `403` on mutation pages, with readable `/audit` and
  `/reports`; no mutation controls rendered.
- Direct unauthorised requests rejected: Technician/Viewer plan activation
  `403`, Viewer stock receipt `403`, tokenless privileged POST `419`.

## 5. Maintenance-plan transitions (highest priority)

- `P10C3C2A` created inactive, then **activated** and **deactivated** as Chief
  Engineer, each with the expected success message and persisted state; no
  HTTP 500. This is the corrected 10C.3B failure path.
- `P10C3C2B` created inactive, activated/deactivated across workflow cycles.
- `P10C3C2C` (hours-based, no running-hour baseline) activation rejected with a
  302 redirect, unchanged inactive state and **no** activation audit.
- Every plan transition produced **exactly one** audit event with actor,
  entity and before/after `is_active`; P10C3C2C produced only its creation
  audit.

## 6. Representative end-to-end workflows

- Assets: `A99` created (has hour meter). Meter reading `100.50 h` accepted by
  Technician; a decreasing `90.00` reading rejected with the highest reading
  preserved.
- Spares: `SP10C3C2` created; receipt `5.00` (balance 5.00); insufficient-stock
  issue of `999` rejected with no side effect; issue `2.00` to the work order;
  adjustment `-1.00` (balance 2.00). Movement ledger reconciles to the balance.
- Work orders: `WO-0007` created for `P10C3C2B` and assigned to Technician One;
  an unassigned technician start rejected `403`; assigned technician started,
  submitted for approval, and the Chief Engineer approved and closed it with
  baseline advance. A start on the closed work order was rejected with no state
  change.
- Seeded records were preserved; all new records are acceptance-identifiable.

## 7. Compatibility with retained evidence

- Prior 10C.3B browser evidence (10C.3B/R2/R3 and 10C.3C.1) was reconciled; the
  only previously failing behaviour was plan activation/deactivation. That path
  now passes on the current revision, so the earlier failure is superseded.
- The 10C.3C.2 matrix distinguishes previous-revision evidence from
  current-revision verification; anything not re-verified here is not claimed
  as current-revision PASS.

## 8. Reports, CSV and audit

- `/reports`, `/reports/maintenance`, `/reports/work-orders`, `/reports/spares`,
  `/reports/movements` and `/audit` rendered `200` with the acceptance plan,
  work order and spare visible.
- All four CSV exports returned `200` with `text/csv` and the acceptance
  records (`P10C3C2B`, `WO-0007`, `SP10C3C2`).
- The maintenance report lists only active plans; it was verified while
  `P10C3C2B` was active.

## 9. Desktop, mobile, light and dark

- Desktop light: dashboard, assets, plans, work-orders, spares, reports — no
  horizontal overflow.
- Desktop dark: dashboard, plans, work-orders (theme toggle applied).
- Mobile light (390x844, DPR 2): dashboard, plans, work-orders, spares with
  overflow checks and a working sidebar drawer toggle.
- Mobile dark (closure re-verification, current revision): dashboard, assets and
  work-orders with no horizontal overflow.
- Audit detail (closure re-verification, current revision): detail page returned
  `200` with content.
- Closed work-order screenshot captured. Role-specific controls rendered
  correctly (Chief mutation controls, Viewer read-only).

## 10. Unexpected errors

- No HTTP 500 and no unexpected console/page errors across all runs.
- Three scripted checks required harness correction, none an application fault:
  1. absolute-URL prefix bug in the first run (navigation error);
  2. maintenance report checked while no acceptance plan was active (the report
     correctly lists active plans only) — re-verified with `P10C3C2B` active;
  3. submit check asserted a Chief-only button in the Technician context —
     submit verified via `work_order.submitted` event and saved completion data.

## 11. Database accounting

- Pre-browser fingerprints (with `stock_movement_requests`):
  complete `1a7e3672…0ed0c8`, auth `c46f6de9…f5db8d`.
- Post-browser fingerprints:
  complete `7186ed3a…580270`, auth `6c8c5e27…c525175`.
- Counts moved from seed to post-run: assets 10→11, plans 8→11, work orders
  6→7, spares 6→7, readings 16→17, movements 11→14, stock requests 0→3,
  audits 5→24, baseline history 2→3, work-order events 19→23; users, vessels
  and migrations unchanged (5/1/17).
- 19 new audit events reconcile exactly with the mutations; rejected operations
  produced no state change and no audit.
- All five append-only/guard triggers enabled; zero invalid constraints;
  SP-001 remains `10.00`, SP-002 `7.00`, SP10C3C2 `2.00`.
- Full detail: `evidence-10c3c2/acceptance-accounting.txt` and
  `acceptance-records-summary.txt`.

## 12. Operational preservation

- Development DB: complete `6cec5f8d…d33e5c`, auth `a3f0ca8e…78e3c453`
  (SP-001 `10.00`) — unchanged.
- Deployment DB: complete `4256a40d…50678c`, auth `9b6fbe4d…9917ebb`
  (SP-001 `10.00`) — unchanged.
- Eight containers healthy (dev, deploy, retry, accept: app+db each); `/up`
  `200` on 8080, 8081, 8082 and 8083.
- Deployment HEAD `639af0647b3430c3c606f6941f37d3cbcba85600`; tracked-file
  `git status --porcelain -unormal` hash `1c43370c…26d5e18` with 14 entries.

## 13. Previous-installation preservation

- `cmms10c2retry` at `f2ea20b…`; post-run acceptance of its expected state:
  plans 9, work orders 7, audits 13, readings 17, movements 13, SP-001 `12.00`,
  SP-002 `6.00`, fingerprint complete `060c612c…a756b5`, auth
  `8d589f7f…5eb989`.
- The original failed `cmms10c2` remains stopped (`cmms10c2-db-1` exited 0).

## 14. Secret containment

- File-fed exact-comparison scans: the C.1 stage fed 51 credential/key values
  against docs plus six evidence directories; the C.2 stage fed 8
  currently-available values across seven roots. A closure consolidated scan
  harvested all available values from 6 environment files and 34 secrets files
  (59 distinct values) and scanned the accumulated docs plus all retained
  evidence roots (including 10C.3B, R1-R3, C.1, C.2 and verification) — **0
  hits**. Exact counts and target list are in
  `evidence-10c3c2/consolidated-secret-scan.txt`.
- Unavailable sources recorded: `APP_PREVIOUS_KEYS` (not configured, as
  intended); the deployment `APP_KEY` (the deployment `.env` does not define
  `APP_KEY`; it is supplied elsewhere). Rotated/historical values that no longer
  exist in any protected file cannot be enumerated and are outside coverage.
  The operational deployment database was independently confirmed unchanged by
  fingerprint.
- Limitations stated: binary images are not text-scanned. The C.2 scan reported
  `binary_files_skipped=24`, which comprises the 14 C.2 screenshots plus 10
  earlier 10C.3B screenshots across the scanned roots (it is **not** 24 C.2
  images). Closure re-verification added 4 further current-revision images
  (3 mobile dark + 1 audit detail). Terminal scrollback and transcripts are
  outside file coverage. This is containment evidence, not a claim of forensic
  erasure.

## 15. Complete TC19 acceptance matrix

Legend: PASS = verified on current revision; PREV = prior-revision evidence;
N/A = not part of this scope.

| # | Item | Status | Evidence |
|---|---|---|---|
| 1 | Genuine fresh installation at approved revision | PASS (10C.3C.1) | C.1 report |
| 2 | Secure install (least privilege, SCRAM, secrets, `cmms_app`) | PASS (10C.3C.1) | C.1 report |
| 3 | Full automated regression twice | PASS (10C.3C.1) | C.1 report |
| 4 | APP_KEY rotation remediation | PASS | §2 |
| 5 | Guest redirect / inactive rejection | PASS | §4 |
| 6 | Four active logins | PASS | §4 |
| 7 | Logout invalidation + cookie replay rejected | PASS | §4 |
| 8 | CSRF tokenless POST 419 | PASS | §4 |
| 9 | Chief privileges | PASS | §4 |
| 10 | Technician scope + foreign WO 403 | PASS | §4 |
| 11 | Viewer read-only | PASS | §4 |
| 12 | Plan create/activate/deactivate as Chief | PASS | §5 |
| 13 | Invalid plan prerequisite rejection (no 500) | PASS | §5 |
| 14 | Asset + meter reading (accepted + rejected) | PASS | §6 |
| 15 | Spare create/receipt/issue/adjust/rejections | PASS | §6 |
| 16 | Work-order full lifecycle + closed rejection | PASS | §6 |
| 17 | Reports + CSV + audit with acceptance data | PASS | §8 |
| 18 | Desktop/mobile/light/dark + no JS errors/500 | PASS | §9/§10; mobile dark + audit detail closure re-verification |
| 19 | DB accounting and preserved seed | PASS | §11 |
| 20 | Operational preservation | PASS | §12 |
| 21 | Retry and failed-install preservation | PASS | §13 |
| 22 | Secret containment | PASS | §14 |

## 16. Documentation and evidence paths

- This report: `docs/phase-10c-3c-2-completion-report.md`.
- Progress: `docs/phase-10c-progress.md`. Decisions: `docs/decision-log.md`.
- Evidence: `/home/zensworth/laravel/clean-install/evidence-10c3c2/` —
  fingerprints (pre/post, dev/deploy/retry), `app-key-*`, `secret-scan.txt`,
  `browser-consolidated.txt`, per-run `browser-results-*`, `screens/`,
  `acceptance-accounting.txt`, `acceptance-records-summary.txt`,
  `acceptance-plan-audits.txt`, integrity/trigger/seed files, and
  `scripts/` (fingerprint, secret scan, browser runs).

## 17. Blockers

- None for the browser/workflow scope.
- Carried forward (not blockers for TC19 recommendation): historical
  transcript retention of rotated/exposed values (containment shown, erasure
  not claimed); operational dependency release alignment; Phase 11 hardening.

## 18. Phase 10C closure recommendation

- Phase 10C.3C.2 browser and workflow acceptance is complete and passing on the
  approved revision.
- Following reconciliation, **TC19 is formally accepted within the verified
  clean-installation, security and functional scope, and Phase 10C technical
  scope is complete.**
- Resource cleanup remains separately deferred. Operational release alignment,
  public HTTPS/TC20 and Phase 10D remain pending (Phase 10D not started).
- Preserve `cmms10c3accept` and its data; no reset, reseed, restore or deletion
  was performed.

## 19. Closure evidence reconciliation (Phase 10C final)

The final reconciliation resolved each targeted item without repeating the
installation, regression or completed workflows:

1. **Asset and plan editing** — automated feature coverage at the current
   revision: `Phase3AccessTest` asserts the asset update PUT and that a plan
   edit preserves the baseline when not supplied. Evidence type: automated.
2. **Report filters and role/CSV scope** — `ReportTest` covers maintenance,
   work-order, spare and movement filters, date boundaries, invalid filters,
   technician scoping and read-only behaviour; `CsvExportTest` covers filters,
   role restrictions, invalid filters and read-only exports. C.2 browser
   confirmed Chief report/CSV rendering and Viewer read access. Automated +
   browser.
3. **Audit detail and redaction** — `AuditLogTest` covers detail view, actor/
   action/entity display, filters, `[redacted]` sensitive values, escaping,
   append-only and direct-unauthorized 403. C.2 browser confirmed Viewer audit
   read; closure captured a current-revision audit-detail page (200). Automated
   + browser.
4. **Mobile dark mode** — closure re-verification at the current revision:
   mobile dashboard/assets/work-orders rendered dark with no horizontal
   overflow. Browser (current revision).
5. **Negative-role mutations and seeded-record preservation** — C.2 browser
   403/419 checks plus database counts proving all seeded business records
   intact. Browser + database.
6. **24 vs 14 images** — `binary_files_skipped=24` was the count of binary
   files across scanned roots (14 C.2 + 10 prior 10C.3B screenshots), not 24 C.2
   images. The C.2 run produced 14; closure added 4 current-revision images.
7. **Three harness defects** — absolute-URL prefix, active-plan-only maintenance
   report, and a Chief-only button asserted in the Technician context. Each was
   independently supported by persisted state (`work_order.submitted` event,
   saved completion data, successful close; report verified with an active
   plan). Documented in `evidence-10c3c2/browser-consolidated.txt`.
8. **8-pattern vs 51-pattern scan** — different value/target sets, not
   contradictory: the closure consolidated scan used 59 distinct available
   values over 8 roots with 0 hits. See §14.
9. **APP_KEY and sessions** — runtime vs protected current configuration
   `MATCH`; `APP_PREVIOUS_KEYS` absent; final authenticated sessions and remember
   tokens `0`. §2.
10. **Fingerprint definitions** — operational dev/deploy use the frozen 12-table
    Phase 10B definition (dev also contains stock_movement_requests but its
    accepted baseline excludes it); acceptance/retry use the 13-table definition
    including stock_movement_requests. Definitions are recorded verbatim in
    `evidence-10c3c2/fingerprint-definitions.txt`; all four hashes re-verified
    exactly. No definition was silently changed.
