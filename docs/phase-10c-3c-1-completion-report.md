# Phase 10C.3C.1 — Final Clean Installation and Full Regression

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.3C.1 — Genuine fresh installation, security verification and complete automated regression
**Date:** 12 December 2026
**Verdict:** **PASS for the installation and regression scope.** The genuine
GitHub clone installed successfully, the fresh seed and security checks passed,
and the complete suite passed twice: 321 tests / 1511 assertions in normal order
and 321 / 1511 in randomized order with seed 424242. One credential-containment
exception involving the disposable acceptance `APP_KEY` occurred during internal
evidence capture; it was remediated by redaction and key rotation, and both full
suites were rerun against the rotated key. No operational credential was
involved. Browser acceptance, TC19 acceptance, operational rebuilds, commits and
pushes were not performed.

## 1. Baseline and genuine clone

- Development repository: `/home/zensworth/laravel/dev/CMMS_S79244`.
- Branch `main`; local HEAD and `origin/main` both
  `6d05b7485ed81e80ae18f1059f437295e223fcdd`.
- Development working tree: clean.
- Remote: `git@github.com:zenntechs/CMMS_S79244.git` (SSH form of the approved
  GitHub repository).
- Clone URL: `https://github.com/zenntechs/CMMS_S79244.git`.
- Clone directory: `/home/zensworth/laravel/clean-install/CMMS_S79244-10c3-accept`.
- Checked out revision `6d05b7485ed81e80ae18f1059f437295e223fcdd` on branch
  `main`; tracked worktree clean.
- The clone contained no copied `vendor/`, `node_modules/`, `public/build/`,
  `.env` or `secrets/` tree. The environment and credentials were generated
  independently in the clone.
- Clone provenance and lockfile hashes are retained in
  `evidence-10c3c1/clone-provenance.txt`.

## 2. Installation procedure and results

The committed README and installer documentation were followed without an
undocumented source workaround.

1. `scripts/install/generate-credentials.sh` generated independent credentials
   and `APP_KEY`; it reported `PASS`.
2. Non-secret installation values were set to project `cmms10c3accept`, port
   `8083`, URL `http://localhost:8083`, `APP_DEBUG=false` and session cookie
   `cmms10c3accept_session`.
3. The development image built successfully from the committed Dockerfile.
4. PostgreSQL started and became healthy; migrations completed all 17
   migrations.
5. Runtime grants were applied through the committed grant script.
6. The seeder completed successfully.
7. The application started and became healthy.
8. `/up` and `/login` both returned HTTP 200.
9. The compiled Vite manifest and all referenced assets were verified.

The disposable acceptance application remains at
`http://localhost:8083` for the subsequent browser acceptance stage.

## 3. Docker resources, port and isolation

| Item | Result |
|---|---|
| Compose project | `cmms10c3accept` |
| Containers | `cmms10c3accept-app-1`, `cmms10c3accept-db-1` — both healthy |
| Application binding | `127.0.0.1:8083->80/tcp` only |
| PostgreSQL binding | `5432/tcp` inside the Compose network; no host port |
| Volumes | `cmms10c3accept_pgdata`, `cmms10c3accept_storage`, `cmms10c3accept_bootstrap-cache` |
| Application restarts | `0` |
| Database restarts | `0` |
| One-off test containers after regression | `0` |

No operational database volume, credential or source mount is used by the fresh
installation. The application mounts only its fresh storage and bootstrap-cache
volumes plus its own runtime secret.

## 4. PostgreSQL security and runtime privileges

- PostgreSQL: **18.7**.
- PHP: **8.4.28**.
- Laravel Framework: **13.46.0**.
- `APP_DEBUG=false`; session cookie is unique
  (`cmms10c3accept_session`).
- `APP_KEY` and all database credentials are independent of the development,
  deployment and retry environments.
- Secret directory is `0700`; files are `0600` on the host and staged as
  `0400` in `/run/cmms-secrets`. The readiness marker
  `.cmms-provisioned` is present.
- Final `pg_hba.conf`: zero trust rules and zero HBA parse errors. SCRAM is
  used for password authentication; `password_encryption` is
  `scram-sha-256`.
- Peer administrative recovery works (`psql -U cmms` as the `postgres` OS
  user); the observed current user is `cmms`.
- Application runtime identity is `cmms_app`; it is not a superuser and has no
  create-database, create-role or bypass-RLS attributes.
- `cmms_app` can connect to `cmms` but is **denied** access to `cmms_test`.
- `cmms_test` can connect to `cmms_test` but is **denied** access to `cmms`.
- Attempts by `cmms_app` to create/alter tables, create roles/schemas, drop or
  truncate tables, update or delete append-only audit/baseline rows, or update
  meter readings were denied.
- Grant attempts that require grant option either failed or produced a
  PostgreSQL `no privileges were granted` warning with no ACL change; the
  `users` ACL remained `cmms_owner` owner rights plus `cmms_app` SELECT only.
- Runtime and test services see only their own database secret. The seed
  service sees only the migration and demo-credential secrets.

## 5. Fresh schema and seed verification

| Check | Actual result |
|---|---:|
| Vessels | 1 |
| Assets | 10 across 8 subsystems |
| Maintenance plans | 8 |
| Calendar / running-hour / dual plans | 3 / 3 / 2 |
| Work orders | 6 |
| Spare items | 6 |
| Users | 5 (4 active, 1 inactive) |
| Application roles | 3 (`chief_engineer`, `technician`, `viewer`) |
| Migrations | 17 |
| Append-only / monotonicity trigger names | 5 (10 trigger rows) |
| Invalid constraints | 0 |
| Stock movement request ledger | 0 rows |
| Seed audit events | 5 |
| SP-001 quantity | 10.00 |

The five seed audits are the expected legitimate records: two
`plan.baseline_advanced`, two `work_order.closed` and one `spare.issued`.
There are no synthetic test audit records. All five generated demo passwords
matched their stored hashes using a file-fed check (5/5), and all five are
distinct.

The normal application fingerprint before testing was:

- Complete: `1a7e36729f567a84f28edd2a18462ee03c00e96d0735de6dfe9368d0dd0ed0c8`
- Authentication-excluded: `c46f6de99959df93b8724f364170504def76ec25a8175d98867b6538f5f5db8d`

## 6. Application and frontend health

- Application and database containers: healthy.
- `/up`: HTTP 200.
- `/login`: HTTP 200.
- Compiled Vite manifest present inside the application image.
- Manifest entries: 9; referenced frontend files: 9; all returned HTTP 200.
- No host `node_modules/`, `vendor/` or `public/build/` is used.
- Application binding is loopback-only on port 8083.
- No unexpected application or database restarts.
- No application workflow data was mutated before or during the browser-free
  verification.

## 7. Installed dependency versions

| Package | Installed |
|---|---:|
| `laravel/framework` | `v13.46.0` |
| `guzzlehttp/guzzle` | `8.6.4` |
| `guzzlehttp/promises` | `3.2.0` |
| `guzzlehttp/psr7` | `3.6.1` |
| `league/commonmark` | `2.10.9` |
| `nesbot/carbon` | `3.15.2` |

The Composer autoload platform check and `composer check-platform-reqs` against
the actual PHP 8.4.28 container passed.

## 8. Composer and npm audits

- `composer validate`: PASS.
- Complete Composer audit: **0 advisories**, exit 0.
- Production Composer audit (`--no-dev`): **0 advisories**, exit 0.
- `npm audit --omit=dev`: **0 vulnerabilities** (critical/high/moderate/low/
  info all zero), exit 0.
- No dependency was upgraded during this stage.

## 9. Full regression — normal order

- Command: documented `test` service (`php artisan test --compact`).
- Exit status: **0**.
- Tests: **321 passed**.
- Assertions: **1511**.
- Failures/errors/warnings/skips: **0 / 0 / 0 / 0**.
- PHPUnit duration: **96.16 s**.

## 10. Full regression — randomized order

- Command: `vendor/bin/phpunit --order-by=random --random-order-seed=424242`
  through the documented test service entrypoint.
- Random seed: **424242**.
- Exit status: **0**.
- Tests: **321 passed**.
- Assertions: **1511**.
- Failures/errors/warnings/skips: **0 / 0 / 0 / 0**.
- PHPUnit time: **01:44.484**.

An initial randomized harness invocation used `--entrypoint php`, which bypassed
the image entrypoint that resolves the test database secret. It produced
connection errors before any application test could run. That invocation was
discarded as an invalid harness setup, the documented entrypoint was used, and
the complete randomized suite was rerun successfully as recorded above. The
invalid log is retained only as harness evidence, not as a test result.

## 11. Post-regression database preservation

The fresh acceptance database fingerprint remained identical to its pre-test
fingerprint after both complete suites:

- Complete: `1a7e36729f567a84f28edd2a18462ee03c00e96d0735de6dfe9368d0dd0ed0c8`
- Authentication-excluded: `c46f6de99959df93b8724f364170504def76ec25a8175d98867b6538f5f5db8d`

Seed counts remained 1 vessel, 10 assets, 8 plans, 6 work orders, 6 spare
items, 5 users, 5 audits and 0 stock movement requests. SP-001 remained
`10.00`. The application and database remained healthy; `/up` remained HTTP 200;
one-off test containers were removed.

## 12. Operational environment preservation

| Check | Result |
|---|---|
| Development complete / auth fingerprint | `6cec5f8d…33e5c` / `a3f0ca8e…e3c453` — exact |
| Deployment complete / auth fingerprint | `4256a40d…f0678c` / `9b6fbe4d…9917ebb` — exact |
| Development DB ID | `acc9da5575d2` — unchanged |
| Deployment DB ID | `7bbf69a56310` — unchanged |
| Operational SP-001 | `10.00` in both |
| Operational database users | `cmms_app` in both |
| Operational containers | healthy |
| `/up` on 8080 and 8081 | HTTP 200 |
| Deployment HEAD | `639af0647b3430c3c606f6941f37d3cbcba85600` |
| Deployment status hash / entries | `1c43370c…6e18` / 14 entries |
| Deployment tracked files | 266 |

Operational applications, volumes, credentials and source were not modified or
rebuilt.

## 13. Existing retry and failed-install preservation

- `cmms10c2retry` remains at `f2ea20bdd9937992bf94e495fb03bfcd485475e2`.
- Complete fingerprint: `060c612c…a756b5`; authentication-excluded:
  `8d589f7f…be989`.
- Counts: 9 plans, 7 work orders, 13 audits, 17 readings, 13 spare movements.
- SP-001 `12.00`; SP-002 `6.00`.
- `/up` on 8082: HTTP 200.
- Rotated demo credentials and data remain unchanged.
- The original failed `cmms10c2` remains stopped (`exited`, unhealthy).

## 14. Secret containment

A file-fed scan was run over the completed documentation and sanitised retained
evidence using all available relevant credential sets: fresh acceptance,
development, deployment and retry credentials; `APP_KEY` values; demo passwords;
and live user password hashes. No credential value is printed.

- Pattern count: **51**.
- Targets: the development `docs/` tree and six retained `evidence-*`
  directories.
- Matches: **0**.
- Result: **PASS**.
- Evidence: `evidence-10c3c1/final-secret-scan.txt`,
  `final-secret-scan-hits.txt` and `secret-scan-targets.txt`.
- No operational credential was used or rotated.
- The acceptance credentials remain protected and available for the browser
  acceptance stage.
- Limitation: one internal diagnostic config dump briefly included the fresh,
  disposable acceptance `APP_KEY`. It was never an operational key. The
  evidence file was redacted, the synthetic key was rotated, the application
  container was recreated, and both complete regression runs were repeated
  against the new key. The previous value remains in historical transcript
  storage and cannot be forensically erased.

## 15. Documentation and evidence

- This report: `docs/phase-10c-3c-1-completion-report.md`.
- Progress log: `docs/phase-10c-progress.md`.
- Decision log: `docs/decision-log.md`.
- Sanitised evidence:
  `/home/zensworth/laravel/clean-install/evidence-10c3c1/`.

Documentation was changed only in the development repository. No commit or push
was performed.

## 16. Readiness for final browser acceptance

The fresh acceptance installation at `http://localhost:8083` is running,
healthy, seeded and preserved. The complete suite passes in both normal and
randomized order. TC19 remains unaccepted pending the browser acceptance stage.

Recommended next stage: repeat the 10C.3B browser/workflow acceptance against
`cmms10c3accept` using the credential-safe Playwright login method and the
rotated acceptance `APP_KEY`, then reconsider TC19.
