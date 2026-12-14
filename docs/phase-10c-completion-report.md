# Phase 10C — Completion and TC19 Readiness Report

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C — Clean-installation packaging, genuine fresh install, regression,
security verification and browser/workflow acceptance
**Date:** 14 December 2026
**Verdict:** **PASS for the Phase 10C acceptance scope.** All functional,
security, installation, regression, browser and preservation criteria are
satisfied on revision `6d05b7485ed81e80ae18f1059f437295e223fcdd`.
**TC19 is formally accepted within the verified clean-installation, security
and functional scope, and the Phase 10C technical scope is complete.**
Resource cleanup is separately deferred. Operational release alignment remains
pending, public HTTPS and TC20 remain pending, and Phase 10D has not started.
No application source, test, dependency, migration or Compose change, and no
resource deletion, was performed.

## 1. Baseline and scope

- Development repository `/home/zensworth/laravel/dev/CMMS_S79244`; HEAD and
  `origin/main` `6d05b7485ed81e80ae18f1059f437295e223fcdd`.
- Acceptance installation `cmms10c3accept` at `http://localhost:8083`, same
  revision; preserved with all acceptance records.
- Full regression, clean installation and completed browser workflows were not
  repeated. Closure work was limited to targeted read-only verification and
  evidence reconciliation.
- No application source, test, dependency or migration was modified. The
  uncommitted documentation changes are the only repository changes.

## 2. Clean-installation requirements (TC19)

- TC19 requires: "Follow README in a clean environment — build/migrate/seed/
  login/workflow succeed" (requirements-analysis line 701; FR-62).
- FR-56/FR-62 and TC19 are traced in the Phase 10C.1 readiness report; the
  installed revision satisfies build, migration, seed, login and workflow in a
  genuine clean clone.
- Prerequisites are only Git, Docker and Compose v2; the documented README and
  installer were followed without undocumented workarounds.

## 3. Initial failures and corrective decisions

| Stage | Finding | Corrective decision | Outcome |
|---|---|---|---|
| 10C.1 readiness | Tracked compose incompatible with role-provisioning script; README default; no credential/APP_KEY generation; shared demo password; undocumented test DB auth | 10C.2A/2B/2C packaging: portable secrets-based compose, `.env.example`, `generate-credentials.sh`, install README, per-account demo passwords, test auth bootstrap | Packaged |
| 10C.2C | Isolated stack role provisioning failed at PostgreSQL init | 10C.2C-R1 corrected secret staging and provisioning; retained failed fixture | Retry passes |
| 10C.3A | Test-service warning classification (missing `.env`) and order-dependent `Phase9A4UiTest` | 10C.3A-R1 corrected both | Full suite green twice |
| 10C.3B | Plan activation/deactivation HTTP 500 (`Undefined variable $request`) | 10C.3B-R2 injected `Request` and added activation/audit regression tests | Passed in C.2 browser |
| 10C.3B-R1 | One demo password appeared in transcript; credential file had been navigated | Rotated all five isolated demo passwords, invalidated sessions, adopted credential-safe Playwright | Contained |
| 10C.3B-R3 | 19 Composer runtime advisories | Minimal lockfile upgrade of six runtime packages; npm production audit zero | Zero advisories |
| 10C.3C.1 | Internal diagnostic capture exposed disposable acceptance `APP_KEY` | Redacted evidence, rotated synthetic key, recreated app, reran both regressions | Remediated |

## 4. Portable installation packaging

- Committed installer and README: secrets-based `compose.yaml`, `.env.example`,
  `scripts/install/generate-credentials.sh`, build-assets recipe, install
  documentation, per-account demo passwords and isolated test-database
  credentials.
- Packaging was proven by the genuine fresh clone installation (not by copying
  the development environment).

## 5. Genuine fresh GitHub installation

- Clone of `https://github.com/zenntechs/CMMS_S79244.git` at
  `6d05b7485ed81e80ae18f1059f437295e223fcdd` as `cmms10c3accept` on loopback port
  8083; no copied `vendor/`, `node_modules/`, `public/build/`, `.env` or
  `secrets/`.
- 17 migrations applied, fresh seed (1 vessel, 10 assets/8 subsystems, 8 plans
  (3/3/2), 6 work orders, 6 spares, 5 users (4 active/1 inactive), SP-001
  `10.00`), 5 triggers, zero invalid constraints, `/up` and `/login` 200.
- Recorded in `docs/phase-10c-3c-1-completion-report.md`.

## 6. Security and dependency verification

- PostgreSQL 18.7 fresh cluster, SCRAM authentication, peer administration,
  `cmms_app` least-privilege runtime role (non-superuser, no createdb/
  createrole), cross-database denial, denial of DDL/privilege escalation/
  append-only mutation; `secrets/` mode 0700/0600 with unique values.
- Composer complete and production audits zero; npm production audit zero.
- Acceptance `APP_KEY` remediation verified: runtime matches protected current
  configuration `MATCH`; no `APP_PREVIOUS_KEYS` retained; final authenticated
  sessions and remember tokens `0`.
- All acceptance and operational DB runtime roles remain `cmms_app`.

## 7. Final regression

- Normal order: 321 tests / 1511 assertions, exit 0, zero failures, errors,
  warnings or skips.
- Randomized order with seed 424242: 321 tests / 1511 assertions, exit 0, same
  clean result.
- Run on isolated `cmms_test` against the fresh installation; accepted in
  10C.3C.1. Not repeated in closure.

## 8. Final browser acceptance

- Credential-safe local Playwright against `http://localhost:8083` only:
  guest/inactive handling, four active logins, logout invalidation, CSRF 419,
  Chief/Technician/Viewer RBAC, corrected plan activation/deactivation
  (`P10C3C2A`/`P10C3C2B`), missing-baseline rejection (`P10C3C2C`), asset/reading,
  spare receipt/issue/adjustment with rejections, work-order full lifecycle
  (`WO-0007`), reports/CSV/audit, desktop light/dark and mobile light.
- Closure targeted re-verification (current revision): mobile dark
  (dashboard/assets/work-orders) and audit detail (200) — read-only, no business
  mutation.
- Three scripted check failures were harness defects (absolute-URL prefix;
  active-plan-only maintenance report; Chief-only button asserted in Technician
  context), each independently confirmed by persisted state.
- Zero unexpected HTTP 500 or JavaScript errors.

## 9. Database integrity

- Acceptance post-browser fingerprints (13-table definition): complete
  `7186ed3a0b002981a245e752d2805cb200172f75bd13fa24c49d2443a0580270`, auth-excluded
  `6c8c5e2768cb5b9287a8b2d628977c1ec80cc278291a426d517669a83c525175` — unchanged
  by closure checks.
- Counts: assets 11, plans 11, work orders 7, spares 7, readings 17, movements
  14, stock requests 3, audits 24, users 5, vessel 1, migrations 17, baseline
  history 3, work-order events 23; SP-001 `10.00`, SP-002 `7.00`, SP10C3C2
  `2.00`.
- 19 new audit events reconcile exactly with mutations; rejected operations
  produced no state change or audit; five triggers enabled; zero invalid
  constraints; seeded business records intact.
- Fingerprint table definitions preserved per environment: operational
  dev/deploy use the frozen 12-table Phase 10B definition (dev also contains
  `stock_movement_requests` but its accepted baseline excludes it); acceptance
  and retry use the 13-table definition including `stock_movement_requests`.
  Recorded in `evidence-10c3c2/fingerprint-definitions.txt`.

## 10. TC19 acceptance matrix

### 10.1 Original Phase 10C.1 readiness matrix (18 criteria)

| # | Criterion | Status | Supporting evidence | Evidence type / tested revision | Limitations |
|---|---|---|---|---|---|
| 1 | Lecturer requirements / TC19 traceable | PASS | Readiness traceability; requirements-analysis FR-56/FR-62/TC19 | Document review; N/A | Traceability only, not runtime |
| 2 | Fresh Git clone from approved checkpoint | PASS | C.1 clone provenance, HEAD match | Install log; `6d05b74…` | None |
| 3 | Documented prerequisites only | PASS | C.1 install procedure | Install log; `6d05b74…` | None |
| 4 | Dependencies install inside containers | PASS | C.1 composer/npm build step | Install log/build; `6d05b74…` | None |
| 5 | Frontend compiles and is served | PASS | C.1 asset build; C.2 browser pages render | Install log + browser; `6d05b74…` | None |
| 6 | Secure credential generation | PASS | C.1 modes/independence; R1 rotation | Security check; `6d05b74…` | Rotated old values remain in historical transcript |
| 7 | PostgreSQL init, roles, SCRAM, peer admin | PASS | C.1 security verification; final `cmms_app` role re-check | DB check; `6d05b74…` | None |
| 8 | Migrations + seeders succeed | PASS | C.1 17 migrations + seed | DB check; `6d05b74…` | None |
| 9 | Seed counts and integrity | PASS | C.1 seed checks; C.2 post-run accounting preserves seed | DB check; `6d05b74…` | Acceptance DB now also has acceptance records (documented) |
| 10 | Health endpoint `/up` 200 | PASS | `/up` 200 on 8083 (and operational 8080-8082) | Live check; `6d05b74…` | None |
| 11 | Active demo logins + inactive rejection | PASS | C.2 browser | Browser; `6d05b74…` | None |
| 12 | RBAC server-side | PASS | C.2 browser 403/419; Authorization/Phase3Access tests | Browser + automated; `6d05b74…` | None |
| 13 | Core workflows | PASS | C.2 browser plan transitions, readings, WO lifecycle, spares; Phase3Access/Report/Csv tests cover editing | Browser + automated; `6d05b74…` | Editing verified by automated tests, not browser |
| 14 | Dashboard, reports, CSV, audit | PASS | C.2 browser pages/CSV/audit; ReportTest/CsvExportTest/AuditLogTest incl. filters, role scope, detail, redaction | Browser + automated; `6d05b74…` | Browser filters not clicked; filters covered by automated tests |
| 15 | Full regression on isolated `cmms_test` | PASS | C.1 two runs 321/1511 | Automated; `6d05b74…` | Not repeated in closure |
| 16 | Dependency security audits | PASS | C.1 composer complete/production + npm production zero | Audit logs; `6d05b74…` | Operational apps not yet rebuilt with patched lockfile |
| 17 | No unexpected browser/app errors | PASS | C.2 browser logs; zero 500/JS errors | Browser; `6d05b74…` | None |
| 18 | Safe cleanup | PARTIAL | Cleanup inventory prepared; deletion explicitly deferred by current instruction | Process; N/A | Deferred pending separate authorization |

### 10.2 Updated 22-item C.2 matrix

| # | Item | Status | Evidence | Type / revision | Limitations |
|---|---|---|---|---|---|
| 1 | Genuine fresh installation at approved revision | PASS | C.1 | Install; `6d05b74…` | None |
| 2 | Secure install (least privilege, SCRAM, secrets, `cmms_app`) | PASS | C.1 + final role check | Security/DB; `6d05b74…` | None |
| 3 | Full automated regression twice | PASS | C.1 321/1511 x2 | Automated; `6d05b74…` | Not repeated |
| 4 | APP_KEY rotation remediation | PASS | Runtime vs protected `MATCH`; no previous key | Config digest check; `6d05b74…` | Rotated old key remains in transcript storage |
| 5 | Guest redirect / inactive rejection | PASS | C.2 browser | Browser; `6d05b74…` | None |
| 6 | Four active logins | PASS | C.2 browser | Browser; `6d05b74…` | None |
| 7 | Logout invalidation + cookie replay rejected | PASS | C.2 browser; final sessions/remember 0 | Browser + DB; `6d05b74…` | None |
| 8 | CSRF tokenless POST 419 | PASS | C.2 browser | Browser; `6d05b74…` | None |
| 9 | Chief privileges | PASS | C.2 browser 200 privileged pages | Browser; `6d05b74…` | None |
| 10 | Technician scope + foreign WO 403 | PASS | C.2 browser | Browser; `6d05b74…` | None |
| 11 | Viewer read-only | PASS | C.2 browser 403 mutations, readable audit/reports | Browser; `6d05b74…` | None |
| 12 | Plan create/activate/deactivate as Chief | PASS | C.2 browser + DB audits | Browser + DB; `6d05b74…` | None |
| 13 | Invalid plan prerequisite rejection | PASS | C.2 browser (302, unchanged, no audit, no 500) | Browser + DB; `6d05b74…` | Plans show does not render `$errors`; evidenced by state/audit |
| 14 | Asset + meter reading accepted/rejected | PASS | C.2 browser + DB | Browser + DB; `6d05b74…` | None |
| 15 | Spare create/receipt/issue/adjust/rejections | PASS | C.2 browser + DB ledger | Browser + DB; `6d05b74…` | None |
| 16 | Work-order full lifecycle + closed rejection | PASS | C.2 browser + events/audits | Browser + DB; `6d05b74…` | Submit check reconciled via persisted state |
| 17 | Reports + CSV + audit with acceptance data | PASS | C.2 browser + automated Report/Csv/Audit tests; audit detail closure check | Browser + automated; `6d05b74…` | None |
| 18 | Desktop/mobile/light/dark + no JS errors/500 | PASS | C.2 browser light/dark/mobile light; closure mobile dark + audit detail | Browser; `6d05b74…` | Old 10C.3B dark screenshots superseded by current-revision checks |
| 19 | DB accounting and preserved seed | PASS | Post fingerprints, counts, audits, triggers, constraints | DB; `6d05b74…` | None |
| 20 | Operational preservation | PASS | Dev/deploy fingerprints, IDs, volumes, health, deployment HEAD/status | Read-only check; operational (older apps) | Operational apps are not the acceptance revision |
| 21 | Retry and failed-install preservation | PASS | Retry `f2ea20b…` counts/fingerprint; `cmms10c2-db-1` stopped | Read-only check | Preserved pending authorization |
| 22 | Secret containment | PASS | Consolidated 59-value/8-root scan 0 hits; earlier scans reused | File-fed scan; accumulated docs/evidence | Rotated historical values unavailable; binaries/transcripts not scanned; not forensic erasure |

## 11. Credential-containment limitations

- File-fed scans covered all available protected values (6 env files, 34
  secrets files, 59 distinct values) across 308 text files in docs and retained
  evidence; 0 hits.
- Unavailable: `APP_PREVIOUS_KEYS` (unset) and deployment `APP_KEY` (not in its
  `.env`).
- Rotated/historical values no longer present in any protected file cannot be
  enumerated; historical transcripts still hold superseded values.
- Binary images (28 across scan roots after closure) are not text-scanned;
  terminal scrollback and transcripts are outside file coverage.
- Containment is demonstrated, not forensic erasure.

## 12. Acceptance installation vs operational application versions

- The verified acceptance installation (`cmms10c3accept`, port 8083, revision
  `6d05b74…`) uses the patched lockfile and all Phase 10C corrections.
- The running operational applications (ports 8080/8081; retry 8082) remain on
  their previously built dependencies at deployment HEAD `639af064…`; they were
  only read-only verified and were not rebuilt or released.
- Operational release alignment has **not** been completed. Public HTTPS
  deployment (TC20) has **not** been completed.

## 13. Remaining Phase 10D and Phase 11 responsibilities

- Phase 10D: release alignment of operational/deployment apps to the accepted
  revision, including dependency rebuild under separate approval; final
  Phase 10C Git checkpoint/commit and authorised cleanup.
- Phase 11: HTTPS/Secure cookies/HSTS/proxy configuration, CSP tightening,
  TC20 public hostname/second-device verification, and any deployment release
  governance.

## 14. Cleanup readiness inventory (nothing deleted)

| Resource | Recommendation | Rationale |
|---|---|---|
| `cmms10c3accept` (containers, volume, directory, evidence) | Retain until TC19/Phase 10C sign-off | Preserves acceptance data/evidence |
| `cmms10c2retry` (containers, volume, directory) | Retain until separately authorised | Preserved previous installation |
| Original failed `cmms10c2` (stopped `cmms10c2-db-1`, `cmms10c2_pgdata`) | Retain until separately authorised | Preserved failure evidence |
| Failed/test fixtures from 10C.2C (containers/volumes if any remain) | Candidate for removal after authorization | Disposable staging only |
| Temporary browser/MCP profiles, `/tmp/opencode/acc`, scratch copies | Candidate for removal after authorization | Transient, no required evidence |
| Evidence directories (`evidence-10c3b*`, `evidence-10c3c1`, `evidence-10c3c2`, `evidence-10c3verify`) | Retain until final checkpoint and review | Traceability required |
| Operational dev/deploy stacks and deployment repo | Retain; do not delete | Production/development environments |

## 15. Documentation and evidence

- New: `docs/phase-10c-completion-report.md`.
- Updated: `docs/phase-10c-3c-2-completion-report.md`,
  `docs/phase-10c-progress.md`, `docs/decision-log.md`.
- Preserved unchanged: `docs/phase-10c-3c-1-completion-report.md`, all earlier
  failure/recovery/remediation reports, lecturer materials and requirements docs.
- Closure evidence: `/home/zensworth/laravel/clean-install/evidence-10c3c2/`
  (`consolidated-secret-scan.txt`, `fingerprint-definitions.txt`,
  `app-key-safety-final.txt`, `targeted-mobile-dark-audit.*`, `final-*`
  preservation/identity files, `acceptance-*` accounting, `screens/` now 18
  current-revision images, `scripts/`).

## 16. TC19 acceptance and technical closure status

- Every mandatory TC19 criterion (clean checkout reproducing build → migrate →
  seed → login → workflow) is **PASS** on `6d05b74…`, with all security,
  regression, browser, database and preservation evidence intact.
- **TC19 is formally accepted within the verified clean-installation, security
  and functional scope. Phase 10C technical scope is complete.**
- Deferred housekeeping (not a TC19 product-criterion failure): authorised
  resource cleanup (original readiness-matrix item 18) and the final Phase 10C
  Git checkpoint.
- Still pending and not claimed: operational release alignment, public HTTPS and
  TC20, and Phase 10D (not started).
- No application defects or unexplained preservation drift were found.
