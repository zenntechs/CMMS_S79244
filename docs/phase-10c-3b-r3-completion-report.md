# Phase 10C.3B-R3 — Targeted Dependency Security Remediation

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.3B-R3 — Composer runtime advisory remediation and compatibility verification
**Date:** 12 December 2026
**Verdict:** **PASS for the R3 scope.** All 19 previously reported Composer runtime
advisories are resolved by six targeted package updates. Composer validation,
production and complete audits, npm production audit, image build, PHP 8.4
platform checks and focused compatibility tests all pass. Full regression and
browser acceptance remain deferred. TC19 remains not accepted.

No application source, test, migration, constraint, operational environment,
deployment file or credential was changed. No commit or push was performed.

## 1. Approved baseline reconciliation

- Development HEAD and origin/main:
  `f2ea20bdd9937992bf94e495fb03bfcd485475e2`.
- Exactly the eight expected accumulated changes were present before R3:
  the R2 controller and test, the four earlier completion reports, the progress
  log and the decision log.
- `composer.json` was unchanged from the committed baseline.
- R2 controller SHA-256
  `f17e274706bdd2cfa1468c7044a661a393275f5e67b66f76ce4ef4cc78650cd4`
  and test SHA-256
  `f43b44005ec4b2ae6ccfb302d020714f2f3bad9603b424954690d0b0ba306f88`
  were re-verified after R3.

## 2. Fresh Composer audit before remediation

`composer audit --locked` (Composer 2.9.5) reported **19 advisories affecting 4
packages: 16 medium, 3 low, 0 high, 0 critical** — unchanged from the accepted
10C.3B findings. All four packages are in the runtime `packages` section, not
`packages-dev`.

| Package | Installed | Advisories | Affected ranges |
|---|---:|---:|---|
| `laravel/framework` | `v13.44.1` | 10 medium | `>=13.0.0,<13.46.0`, plus `<12.77.0`, `<12.76.0`, `<12.75.0`, and `>13.19.0,<13.45.0` |
| `guzzlehttp/guzzle` | `8.5.2` | 2 medium, 2 low | `>=8.0.0,<8.6.4`, `>=8.0.0,<8.6.1`, `>=8.0.0,<8.5.5`, `>=8.0.0,<8.5.4` |
| `league/commonmark` | `2.10.7` | 2 medium, 1 low | `<=2.10.8`, `>=2.6.0,<2.10.8`, `>=2.0.0,<2.10.8` |
| `nesbot/carbon` | `3.15.1` | 2 medium | `>=2.0.0,<=3.15.1`, `>=1.25.0,<=3.15.1` |

Advisory identifiers:

- Laravel: `PKSA-t3j2-z489-s8s7`, `PKSA-3hwq-8887-7jyg`,
  `PKSA-5dj2-fd25-jhbd`, `PKSA-wc5q-4dzj-9kcd`, `PKSA-xdzw-wz88-g4fr`,
  `PKSA-h3t8-9js4-fnmt`, `PKSA-d6ry-5qks-bts3`, `PKSA-8xww-thk8-8pd2`,
  `PKSA-72qz-99bg-gc1h`, `PKSA-9k58-88tz-n56v`.
- Guzzle: `PKSA-3vmw-783p-b41f` (low), `PKSA-qbjw-g7cw-56zd` (low),
  `PKSA-kv5x-nfzp-zykx` (medium), `PKSA-3rbx-zm6m-g9fw` (medium).
- CommonMark: `PKSA-2bmm-q557-5vc9` (medium), `PKSA-m1cp-gj4q-vmzp` (low),
  `PKSA-r8hh-2rbv-9n38` (medium).
- Carbon: `PKSA-f7y1-63y2-26n7` (medium, CVE-2026-141398),
  `PKSA-4m8w-st5d-6d84` (medium, CVE-2026-140253).

Machine-readable findings are retained in `composer-audit-pre.json`.

## 3. Resolution strategy

A plain `--with-dependencies` update proposed 29 unrelated Symfony and polyfill
updates. The approved approach was therefore:

- explicit minimum patched versions for the four affected packages;
- `--with-dependencies --minimal-changes` to keep every unrelated package at its
  currently locked version;
- `--no-install` so only the reviewed lockfile was produced in isolation.

The dry run and the actual resolution both proposed exactly **6 updates, 0
installs, 0 removals**. `composer.json` was preserved: its `laravel/framework`
constraint `^13.17` already permits the secure 13.46.0 release.

## 4. Exact package changes

| Package | Previous | New | Type | Reason |
|---|---:|---:|---|---|
| `laravel/framework` | `v13.44.1` | `v13.46.0` | Direct runtime | Minimum version clearing all 10 framework advisories |
| `guzzlehttp/guzzle` | `8.5.2` | `8.6.4` | Transitive runtime | Minimum patched version clearing all 4 Guzzle advisories |
| `guzzlehttp/promises` | `3.1.0` | `3.2.0` | Transitive runtime | Required by the updated Guzzle resolution |
| `guzzlehttp/psr7` | `3.5.0` | `3.6.1` | Transitive runtime | Required by the updated Guzzle resolution |
| `league/commonmark` | `2.10.7` | `2.10.9` | Transitive runtime | Minimum patched version clearing all 3 CommonMark advisories |
| `nesbot/carbon` | `3.15.1` | `3.15.2` | Transitive runtime | Minimum patched version clearing both Carbon advisories |

Package count remains 115 in each of `packages` and `packages-dev` combined; there
were no additions or removals. The lockfile content hash is unchanged
(`0e7177e32608efe7abecbf2677ddf09d`), confirming `composer.json` compatibility.

Compatibility requirements of the updated packages remain compatible with the
project platform: Laravel requires PHP `^8.3`; Guzzle, promises and PSR-7 allow
`^7.4 || ^8.0`; CommonMark allows `^7.4 || ^8.0`; Carbon requires `^8.1`. Laravel
remains within 13.x.

## 5. Composer validation and audits

| Check | Result |
|---|---|
| `composer validate --no-check-publish` | Valid, exit 0 |
| Complete `composer audit --locked` | 0 advisories, exit 0 |
| Production `composer audit --locked --no-dev` | 0 advisories, exit 0 |
| Lockfile consistency | 6 intended updates, no additions/removals, unchanged content hash |

Both audits print “No security vulnerability advisories found.” Evidence is in
`composer-validate.txt`, `composer-audit-complete.json`,
`composer-audit-production.json` and `composer-audit-human.txt`.

## 6. npm production audit

`npm audit --omit=dev` against the existing `package-lock.json`: **0
vulnerabilities**, exit 0. No npm dependency was upgraded or otherwise changed.

## 7. Isolated environment and image build

- Directory:
  `/home/zensworth/laravel/clean-install/CMMS_S79244-10c3br3`; no prior
  project resources existed.
- Snapshot: `git archive` of `f2ea20b…` plus the accepted R2 controller and test
  files and the R3 `composer.lock`. This is not a genuine clone of a committed R3
  revision; provenance and hashes are in `source-provenance.txt`.
- Independent synthetic credentials generated locally; no operational secret
  was copied.
- Fresh `cmms10c3br3_pgdata` volume; only the `db` service and one-off `test`
  service ran. The application service was not started and no host port was
  published (`5432/tcp` is container-internal).
- The test service received only `cmms_test_password`; the test identity
  connected to `cmms_test` and was **DENIED** access to `cmms`.
- The development image built successfully from the committed Dockerfile and
  updated lockfiles (`cmms10c3br3-test`, exit 0).

Platform verification in the actual test container:

- PHP **8.4.28**; Composer platform configuration is `8.4.27`.
- `vendor/autoload.php` platform check passed.
- Required extensions present: `pdo_pgsql`, `pgsql`, `mbstring`, `intl`,
  `bcmath`, `zip`, `openssl`, `tokenizer`, `ctype`, `json`, `session`, `filter`,
  `hash`, `pcre`, `reflection`, `spl`.
- The image contains the intended versions: Laravel `v13.46.0`, Guzzle `8.6.4`,
  promises `3.2.0`, PSR-7 `3.6.1`, CommonMark `2.10.9`, Carbon `3.15.2`.

## 8. Focused compatibility tests

Run with `APP_ENV=testing`, `DB_DATABASE=cmms_test` and `DB_USERNAME=cmms_test`.

| Suite | Tests | Assertions | Exit |
|---|---:|---:|---:|
| `AuthenticationTest` | 7 | 35 | 0 |
| `MaintenancePlanActivationTest` | 6 | 57 | 0 |
| `WorkOrderLifecycleTest` | 26 | 130 | 0 |
| `AuditLogTest` | 13 | 36 | 0 |
| **Total** | **52** | **258** | **0** |

Zero failures, errors, warnings or skips. The complete regression was not run;
the expected combined suite count is 321 tests.

## 9. R2 correction preservation

The accepted `PlanActivationController` fix and six new activation tests are
byte-identical to R2 by SHA-256. No application source or test file was changed
in R3. The targeted activation tests still pass under the updated framework and
Guzzle versions.

## 10. Existing installation preservation

`cmms10c2retry` was not rebuilt, restarted or mutated:

- Complete fingerprint `060c612c…a756b5`; auth-excluded fingerprint
  `8d589f7f…be989` — exact R1/R2 values.
- 9 maintenance plans, 7 work orders, 13 audits, 17 meter readings, 13 spare
  movements, SP-001 `12.00`, SP-002 `6.00`.
- Rotated demo credentials, database credentials and `APP_KEY` untouched.
- The original failed `cmms10c2` installation remains stopped and unhealthy.

## 11. Operational preservation

| Check | Result |
|---|---|
| Dev complete / auth fingerprint | `6cec5f8d…33e5c` / `a3f0ca8e…e3c453` — exact |
| Deploy complete / auth fingerprint | `4256a40d…f0678c` / `9b6fbe4d…9917ebb` — exact |
| Dev DB ID / deploy DB ID | `acc9da5575d2` / `7bbf69a56310` — unchanged |
| SP-001 | `10.00` in both |
| App DB users | `cmms_app` in both |
| Operational containers | healthy; `/up` 200 on 8080 and 8081 |
| Retry `/up` | 200 on 8082 |
| Deployment HEAD | `639af0647b3430c3c606f6941f37d3cbcba85600` |
| Deployment status hash / entries | `1c43370c…6e18` / 14 — exact |
| Development HEAD / origin | `f2ea20b…` — unchanged |

The operational applications still run their previously built vendor
directories. **Operational dependencies are not claimed to be patched**;
release alignment remains a later task.

## 12. Credential containment and cleanup

A reviewed 61-pattern, file-fed scan compared available development, retry,
failed-install and new disposable secrets (database passwords, demo passwords,
`APP_KEY`) plus current password hashes against the changed source and lockfiles,
accumulated documentation and retained R3 evidence before the disposable
credentials were deleted. No exact match was found. After the R3 documentation
was completed, a final 46-pattern scan of the remaining preserved credentials
and password hashes also found no match. Coverage limitation: the failed
installation's database is stopped, so its user hashes could not be queried (its
credential files were included where present), and the deleted disposable
credentials could not be re-scanned after deletion.

After verification, resources labelled `com.docker.compose.project=cmms10c3br3`
and the exact R3 directory were removed: all three volumes, the network, the
database container and the project test image. Zero labelled resources remain.
Evidence is retained outside `/tmp`; both clean-install environments and all
operational resources were preserved.

## 13. Changed files

- `composer.lock`
- `docs/phase-10c-3b-r3-completion-report.md` (this report)
- `docs/phase-10c-progress.md`
- `docs/decision-log.md`

All earlier reports and the R2 controller/test remain unchanged. No
`composer.json`, application source, test, migration, constraint, route, view,
deployment file or operational file changed.

## 14. Remaining limitations

- The full 321-test combined regression is deferred to the acceptance retry from
  the combined committed checkpoint.
- Browser acceptance of the corrected activation/deactivation workflow is
  deferred; TC19 remains unaccepted.
- Operational applications still use their previously installed dependencies;
  release alignment is not performed here.
- npm development dependencies were outside R3 scope; only the production audit
  was required and passed.
- Future advisories require fresh audits; this result reflects the advisory
  database at the time of execution.

## 15. Readiness for the combined corrective checkpoint

R3 is complete. The development repository now contains the accepted R2
correction, its tests, the R3 lockfile update and all documentation. The next
approved step is a combined corrective Git checkpoint, followed by the full
321-test regression in a fresh disposable clone and only then browser acceptance
and TC19 reconsideration.
