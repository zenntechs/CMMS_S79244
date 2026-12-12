# Phase 10C.3B-R1 — Credential Containment Investigation and Remediation

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.3B-R1 — Isolated demo credential exposure investigation
**Date:** 11 December 2026
**Verdict:** **PASS for the R1 scope.** The exposed isolated demo credential was
confirmed, all five isolated demo passwords were rotated, old credentials were
proven rejected, browser workflow data was preserved and operational environments
were untouched. The original application-acceptance result remains **FAIL** and
TC19 remains **not recommended**.

No controller change, dependency upgrade, regression run, cleanup, commit, push
or Phase 10D work was performed.

## 1. Baseline verified

| Item | Value |
|---|---|
| Development HEAD / origin | `f2ea20bdd9937992bf94e495fb03bfcd485475e2` (both) |
| Retry clone HEAD / origin | `f2ea20bdd9937992bf94e495fb03bfcd485475e2` (both) |
| Retry clone working tree | clean |
| Retry app / DB | healthy / healthy; `/up` 200; port 8082 |
| Accumulated docs | the two 10C reports plus modified progress and decision logs |

## 2. Credential-like output classification

One shell line in the execution transcript began with
`columns=2 names=chief@cmms.test,` followed by a 64-character hexadecimal value.

Safe file-fed comparison established:

| Question | Result |
|---|---|
| Matches a valid isolated demo password | **YES** — one of the five `cmms10c2retry` demo passwords |
| Matches an isolated database password | NO |
| Matches the isolated `APP_KEY` | NO |
| Matches an isolated user password hash | NO |
| Matches an isolated remember token | NO |
| Matches any operational credential | NO |
| Matches a session/CSRF token | NO (format is a generated 32-byte hex password) |

**Verdict: the value was a valid plaintext isolated demo password** in the
`cmms10c2retry` environment, not a hash or token. It appeared in two transcript
storage rows and in one OpenCode shell-capture file. It was exposed to the
OpenCode transcript only; no operational credential was involved.

## 3. Browser credential-file exposure assessment

Playwright sessions navigated directly to
`file:///…/CMMS_S79244-10c2-retry/secrets/demo-credentials.txt` and read the
file body. That made plaintext credential exposure possible through browser
tooling. Findings:

- The MCP browser profile retains the full credential-file URL and filename in
  five files (history/session/UKM databases). It contains **zero exact
  credential values**.
- No retained screenshot, console log or evidence text contains a credential
  value.
- The `.playwright-mcp` directory (page snapshots and run logs) was deleted at
  the end of 10C.3B and is **not available** for retrospective inspection.
  `retry-login.html` was also deleted at the end of 10C.3B. Their contents cannot
  now be examined, so full exclusion of plaintext rendering in those deleted
  artefacts is **not possible**.
- The method was nevertheless unsafe because it required navigating to the
  secret file and reading its body. Rotation was performed rather than relying
  on absence of retained matches.

## 4. Affected categories and environments

| Category | Environment | Exposure |
|---|---|---|
| Demo account passwords (5) | isolated `cmms10c2retry` | One value confirmed in transcript; all five rotated |
| User password hashes | isolated retry DB | Not exposed; included in scans |
| Database role passwords | isolated retry | Not exposed |
| `APP_KEY` | isolated retry | Not exposed |
| Session / remember tokens | isolated retry | Not exposed; all invalidated |
| Operational credentials | dev/deploy | **No involvement, no match, no rotation** |

## 5. Retained evidence inspection

| Location | Result |
|---|---|
| `evidence-10c3b` (21 files) | 0 exact credential/APP_KEY/hash matches; 0 token or cookie material |
| `evidence-10c3verify` (17 files) | 0 exact credential matches; one historical CSRF-token string only |
| `docs` (65 files) | 0 exact credential/APP_KEY/hash matches; prose `_token` mentions only |
| OpenCode transcript DB | old exposed demo password: 2 occurrences; current values: 0 |
| OpenCode shell captures (1,084 files) | old exposed demo password: 1 file / 1 occurrence; 59 files contain historical CSRF-token strings |
| `/tmp/opencode` | login/plans HTML with CSRF fields and a session/XSRF cookie jar; **removed after inspection** (session invalidated) |
| Playwright MCP profile (431 files) | credential-file URL/filename in 5 files; 0 exact credential values |
| `.playwright-mcp` / `retry-login.html` | unavailable — deleted at the end of 10C.3B |
| Screenshots | binary; not OCR-scanned. Captured pages do not display passwords. Hidden-pixel inspection was not performed |

Limitations: no forensic erasure is claimed. The historical transcript still
contains the old exposed password (now invalid). Deleting transcript or shell
history was not performed, to avoid destroying audit evidence.

## 6. Secret-scan coverage and limitations

The original 10C.3B scan compared **11 values**: five demo passwords, four
isolated database secret files, one stray `.gitignore` content value and the
isolated `APP_KEY`, against changed documentation and retained text evidence
only. It did **not** cover the transcript, shell captures, temporary HTTP
artefacts, browser profile, password hashes, session IDs or CSRF tokens. It also
did not state that its scope was limited to retained text evidence.

The R1 scans use the complete available isolated set:

- 5 current demo passwords (post-rotation)
- 1 old exposed demo password
- 4 isolated database secrets
- 1 isolated `APP_KEY`
- 5 current user password hashes
- current remember tokens (none exist)
- pre-rotation set additionally included the then-current 5 hashes

Result: **zero exact matches** in retained documentation, both evidence
directories, the browser profile and `/tmp`; only the historical transcript and
shell-capture store contain the old, now-invalid demo password. Operational
credentials were compared only against the exposed candidate and did not match.
Values were never printed; evidence records counts and categories only.

## 7. Isolated credential remediation

Reviewed script:
`evidence-10c3b-r1/rotate-demo-credentials.sh` (mode 700). It uses local
filesystem APIs, `openssl rand -hex 32` for five independent passwords, PHP
`password_hash(..., PASSWORD_BCRYPT, cost 12)`, and stdin-fed SQL. It never uses
Tinker and prints only counts.

| Check | Result |
|---|---|
| Accounts rotated | 5 / 5 |
| Old passwords rejected (hash verification) | 5 / 5 |
| New passwords verified (hash verification) | 5 / 5 |
| Identity fields (id, email, role, active, name, created_at) preserved | PASS |
| Protected credential file replaced atomically | PASS, mode `600` |
| Sessions invalidated | PASS (`DELETE FROM sessions`) |
| Remember tokens invalidated | PASS (all `NULL`) |
| Active accounts can authenticate over HTTP | 4 / 4 |
| Inactive account still denied | PASS |
| Exposed old chief password over HTTP | REJECTED |
| Database passwords / `APP_KEY` changed | NO (no separate exposure) |

Post-verification login sessions were deleted again, leaving 0 sessions and 0
remember tokens. The rotation script and its temporary directory were removed;
no temporary secret file remains.

## 8. Isolated workflow data preservation

| Measure | Before rotation | After rotation |
|---|---|---|
| Complete fingerprint | `79333e453153f536115e65a9a307dd21cd78a44d9f4d18df8f182eff0a0d25e2` | `060c612ce20fd451b919e0698a1cb2e0901e8f2b048f6647ea3bf3e9c0a756b5` |
| Auth-excluded fingerprint | `8d589f7f0ea68bb9a4aa641d7955eb30b7b8c2847e781ca62eabdd7d35dbe989` | `8d589f7f0ea68bb9a4aa641d7955eb30b7b8c2847e781ca62eabdd7d35dbe989` (unchanged) |
| Vessel / assets | 1 / 10 | 1 / 10 |
| Plans / work orders | 9 / 7 | 9 / 7 |
| Spares / users | 6 / 5 (4 active) | 6 / 5 (4 active) |
| Audits / readings / movements | 13 / 17 / 13 | 13 / 17 / 13 |
| Stock requests / WO events / baselines | 2 / 23 / 3 | 2 / 23 / 3 |
| SP-001 / SP-002 | `12.00` / `6.00` | `12.00` / `6.00` |
| Triggers / invalid constraints | 5 / 0 | 5 / 0 |

Only the expected authentication columns (`password`, `updated_at`) and the
session table changed. No maintenance, stock, work-order or audit row changed.

## 9. Proposed safe browser authentication mechanism

For 10C.3B-R2 and later browser work, use a reviewed local Playwright Node
script (not browser navigation to the secret file):

1. Read the protected credential file with `fs.readFileSync` in the Node
   process; keep values in memory only.
2. Never navigate to a `file://` URL and never fetch the secret over HTTP.
3. Restrict all navigation and requests to `http://localhost:8082`.
4. Do not enable tracing, video or full-page capture during login.
5. Submit the login form, assert the `/dashboard` redirect and role-specific
   visibility; output only sanitised PASS/FAIL lines.
6. Never `console.log`, write or screenshot the credential values.
7. Close each browser context and the browser process after the run.

If this cannot be guaranteed, use user-assisted authentication (the user logs
in and the agent drives only authenticated pages). Do not repeat credential-file
navigation through Playwright MCP.

## 10. Operational preservation

| Check | Result |
|---|---|
| Dev complete/auth fingerprint | `6cec5f8d…33e5c` / `a3f0ca8e…e3c453` — exact |
| Deploy complete/auth fingerprint | `4256a40d…f0678c` / `9b6fbe4d…9917ebb` — exact |
| Dev DB ID / deploy DB ID | `acc9da5575d2` / `7bbf69a56310` — unchanged |
| Operational SP-001 | `10.00` in both — unchanged |
| Operational containers | four healthy; `/up` 200 on 8080 and 8081 |
| Deployment HEAD | `639af0647b3430c3c606f6941f37d3cbcba85600` |
| Deployment status hash / entries | `1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18` / 14 — exact |
| Development HEAD / origin | `f2ea20b…` — unchanged |
| Original failed `cmms10c2` | still stopped (`exited`) |
| Residual `cmms10c3r1` / `cmms10c3verify` | 0 containers, 0 volumes, 0 networks |

No operational drift was detected.

## 11. Controller defect and missing test coverage

`app/Http/Controllers/PlanActivationController.php`:

- `store(MaintenancePlan $plan)` at line 12 and `destroy(MaintenancePlan $plan)`
  at line 46 do not accept a `Request`.
- Both wrap their work in `DB::transaction(function () use ($plan, $request)…)`
  at lines 28 and 49 and call `$request->user()->id` for the audit actor.
- The undefined variable raises `ErrorException: Undefined variable $request`,
  so both routes return HTTP 500 after rollback.
- Fix scope (not applied): inject `Request $request` into both actions (or use
  `auth()->id()`), keep the transaction and audit payloads, and add feature
  tests.

Coverage finding: 34 feature/unit test files exist. `Phase3AccessTest` does call
both activation routes, but only as non-Chief users asserting `403`; the closure
is never entered. There is no successful Chief Engineer activation or
deactivation test and no assertion on `maintenance_plan.activated` /
`.deactivated` audit events. The accepted regression therefore could not detect
this defect.

## 12. Composer advisories and proposed remediation scope

All four packages are runtime dependencies (`composer.lock` `packages`, not
`packages-dev`). Only `laravel/framework` is a direct requirement.

| Package | Installed | Advisories | Patched / latest |
|---|---|---|---|
| `laravel/framework` | `v13.44.1` | 10 medium | `>=13.46.0` (latest `13.46.0`) |
| `guzzlehttp/guzzle` | `8.5.2` | 2 medium, 2 low | `>=8.6.4` (latest `8.7.0`) |
| `league/commonmark` | `2.10.7` | 2 medium, 1 low | `>=2.10.9` (latest `2.10.12`) |
| `nesbot/carbon` | `3.15.1` | 2 medium | `>=3.15.2` (latest `3.15.2`) |

Advisory identifiers:

- Framework: `PKSA-t3j2-z489-s8s7`, `PKSA-3hwq-8887-7jyg`,
  `PKSA-5dj2-fd25-jhbd`, `PKSA-wc5q-4dzj-9kcd`, `PKSA-xdzw-wz88-g4fr`,
  `PKSA-h3t8-9js4-fnmt`, `PKSA-d6ry-5qks-bts3`, `PKSA-8xww-thk8-8pd2`,
  `PKSA-72qz-99bg-gc1h`, `PKSA-9k58-88tz-n56v`.
- Guzzle: `PKSA-3vmw-783p-b41f`, `PKSA-qbjw-g7cw-56zd`,
  `PKSA-kv5x-nfzp-zykx`, `PKSA-3rbx-zm6m-g9fw`.
- CommonMark: `PKSA-2bmm-q557-5vc9`, `PKSA-m1cp-gj4q-vmzp`,
  `PKSA-r8hh-2rbv-9n38`.
- Carbon: `PKSA-f7y1-63y2-26n7` (CVE-2026-141398),
  `PKSA-4m8w-st5d-6d84` (CVE-2026-140253).

Affected 13.x/8.x/2.x/3.x ranges as reported: framework
`>=13.0.0,<13.46.0` plus `>13.19.0,<13.45.0` and `>=13.0.0,<13.45.0`
(two advisories also affect `<12.76.0`/`<12.77.0`); guzzle
`>=8.0.0,<8.6.4`, `>=8.0.0,<8.6.1`, `>=8.0.0,<8.5.5`, `>=8.0.0,<8.5.4`;
commonmark `<=2.10.8`, `>=2.6.0,<2.10.8`, `>=2.0.0,<2.10.8`; carbon
`>=2.0.0,<=3.15.1` and `>=1.25.0,<=3.15.1`. The older Laravel 12.x branches
are not applicable to this installation.

Proposed separate remediation: update the four packages to at least the patched
versions above, review the lockfile diff, run the complete regression and repeat
the browser check. No dependency, lockfile or source was changed in R1.

## 13. Documentation changes

- Created this report.
- Updated `docs/phase-10c-progress.md`.
- Updated `docs/decision-log.md` (ADR-216 onward).
- Added a post-review clarification to
  `docs/phase-10c-3b-completion-report.md`; the original findings are preserved.
- Retained evidence under `/home/zensworth/laravel/clean-install/evidence-10c3b-r1/`.

## 14. Readiness for 10C.3B-R2

R1 is complete and safe to build on. R2 can now:

1. Fix `PlanActivationController` request handling and add successful
   activation/deactivation plus audit-event regression coverage.
2. Plan the dependency upgrade as a separately approved change.
3. Re-run the complete regression.
4. Repeat browser acceptance with the credential-safe mechanism in section 9.
5. Re-assess TC19 only after those steps pass.

## 15. Evidence index

`/home/zensworth/laravel/clean-install/evidence-10c3b-r1/`:

- `pre-rotation-fingerprints.txt`, `post-rotation-fingerprints.txt`
- `artefact-scan-pre-rotation.txt`, `post-rotation-secret-scan.txt`,
  `final-secret-scan.txt`
- `playwright-profile-scan.txt`, `artefact-inventory.txt`
- `rotation-result.txt`, `login-verification.txt`
- `plan-defect-inspection.txt`
- `rotate-demo-credentials.sh` (reviewed, secret-free, mode 700)
