# Phase 10C.3A — Corrected Full Regression Retry

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.3A — corrected full regression in a disposable fresh clone
**Date:** 11 December 2026

**Verdict:** **PASS.** The exact corrected revision `f2ea20bdd9937992bf94e495fb03bfcd485475e2`
was cloned from GitHub into a disposable isolated environment. Focused tests
passed, the complete suite passed, and a second complete suite passed with
reproducible random ordering. All operational and installation environments were
preserved. Browser acceptance and TC19 remain pending.

## 1. Provenance and tested revision

- Repository: `https://github.com/zenntechs/CMMS_S79244.git`
- Clone: `/home/zensworth/laravel/clean-install/CMMS_S79244-10c3verify`
- Tested commit: `f2ea20bdd9937992bf94e495fb03bfcd485475e2`
- Parent: `ae9d9969a9eedb2f0a1a0f5bae2873748d9e6c30`
- The clone was made with `git clone --no-checkout`, then checked out detached at
  the approved revision. The tracked working tree was clean and no operational
  configuration was copied from the development repository.

## 2. Disposable verification environment

- Compose project: `cmms10c3verify`
- Directory: `/home/zensworth/laravel/clean-install/CMMS_S79244-10c3verify`
- Fresh empty PostgreSQL volume: `cmms10c3verify_pgdata`
- Independently generated synthetic credentials via
  `scripts/install/generate-credentials.sh`
- `COMPOSE_PROJECT_NAME=cmms10c3verify`, `APP_PORT=18083`,
  `APP_URL=http://localhost:18083`, `SESSION_COOKIE=cmms10c3verify_session`
- Only the database and one-off test services were started; the normal
  application service was never started.
- The test service publishes no host ports. The database publishes no host
  ports (`5432/tcp` is container-only); application port `18083` exists only in
  configuration because `app` was not started.
- No operational mounts or credentials were used.

## 3. Pre-test security and readiness

- PostgreSQL health: `healthy`; provisioning marker present, mode `600`, 21 bytes.
- Hardened authentication: `0` trust rules, `0` HBA parse errors, `8` HBA rules.
- Roles present: `cmms`, `cmms_migrator`, `cmms_app`, `cmms_test`; test roles are
  non-superuser and the test database exists.
- Test service: `APP_ENV=testing`, `DB_DATABASE=cmms_test`,
  `DB_USERNAME=cmms_test`, `DB_PASSWORD_FILE=/run/secrets/cmms_test_password`.
- Only `cmms_test_password` was mounted; no operational secret was mounted.
- Test identity connection to `cmms`: **denied** (`PDOException`); connection to
  `cmms_test`: allowed.
- PHPUnit, vendor dependencies and `tests/bootstrap.php` were present in the
  image.
- `.env.testing` was present with only `APP_ENV=testing`; `.env` was absent.
- The normal disposable `cmms` database contained `0` public tables before and
  after testing, fingerprint `a2e4822a98337283e39f7b60acf85ec9` in both cases.
- The test database started with `0` tables and was the only database exercised.

## 4. Focused verification

| Check | Result | Assertions | Exit |
|---|---|---:|---:|
| Complete `UserSeederTest` | 11 passed | 37 | 0 |
| Previously failing spare-movement method | 1 passed | 7 | 0 |

Both focused runs had zero failures, errors and PHPUnit warnings. No
`file_get_contents(/var/www/html/.env)` message occurred.

## 5. Complete regression — first run

Command:

```sh
docker compose -p cmms10c3verify --env-file .env -f compose.yaml \
  --profile ops run --rm test
```

- Tests: **315 passed**
- Assertions: **1454**
- Failures: **0**
- Errors: **0**
- PHPUnit warnings: **0**
- Skipped/incomplete: **0**
- Exit status: **0**
- Duration: **117.10 s**

The previously failing spare-movement report test is part of this complete run
and the suite passed. No test was excluded or weakened.

## 6. Complete regression — reproducible random order

Command:

```sh
docker compose -p cmms10c3verify --env-file .env -f compose.yaml \
  --profile ops run -T --rm test php artisan test --compact \
  --order-by=random --random-order-seed=424242
```

- Tests: **315 passed**
- Assertions: **1454**
- Failures: **0**
- Errors: **0**
- PHPUnit warnings: **0**
- Skipped/incomplete: **0**
- Exit status: **0**
- Duration: **108.57 s**
- Fixed random seed: **424242**

This satisfies the additional order-dependence verification requirement.

## 7. Comparison with previous executions

| Execution | Tests | Assertions | Failures | Warnings | Exit |
|---|---:|---:|---:|---:|---:|
| Previous operational baseline | 306 | 1425 | 0 | 0 | 0 |
| Failed clean-install run | 315 | 1447 | 1 | 291 | 2 |
| Corrected first complete run | 315 | 1454 | 0 | 0 | 0 |
| Corrected random-order run | 315 | 1454 | 0 | 0 | 0 |

The assertion count is the actual result of the corrected suite; it was not
forced to match the failed run. The warning classification is eliminated at
source by the test-only `.env.testing`; warnings were not suppressed.

## 8. Test isolation after execution

- Only `cmms_test` was exercised.
- Normal disposable `cmms` remained at `0` public tables with the same
  fingerprint before and after.
- `cmms_test` contained 20 public tables and 17 migrations after the suite.
- The test identity remained unable to connect to `cmms`.
- One-off test containers were removed; only `cmms10c3verify-db-1` remained
  running for the disposable environment.
- No credential values were printed in logs or command output.

## 9. Successful fresh-installation preservation

`cmms10c2retry` was not rebuilt or modified. Its accepted fingerprints remained
exact:

- Complete:
  `88a872c462b0f2ce5980e2a5062a61e14a7bed29be360ddaf8e87406f240e8a6`
- Authentication-excluded:
  `b1b282a2cbe34a0c8a7842b32e0cbb3c7109e5adc30a26c90fa79243e81283d4`

Seed counts unchanged: 1 vessel, 10 assets, 8 plans, 6 work orders, 6 spare
items, 5 users (4 active), 5 audits, 0 stock rows; SP-001 `10.00`, 17
migrations, 5 triggers, 0 invalid constraints. App/db healthy, `/up` HTTP 200
on `localhost:8082`, and the tracked clone remains clean at the old revision
`ae9d9969a9eedb2f0a1a0f5bae2873748d9e6c30`.

## 10. Original failed installation preservation

`cmms10c2-db-1` remains `exited` with id `0c496b92c1ea…`; its clone, network,
volume and credentials were not restarted, modified or reused.

## 11. Operational preservation

The four accepted operational fingerprints remained exact:

- Development complete
  `6cec5f8dcd6e32c78ce73affb4651d3bbacdfa46fd85b5406c7b530f35d33e5c`
- Development authentication-excluded
  `a3f0ca8e59c5e988822dfbdf4c4c5a61f7938b1b8a4be81ccc15041a78e3c453`
- Deployment complete
  `4256a40dc27d1f5683e9160f38edc69a85b39cc50c783771a34de9d150f0678c`
- Deployment authentication-excluded
  `9b6fbe4d50ab7f30fbebf3535736b23b048a3e9dde44c72379fc4e7aa9917ebb`

Also unchanged: dev DB `acc9da5575d2`, deploy DB `7bbf69a56310`, volumes,
runtime roles `cmms_app`, 17/16 migrations, 6/5 audits, SP-001 `10.00`, zero
invalid constraints, four healthy containers, `/up` 200 on 8081/8080,
deployment HEAD `639af0647b3430c3c606f6941f37d3cbcba85600` with status hash
`1c43370c…` and 14 entries, and development HEAD/origin at
`f2ea20bdd9937992bf94e495fb03bfcd485475e2` with a clean working tree.

## 12. Documentation and secret containment

Created this report and updated `docs/phase-10c-progress.md` and
`docs/decision-log.md`; all earlier reports are preserved. A file-fed scan
covered the changed documentation and all currently available operational,
failed-install, retry-install and new disposable credentials before deletion of
the new disposable credentials. Result: **PASS, 0 matches** across
3 changed documentation files and 51 collected values.

The deleted `cmms10c3r1` synthetic credentials were covered by the earlier
pre-cleanup scan (9 files, 51 values, 0 matches) and are no longer available for
this scan. No credential value is included in this report or the evidence logs.

## 13. Disposable cleanup

After the passing runs and scan, only the `cmms10c3verify` project resources were
removed after exact Compose-label verification.
The project directory and images were removed; zero residual containers, volumes,
networks or project images remain. Sanitised logs are retained outside the
project at
`/home/zensworth/laravel/clean-install/evidence-10c3verify`. Neither earlier
installation environment was deleted.

## 14. Remaining limitations

- Browser/workflow acceptance has not been performed.
- TC19 is not accepted.
- This phase proves automated regression and isolation, not visual or
  interactive acceptance.
- No source, test, operational file or installation was modified during this
  phase.

## 15. Phase 10C.3B readiness

Automated full-regression evidence is complete for the corrected revision. The
next stage may proceed to browser/workflow acceptance and the TC19 decision
after approval.
