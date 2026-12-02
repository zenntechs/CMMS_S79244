# Phase 9.2 — Completion Report

**Project:** Shipyard CMMS — MNA4003 (S79244)
**Phase:** 9.2 — Application security and authorisation hardening
**Date:** 2 December 2026
**Verdict:** **PASS** — hardening complete, dependency advisories remediated, and the
accidental audit event accounted for. Credential rotation and TLS-only production settings
remain approval-gated public-deployment blockers.
**Checkpoint base:** `35dcd34bd5d1adb19d21e74faaa516f70b647fe4`

## 1. Scope delivered

- Application-wide authorisation review across dashboard, assets, maintenance plans and
  activation, meter readings, work orders, spare items and stock movements, reports/CSV
  exports and the audit log.
- Authentication and session hardening review: login throttling, password hashing, session
  regeneration, logout invalidation, inactive-account enforcement, cookie flags and CSRF.
- Global security response headers applied once at the HTTP-kernel boundary.
- Input-validation and injection review: raw SQL, dynamic sorting, output escaping,
  unsafe redirects and CSV formula injection.
- Recursive audit-payload redaction covering scalars, nested payloads and sensitive parent
  keys holding arrays or objects.
- Phase 5A credential and Git-history review (paths, categories and exposure status only).
- Composer and npm dependency audits, followed by a minimal patch-only Symfony update.
- Read-only production-readiness assessment of the deployment.
- Focused security tests, full regression, Pint, HTTP and Playwright verification.
- Investigation and documentation of the accidental development audit event.

No authorisation defect was found that required changing routes, policies or controllers.

## 2. Dependency advisory remediation

### 2.1 Advisories confirmed before the update

Composer's advisory metadata did **not** supply a numeric severity rating for these entries;
they are reported here without inventing a severity score.

| Package | Installed | Advisory | CVE | Affected range | Fixed from |
|---|---|---|---|---|---|
| `symfony/http-kernel` | 8.1.11 | `PKSA-k1tg-4k6j-w4xf` | CVE-2026-133743 | `<8.1.12` | 8.1.12 |
| `symfony/mailer` | 8.1.10 | `PKSA-vqxj-j8fm-1q3k` | CVE-2026-133751 | `<8.1.12` | 8.1.12 |
| `symfony/mailer` | 8.1.10 | `PKSA-9r8k-3vgs-8f3v` | CVE-2026-133755 | `<8.1.12` | 8.1.12 |
| `symfony/routing` | 8.1.11 | `PKSA-pbtx-4qgh-mmkh` | CVE-2026-133746 | `<8.1.12` | 8.1.12 |
| `symfony/routing` | 8.1.11 | `PKSA-2vy6-qchn-f13r` | CVE-2026-133754 | `<8.1.12` | 8.1.12 |

### 2.2 Constraints and dry run

- `composer.json` requires `php ^8.3`, `laravel/framework ^13.17`; Composer platform is
  pinned to PHP `8.4.27`. The container runs PHP `8.4.28`, satisfying the platform.
- Laravel 13.43.0 accepts `symfony/* ^7.4 || ^8.0`.
- A full `--with-dependencies` dry run proposed minor `8.2.0` bumps for several unrelated
  Symfony components and a new polyfill. This was rejected as larger than necessary.
- The applied dry run used `-W --patch-only` restricted to the three affected packages:
  seven patch-level changes only, no minor/major bumps and no new packages.

### 2.3 Applied update

```text
composer update symfony/http-kernel symfony/mailer symfony/routing -W --patch-only
```

| Package | Before | After |
|---|---|---|
| `symfony/http-kernel` | 8.1.11 | **8.1.13** |
| `symfony/mailer` | 8.1.10 | **8.1.12** |
| `symfony/routing` | 8.1.11 | **8.1.12** |
| `symfony/http-foundation` | 8.1.11 | 8.1.13 |
| `symfony/mime` | 8.1.10 | 8.1.12 |
| `symfony/var-dumper` | 8.1.10 | 8.1.12 |
| `egulias/email-validator` | 4.0.4 | 4.0.5 |

`composer.json` is unchanged; only `composer.lock` and the container vendor volume changed.
`composer install --dry-run` reports "Nothing to install, update or remove", and
`composer validate` reports the manifest valid, so the lockfile is reproducible and a clean
install is consistent with it.

### 2.4 Post-update audits

| Audit | Result |
|---|---|
| `composer audit` | **No security vulnerability advisories found** |
| `npm audit --package-lock-only --omit=dev` | **0 vulnerabilities** |

No remaining Composer advisory was reported. The npm result is reported separately and is
not affected by the Composer update.

## 3. Final security findings matrix

| Area | Finding | Severity | Status |
|---|---|---|---|
| Route authorisation | `auth`, `active` and role middleware plus policies/form requests on mutating routes | Info | Verified |
| Work-order transitions | Policy and state guards on start/submit/return/close/spare issue | Info | Verified |
| Technician scoping | Lists, dashboard, reports and movement exports scoped to assignee | Info | Verified |
| Audit access | Chief and Viewer allowed; Technician HTTP 403; guests redirected | Info | Verified |
| Inactive accounts | Session invalidated and redirected with an error | Info | Verified |
| Login throttling | Five attempts per email/IP for 60 seconds; success clears | Info | Verified |
| Password storage | `hashed` cast; password and remember token hidden | Info | Verified |
| Session lifecycle | Regeneration on login; invalidation and token regeneration on logout | Info | Verified |
| Cookie flags | `HttpOnly`, `SameSite=Lax`; `Secure` false on local HTTP only | Low | Deployment TLS item |
| Development/deployment cookie isolation | Both environments use cookie `shipyard-cmms-session` on host `localhost`; cookies are not port-scoped | Low | Documented; recommend distinct cookie names per environment |
| CSRF | Real tokenless POST returns HTTP 419; middleware test exercises real behaviour | Info | Verified |
| Security headers | Applied exactly once globally; present on guest/authenticated responses | Info | Verified |
| Authenticated caching | `no-store, no-cache, must-revalidate, private` plus `Pragma: no-cache` | Info | Verified |
| CSP | Inline script/style allowed because the existing UI requires it; no external origins | Low | Documented limitation |
| CSV formula injection | Whitespace, Unicode separators, control characters and standalone tab/CR/LF neutralised | Medium | Fixed and tested |
| CSV numeric values | Negative movement quantities remain numeric | Info | Verified |
| Audit redaction | Recursive; whole subtree redacted under sensitive parent keys; key variants normalised | Medium | Fixed and tested |
| Output escaping | No unescaped Blade output; before/after payloads escaped | Info | Verified |
| Raw SQL / sorting | No unsafe raw SQL or request-driven sort columns | Info | Verified |
| Open redirects | Only `redirect()->intended(route('dashboard'))` | Info | Verified |
| Secrets in Git | No `.env`, key, dump, SQL or credential file ever tracked; `.env.example` key blank | Info | Verified |
| Composer dependencies | Five advisories remediated by patch update | Info | Fixed |
| npm dependencies | Zero production advisories | Info | Verified |
| Production debug/key | `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` set | Info | Verified read-only |
| Database exposure | PostgreSQL publishes no host ports | Info | Verified |
| Web server | Apache document root `/var/www/html/public` | Info | Verified read-only |
| Local credential files | `.env` files, Phase 5A report and some snapshots are mode `0644` | High if host is shared | Confirmed local exposure; public-deployment blocker |
| Deployment TLS/URL | Local HTTP, `SESSION_SECURE_COOKIE=false`, `APP_URL=http://localhost:8080` | Low | Deployment blocker |

## 4. Phase 5A credential-security review

No secret value is reproduced in this report.

| Item | Finding | Exposure status | Remediation |
|---|---|---|---|
| Previously reported exposure | Deployment `.env` held a 48-character DB password while the live PostgreSQL role had been initialised with the 9-character placeholder; the deployment site worked only because it read the development `.env` | **Confirmed** local configuration exposure, corrected in Phase 5A by aligning the live role to the deployment `.env` | Rotate if the host or backups are shared; do not recreate the DB volume without reconciling init and live credentials |
| Seed passwords | Not hardcoded in tracked code; `config/cmms.php` reads `env('CMMS_SEED_PASSWORD')`. The same plaintext seed password appears in untracked development and deployment `.env` files and in the untracked Phase 5A report | **Confirmed** in untracked local files | Public-deployment blocker: rotate seed password and redact the report before sharing |
| Tracked configuration | `.env.example` has an empty `APP_KEY`; `config/*.php` read from environment | Not exposed | None |
| Git history | 18 commits; no `.env`, `.pem`, `.key`, `.crt`, dump, SQL or credential file ever tracked; no non-empty `APP_KEY` addition; no secret-like assignments in tracked history | Not exposed | None |
| Application key | `APP_KEY` is set (base64, 51 characters) in all three runtime `.env` files and is not tracked | Not exposed in Git | Keep `.env` mode `0600`; rotate only on suspected compromise |
| Database credentials | Environment-only, Git-ignored; both environments use role `cmms`. Deployment init variable still holds the original placeholder but is only used at initialisation; the live role matches the deployment `.env` | Confirmed local file exposure | Public-deployment blocker: rotate DB password and update both env and live role together |
| `.env` protection | `.gitignore` covers `/.env`, `/.env.*`, keys, certificates, dumps and SQL in both repositories | Not exposed in Git | Restrict file modes from `0644` to `0600` |
| Backup permissions | Main pre-recovery dump is `0600`; Phase 5A corrective dump, env snapshots and deployment env copies are `0644` | **Confirmed** local filesystem exposure | Public-deployment blocker: restrict to `0600` or re-encrypt before sharing |
| Session-cookie isolation | Development and deployment share cookie name `shipyard-cmms-session` and host `localhost`; cookies ignore ports. Separate session databases mean a cross-port cookie is invalid, but the browser still overwrites it | Low, local only | Give each environment a distinct `SESSION_COOKIE` name and/or host before running both simultaneously |
| PostgreSQL init vs live role | Init variables are used only when the volume is first created. The deployment live role was aligned to the deployment `.env` in Phase 5A; the init placeholder differs | Confirmed configuration mismatch, not a data exposure | Reconcile before any volume recreation |

### Approval-gated rotation plan (not performed)

1. Generate new seed and database passwords outside the repository.
2. Update each untracked `.env` and the Compose `.env`; keep mode `0600`.
3. Run `ALTER USER` for the live PostgreSQL role and verify both sites.
4. Clear configuration caches and re-run authentication tests.
5. Redact plaintext credentials from the Phase 5A report; restrict snapshot modes.
6. Re-verify fingerprints and document the rotation date. No Git-history rewrite is
   required because no secret was committed.

## 5. Accidental development audit event

### 5.1 Incident record

| Attribute | Value |
|---|---|
| Record identifier | Audit event `6` (UUID retained in the database) |
| Action | `test.variants` |
| Entity type / ID | `test` / `00000000-0000-0000-0000-000000000000` |
| Actor | Chief Engineer test account |
| Occurred at | 2026-11-27 17:58:04 UTC |
| Payload keys only | `Password`, `rememberToken`, `api-key`, `session_id` |
| Payload content | Synthetic redaction-test strings; no real credentials or tokens |
| Count in development | Exactly **1** |
| Count in deployment | **0** |

### 5.2 Cause and impact

The event was inserted with `php artisan tinker` against the development database during
earlier Phase 9.2 redaction debugging, before the resumed session. It was intended as a test
fixture but was written to `cmms` rather than `cmms_test`. Its only effect is one extra
append-only audit row; no domain table, user account or deployment record changed.

### 5.3 Integrity and preservation

- `audit_events_append_only` trigger is present and enabled (`tgenabled = O`) in both
  databases. Triggers were not disabled.
- The event was **not** deleted, updated or rewritten.
- Deployment contains no corresponding synthetic event.
- Fingerprints after the incident match the post-incident baseline exactly (see §7),
  confirming no other operational records changed.
- The event is preserved until an approved Phase 10 demonstration-data strategy exists.

### 5.4 Preventive measures

- Debugging and test fixtures must use `cmms_test` only; no tinker writes to `cmms`.
- Prefer factories and automated tests over ad-hoc console inserts.
- Treat any synthetic row in an append-only table as a permanent incident record.
- Verify the target database (`config('database.connections.pgsql.database')`) before any
  console write.

## 6. Remaining requirements confirmation

- `SecurityHeaders` is referenced once for registration at `bootstrap/app.php:23`; the only
  other references are its import and class declaration.
- Headers and private cache controls are present on guest, authenticated, redirect and error
  responses.
- CSV protection covers whitespace, Unicode separators, control characters and dangerous
  formula prefixes; standalone tab/CR/LF are neutralised; negative numbers remain numeric.
- Sensitive audit parent objects and arrays are fully redacted; historical events unchanged.
- CSRF verification exercises the real middleware with only the framework's unit-test
  bypass disabled.
- The `ReportTest` correction is a two-line test-fixture clock ordering change; report
  behaviour and coverage are unchanged.
- Role permissions are unchanged.
- CSP `unsafe-inline` limitations are documented above.
- Production HTTPS, Secure cookies, HSTS and trusted-proxy requirements are recorded for
  Phase 11.

No unresolved critical or high-severity **application** defect remains in scope. The
confirmed credential-file exposure and the deployment TLS/cookie items are deployment
blockers, not application logic defects.

## 7. Verification and data preservation

| Check | Result |
|---|---|
| `SecurityHardeningTest` | **7 passed / 45 assertions** |
| Full regression | **261 passed / 1043 assertions** |
| Laravel Pint | **passed** |
| `composer audit` | **no advisories** |
| npm production audit | **0 vulnerabilities** |
| Development `/up` | **HTTP 200** |
| Tokenless CSRF POST | **HTTP 419** |
| Development source mount | `/home/zensworth/laravel/dev/CMMS_S79244` |
| Test database | `cmms_test` only |
| Development full fingerprint | `5438b068a6d1fad0e093b4ad25137463b0f55518409b9c091baf57dcefd926a5` |
| Development fingerprint excl. `remember_token` | `f5464aff330a55a82dd46b87a1f1cb7b19380f941b01cc41a196524864641ea8` |
| Deployment full fingerprint | `e15020887726a9bce932d723636cb9c3f06c13a41f6863a96cebfe5b08bcca2d` |
| Deployment fingerprint excl. `remember_token` | `0843aec3816e600173a93ab18db5d08bce98b0145f2dde847721f4db27b7821c` |
| `SP-001` | **10.00** in both databases |
| Deployment HEAD | `639af0647b3430c3c606f6941f37d3cbcba85600` |
| Deployment status hash | `7003c1dec26f058109330b327f0aa73b6889d2a9a98eac4a0a69c8811c7e98a3` (10 preserved Phase 6A entries) |

The development fingerprint is identical to the post-incident baseline; the deployment
fingerprint is identical to the pre-Phase-9.2 baseline. No additional synthetic records were
inserted during closeout.

**Playwright (`http://localhost:8081`)**

| Page | Chief | Technician | Viewer |
|---|---|---|---|
| Dashboard / work orders / spares / reports | 200 | 200 | 200 |
| Audit log | 200 | **403** | 200 |

No CSP violations or page errors were observed.

## 8. Modified and committed files

Ten files:

- `app/Http/Controllers/AuditController.php`
- `app/Http/Controllers/ReportController.php`
- `app/Http/Middleware/SecurityHeaders.php`
- `bootstrap/app.php`
- `composer.lock`
- `tests/Feature/ReportTest.php`
- `tests/Feature/SecurityHardeningTest.php`
- `docs/phase-9-2-completion-report.md`
- `docs/phase-9-progress.md`
- `docs/decision-log.md`

No `.env`, vendor, runtime cache, log, dump, SQL, key or screenshot artefact is staged.

## 9. Remaining blockers and Phase 9.3 readiness

1. **Credential rotation (public-deployment blocker):** seed password, database password and
   plaintext Phase 5A report/snapshots must be rotated/redacted before public exposure.
2. **TLS and secure cookies (deployment blocker):** enable HTTPS, `SESSION_SECURE_COOKIE=true`,
   HSTS and the final `APP_URL`; configure trusted proxies at that time.
3. **Cookie isolation (low):** give development and deployment distinct session-cookie names
   before running them concurrently on the same host.
4. **CSP `unsafe-inline` (low):** refactor inline script/style to nonces or hashes in a later
   UI-hardening phase.
5. **Stock-movement idempotency:** reserved for Phase 9.3 and not implemented.

Phase 9.3 is ready to start. The application security baseline is green, the dependency
lockfile is patched and reproducible, and the audit incident is preserved and documented.

## Verdict

**PASS.** All Phase 9.2 closeout conditions are met. The commit and push were authorised and
performed after staging, secret scanning and final verification.
