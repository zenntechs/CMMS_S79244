# Phase 10A.2A — Dependency Security Remediation Report

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10A.2A — Dependency security remediation (development)
**Parent checkpoint:** `bfce812c2ff2dc0c3f651bfeb498cf7a28a81b65`
**Status:** COMPLETE — pending review and explicit checkpoint approval
**Date:** 5 December 2026

## 1. Verdict

**PASS.** The confirmed Laravel framework advisory was resolved with the smallest
compatible secure patch update. Only `laravel/framework` changed; `composer.json`,
application source, security middleware, configuration, session settings, CSP and
operational data were untouched. The approved 306 / 1425 regression baseline was
preserved.

## 2. Verified advisory

- Package: `laravel/framework`
- Installed before: `v13.43.0`
- Advisory: `PKSA-7567-ypy7-f3yn` / `CVE-2026-142610`
- Source: GitHub Advisory `GHSA-c25c-x5r7-2v5m`
- Title: Laravel numeric validation can exhaust resources via extreme exponent input
- Severity: high
- Affected range: `>=13.0.0,<13.44.1` and `<12.74.0`
- Patched range: `>=13.44.1` (12.x: `>=12.74.0`)
- Relevance: the application uses `numeric` validation on maintenance-plan,
  meter-reading, work-order and spare-movement requests, so the advisory is
  relevant to authenticated operational forms.

The current locked audit reproduced the Phase 10A.1 finding without discrepancy.
The deployment lock remains older and its separate six-advisory profile was not
changed.

## 3. Version change

- Previous: `laravel/framework` `v13.43.0`
- New: `laravel/framework` `v13.44.1`
- `composer.json` unchanged (`^13.17` constraint already permitted the patched release)
- No Laravel major upgrade; no unrestricted update.

`v13.44.1` was selected as the lowest available release at or above the advisory's
patched threshold. `v13.45.0` was available but not needed.

## 4. Changed packages

Exactly one package changed:

| Package | Previous | New | Reason |
|---|---|---|---|
| `laravel/framework` | `v13.43.0` | `v13.44.1` | Directly affected by `CVE-2026-142610`; smallest secure patch |

No supporting dependency was added, removed or upgraded. The lockfile diff also
reflects the framework package's own updated source reference, timestamp and
suggested-development constraint metadata.

## 5. Composer audit before/after

- Before: 1 advisory affecting 1 package — the high Laravel advisory above.
- After (`composer audit --locked`): **No security vulnerability advisories found.**
- No new advisory was introduced.
- Deployment composer audit was not changed and was not used as a substitute for
  the development result.

## 6. Composer validation and lock consistency

- `composer validate`: **`./composer.json is valid`**
- `composer install --dry-run`: **Nothing to install, update or remove**
- Platform verification: passed for the locked package set; container PHP 8.4.28,
  configured platform PHP 8.4.27, Laravel 13.44.1 compatible.
- Installed framework version: `v13.44.1`.
- Lockfile checksum before: `45b0966f137bcb51eb0b5d36f0faeb9a0e7a116574b2a4b6b5e5ed9725c92adf`
- Lockfile checksum after: `4b8ccee4b464da04941c7389880263ed04bb27efb9fa991d2221107b86edcaec`

## 7. npm production audit

`npm audit --omit=dev`: **0 vulnerabilities**.

## 8. Test results

Focused regression covering authentication, authorization, maintenance plans,
meter readings, work-order lifecycle/closure, spare movements, stock idempotency,
reports, CSV exports, audit logging and security hardening:

- **156 passed / 752 assertions**

Full regression against `cmms_test` only:

- **306 passed / 1425 assertions**

The approved baseline is unchanged. No new test was added because the advisory is a
resource-exhaustion issue and no safe, non-destructive application contract could
be asserted beyond existing numeric validation coverage. No resource-exhaustion
attack was performed against either website.

## 9. Pint, build, browser and health

- Laravel Pint: **PASS** (no PHP source changed).
- Vite production build: **PASS**; CSS/JS asset names unchanged.
- Minimal browser smoke at 1280×720:
  - Chief Engineer, Technician and Viewer all logged in successfully.
  - Dashboard and work-order registry returned HTTP 200 for all three roles.
  - No console/page errors and no page-level horizontal overflow.
- Development `/up`: **HTTP 200**.
- Security headers and CSP remain present and unchanged in development.

## 10. Database preservation

Complete fingerprints excluding `remember_token`, before and after: identical.

- Development:
  `e75a5211b6bbc0b85fcbde17b55f66f39880593c42666d08af58654e89ae00bf`
- Deployment:
  `0843aec3816e600173a93ab18db5d08bce98b0145f2dde847721f4db27b7821c`

- Development migrations: 17.
- `stock_movement_requests`: 0.
- Exactly one synthetic development audit record; record 6 is
  `test.variants|test`; audit total 6.
- Deployment synthetic audit records: 0.
- `SP-001`: 10.00 in both databases.
- `audit_events_append_only` active (`tgenabled = O`) in both databases.
- No migration, seeder or operational write was run.

## 11. Deployment preservation

- HEAD: `639af0647b3430c3c606f6941f37d3cbcba85600`
- Status hash: `7003c1dec26f058109330b327f0aa73b6889d2a9a98eac4a0a69c8811c7e98a3`
- All 10 working-tree entries preserved.
- Deployment source and dependencies were not modified.
- Deployment application and database remained healthy.

## 12. Changed files

Expected total after documentation: **4**.

Modified:

- `composer.lock`
- `docs/decision-log.md`

Added:

- `docs/phase-10-progress.md`
- `docs/phase-10a-2a-completion-report.md`

No `composer.json`, application PHP, Blade, frontend asset, environment file,
migration, test, route, policy, middleware or configuration change. No vendor
files are tracked.

## 13. Rollback procedure

> **Emergency recovery only.** Restoring the previous lockfile reinstates
> `laravel/framework` v13.43.0 and therefore **reintroduces `CVE-2026-142610`**.
> Only roll back if the patched release causes a verified regression that cannot be
> fixed forward, and re-plan the security patch immediately afterward.

1. Restore the approved previous lockfile from the parent checkpoint
   (`bfce812c2ff2dc0c3f651bfeb498cf7a28a81b65`): `git checkout bfce812 -- composer.lock`
   or copy the preserved pre-change lockfile.
2. Run `composer install` to restore `laravel/framework` v13.43.0 in the vendor
   volume.
3. Re-run `composer validate`, `composer install --dry-run`, the focused tests and
   the full regression; confirm framework v13.43.0.
4. No database rollback is required; no schema or operational data changed.
5. Do not revert `composer.json`; it was not modified.
6. Record the rollback reason and schedule a corrected patch; do not leave the
   vulnerable version in place indefinitely.

## 14. Remaining security blockers

Carried forward unchanged:

- Published development database credential.
- Plaintext environment and recovery-snapshot exposure.
- File-permission remediation.
- Credential rotation and demonstration-account handling.
- PostgreSQL application superuser and ownership risks.
- Deployment Compose initialization-mount drift.
- PostgreSQL live-role/init credential reconciliation.
- Distinct session cookies and explicit session invalidation.
- Older deployment source and its six dependency advisories.
- HTTPS, Secure cookies, HSTS and trusted proxies.
- CSP hardening assessment.
- Clean-install `public/build` ownership.
- Final backup, restore and clean-install verification.

This task resolves only the development Laravel advisory. Deployment advisories and
all environment/credential items remain open.

## 15. Phase 10A.2B readiness

**Ready for Phase 10A.2B planning/execution only after approval.** Secure backups,
file-permission remediation and credential rotation must proceed as a separate
approval-gated task. No Phase 10A.2B, 10A.2C, 10A.2D, 10B, 10C, 10D or Phase 11
work has begun.
