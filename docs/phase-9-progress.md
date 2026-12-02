# Phase 9 — Progress

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 9 — Audit, history and robustness
**Phase 8 checkpoint:** `224c1a69a6a749fa8b294a470736603cbef115bb`
**Phase 9.1 checkpoint:** `35dcd34bd5d1adb19d21e74faaa516f70b647fe4`
**Phase 9.2 checkpoint:** `9fb1e5ff61fd298e37104a89baee4dba7c6a613d`
**Status:** 9.3 COMPLETE — stock-movement idempotency verified; overall Phase 9 complete

## Milestones

- 9.1 — Audit trail and audit-log interface — **complete**.
- 9.2 — Application security and authorisation hardening — **complete**.
- 9.3 — Stock-movement idempotency and overall verification — **complete**.

## 9.1 scope

- Read-only audit-log interface.
- Filtering by action, actor, entity type, entity ID and date range.
- Deterministic sorting and pagination.
- Role-based access.
- Sensitive-data protection and HTML escaping.

## 9.1 results

- `AuditLogTest`: 13 passed / 36 assertions.
- Full regression: 254 passed / 998 assertions.
- Committed and pushed at `35dcd34bd5d1adb19d21e74faaa516f70b647fe4`.

## 9.2 scope

- Application-wide authorisation review.
- Authentication and session security review.
- Global security response headers and private authenticated caching.
- Input-validation and injection review (raw SQL, dynamic sorting, XSS, redirects, CSV).
- Recursive audit-payload redaction.
- Phase 5A credential and Git-history review.
- Composer and npm dependency audits.
- Read-only production-readiness assessment.
- Focused security tests, full regression and browser verification.

## 9.2 results

- `SecurityHardeningTest`: 7 passed / 45 assertions.
- Full regression: 261 passed / 1043 assertions.
- Laravel Pint: passed.
- Development `/up`: HTTP 200.
- CSRF: real tokenless POST returned HTTP 419.
- Audit log: Chief Engineer and Viewer HTTP 200; Technician HTTP 403.
- Deployment operational fingerprint unchanged: `e1502088…`.
- `SP-001` remains `10.00` in both databases.

## 9.2 dependency closeout

- Five Symfony advisories confirmed: `PKSA-k1tg-4k6j-w4xf`, `PKSA-vqxj-j8fm-1q3k`,
  `PKSA-9r8k-3vgs-8f3v`, `PKSA-pbtx-4qgh-mmkh`, `PKSA-2vy6-qchn-f13r`.
- Applied a restricted `-W --patch-only` update: `symfony/http-kernel` 8.1.13,
  `symfony/mailer` 8.1.12, `symfony/routing` 8.1.12, plus patch-level supporting packages.
- `composer.json` unchanged; `composer.lock` updated and reproducible.
- Post-update `composer audit`: no advisories. npm production audit: 0 vulnerabilities.

## 9.2 incident closeout

- One synthetic `test.variants` audit event exists in development only (record 6).
- It contains synthetic redaction-test strings, not real credentials.
- Deployment contains no matching event.
- Append-only triggers remain enabled; the event was neither deleted nor updated.
- The event is preserved for the approved Phase 10 demonstration-data strategy.
- Future debugging and fixtures must use `cmms_test` only.

## 9.2 remaining blockers

- Confirm and rotate the shared seed/database credentials and redact plaintext credential
  files before public deployment.
- Enable HTTPS, Secure cookies, HSTS, the final `APP_URL` and trusted proxies in Phase 11.
- Give development and deployment distinct session-cookie names before concurrent use.
- Replace CSP `unsafe-inline` in a later UI-hardening phase.


## 9.2 security decisions

- Security headers are applied globally at the HTTP-kernel boundary.
- CSP allows inline script/style only because the existing UI requires it; no external
  origins are permitted.
- CSV neutralisation covers leading whitespace, Unicode separators, control characters and
  standalone tab/CR/LF before formula characters.
- Audit redaction is recursive and replaces entire subtrees under sensitive parent keys.
- CSRF tests exercise the real middleware with the framework's unit-test bypass disabled.
- Dependency patch upgrades were approved and applied in the 9.2 closeout.

## 9.3 scope

- Durable server-side idempotency for stock receipts, issues and adjustments.
- Database-backed uniqueness and payload binding.
- Form integration with a fresh key per render and the same key on retry.
- Focused idempotency, conflict, rollback and replay tests.
- Real two-process PostgreSQL concurrency verification.
- Overall Phase 9 security regression and documentation.

## 9.3 design

- New additive table `stock_movement_requests`.
- Unique `(actor_id, operation_type, idempotency_key)` constraint.
- SHA-256 fingerprint over operation, item, work order, canonical quantity and trimmed reason.
- Claim via `insertOrIgnore` inside the existing stock transaction.
- Balance, movement, audit and idempotency link commit or roll back together.
- Matching replay returns the original movement; conflicting reuse is rejected.
- Access and item/work-order state checks run before replay, so restrictions are never
  bypassed.

## 9.3 migration

- `2026_12_02_222429_create_stock_movement_requests_table.php` applied to development only.
- Development `migrations` rows: 16 → 17.
- Protected pre-migration backup:
  `recovery-snapshots/phase9_3-pre-migration-20261202_223412.dump` (mode `0600`).
- Scratch restore comparison: all 11 existing operational tables identical before/after.
- Deployment database not migrated.

## 9.3 results

- `StockMovementIdempotencyTest`: 12 passed / 82 assertions.
- Focused Phase 9.3 set: 71 passed / 364 assertions.
- Full regression: 273 passed / 1125 assertions.
- Laravel Pint: passed.
- Composer audit: no advisories. npm production audit: 0 vulnerabilities.
- Development `/up`: HTTP 200; tokenless CSRF: HTTP 419.
- Concurrency: same-key receipt/issue → one movement and one replay; conflicting payload →
  rejected; different keys → independent movements; insufficient combined stock → one issue.
- `SP-001` remains `10.00` in both databases.
- Deployment HEAD/status unchanged; synthetic audit record 6 preserved; deployment synthetic
  rows 0.

## 9.3 remaining blockers

The Phase 9.2 deployment-security blockers remain tracked: credential rotation and plaintext
file protection, PostgreSQL init-role reconciliation, distinct environment session-cookie
names, and Phase 11 TLS/Secure-cookie/HSTS/trusted-proxy/CSP work.
