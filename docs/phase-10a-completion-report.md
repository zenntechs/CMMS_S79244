# Phase 10A Completion Report

**Date:** 7 December 2026
**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244

**Verdict:** Phase 10A is functionally complete for the assignment scope, with
encrypted-backup execution and acceptance explicitly deferred to Phase 10B.
No Phase 10A.2D commit or push was made before this report.

## 1. Objective

Phase 10A secured the development and deployment environments before release
readiness: dependency advisories, backup permissions, credential handling,
PostgreSQL least privilege, reproducible provisioning, application keys, session
isolation and final security verification.

## 2. Work completed by sub-phase

| Sub-phase | Result |
|---|---|
| 10A.1 | Read-only environment preflight; separated projects/volumes confirmed, no PostgreSQL host port, risks catalogued. |
| 10A.2A | Patched the development framework within the existing major version; locked audit and regression passed. |
| 10A.2B.1 | Recovery backups, file permissions and dependency reinstall from the unchanged lockfile. |
| 10A.2B.2 | Database role password rotation, demonstration-account rehashing, session invalidation and historical redaction. |
| 10A.2C.2 | Least-privilege PostgreSQL roles, ownership transfer, hardened `pg_hba`/`pg_ident`, runtime `cmms_app`. |
| 10A.2C.3 | Reproducible provisioning scripts, permanent Compose separation, deployment container reconciliation, verified recovery. |
| 10A.2D | Independent APP_KEY rotation, distinct session cookies, targeted demonstration-password remediation, audits, regression and closeout. |

## 3. Final database security architecture

- `cmms` is the peer-mapped break-glass administrator; root peer access is denied.
- `cmms_owner` is NOLOGIN and owns the database, schema and objects.
- `cmms_migrator` is the only owner member, with `SET ROLE` default; it is not
  available to the application container.
- `cmms_app` is a login-only, membership-free runtime role with the approved
  per-table grants and column-limited `users` update.
- `cmms_test`/`cmms_test_owner` provide the isolated test path in development;
  deployment configures no test roles or test provisioning on fresh init.
- `pg_hba` uses peer-mapped admin for the `postgres` OS identity and SCRAM for
  local, loopback and TCP paths, with zero `trust` rules and zero parse errors.
- Fresh-volume initialization reproduces the architecture; existing-volume
  startup performs no password reset, ownership change, grant change, migration
  or seeding. The runtime-grant script is explicit and idempotent.

## 4. Credentials and application security

- Administrator, migrator, runtime and test credentials are separated; only
  database-required secrets mount into the database container. The application
  containers have no PostgreSQL or migrator secrets.
- Runtime and deployment credentials are independent; protected secret files are
  `0640` with the container `postgres` group (`70`) and no unintended host group.
- Independent `base64:` APP_KEYs were generated for development and deployment;
  `APP_PREVIOUS_KEYS` is unset, and no persistent encrypted application data was
  found that would block rotation.
- Session cookies are distinct (`cmms_s79244_dev_session` /
  `cmms_s79244_session`), `HttpOnly`, `SameSite=Lax`, host-only, with `Secure`
  disabled only for local HTTP.
- Session regeneration, logout invalidation, CSRF rejection, inactive-account
  denial, role restrictions and cross-environment isolation were verified.

## 5. Incidents and remediation

Two credential-exposure incidents occurred across Phase 10A and were handled by
targeted rotation with no credential values recorded in Git:
Phase 10A.2C.2 exposed development demo and database runtime/migrator/test
credentials; Phase 10A.2D exposed the ten demonstration-account passwords after
APP_KEY rotation. In both cases exactly the affected credentials were rotated,
old values were rejected, replacements verified, sessions/remember tokens
invalidated, and the suite rerun. Rotation does not remove the historical
appearances from retained tool output or session history.

## 6. Verification evidence

- Four accepted operational fingerprints match the current accepted baseline:
  development complete
  `6cec5f8dcd6e32c78ce73affb4651d3bbacdfa46fd85b5406c7b530f35d33e5c`
  and auth-excluded
  `a3f0ca8e59c5e988822dfbdf4c4c5a61f7938b1b8a4be81ccc15041a78e3c453`;
  deployment complete
  `4256a40dc27d1f5683e9160f38edc69a85b39cc50c783771a34de9d150f0678c`
  and auth-excluded
  `9b6fbe4d50ab7f30fbebf3535736b23b048a3e9dde44c72379fc4e7aa9917ebb`.
- Migrations 17/16; audits 6/5; synthetic audit record 6 once in development and
  zero in deployment; `stock_movement_requests` 0 rows/absent; `SP-001` 10.00 in
  both; five integrity triggers and zero invalid constraints in both.
- Database container IDs and volume identities unchanged throughout the final
  phases.
- Four operational containers healthy; both `/up` endpoints return HTTP 200.
- Full suite passes **306 tests / 1425 assertions** against `cmms_test` only.
- `composer audit --locked` and `npm audit --omit=dev` report no advisories.
- Both applications connect as restricted `cmms_app`; administrative peer
  recovery remains available.

## 7. Backup encryption status

The GPG symmetric workflow is documented and ready for user-assisted execution,
but encryption, decryption verification and isolated restore acceptance have not
yet been completed. Original plaintext recovery artifacts remain preserved at
`0700`/`0600`. This item is **pending** and belongs with Phase 10B acceptance.

## 8. Remaining risks and deferred work

- Execute and accept encrypted backups (Phase 10B).
- Final Phase 10C clean-install/acceptance tasks, including verification that the
  documented external development Compose configuration reproduces from a fresh
  clone.
- Production HTTPS, `Secure` cookies, trusted proxies, HSTS and CSP tightening
  (Phase 11).
- Replace the older deployment source with the accepted development release and
  remediate its dependency advisories (Phase 11).
- Decide the future of the pre-existing deployment `cmms_test` database under a
  separately approved operational change.

## 9. Phase 10A closure

Phase 10A met its practical security objectives: least-privilege database access,
reproducible provisioning, separated secrets, rotated application keys, isolated
sessions, audited dependencies, verified regression and documented residual risk.
The only open Phase 10A security action is encrypted-backup completion, which is
explicitly carried into Phase 10B and is not claimed as complete.
