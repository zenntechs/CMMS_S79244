# Phase 9.3 — Completion Report

**Project:** Shipyard CMMS — MNA4003 (S79244)
**Phase:** 9.3 — Stock-movement idempotency and final security verification
**Date:** 2 December 2026
**Starting checkpoint:** `9fb1e5ff61fd298e37104a89baee4dba7c6a613d`
**Verdict:** **PASS** — idempotency is implemented and verified for receipts, issues and
adjustments, the Phase 9 security baseline is intact, and no application-level transaction
or authorisation defect remains in scope. Public-deployment security items remain tracked.

## 1. Scope delivered

- Durable, database-backed idempotency for stock receipts, issues and adjustments.
- Additive `stock_movement_requests` table and migration.
- Server-side key validation and payload-binding fingerprint.
- Idempotency integration in the existing Blade forms without a UI redesign or new
  JavaScript dependency.
- Focused idempotency and rollback tests.
- Real two-process PostgreSQL concurrency verification against `cmms_test`.
- Full Phase 9 security regression and browser/HTTP verification.
- Documentation of the overall Phase 9 result and outstanding deployment blockers.

## 2. Idempotency design

### 2.1 Key and scope

- Every stock form renders a fresh UUID v4 in a hidden `idempotency_key` field.
- The key is preserved through validation failures with `old('idempotency_key')`, so a retry
  of the same intended operation reuses the same key.
- A new page render produces a new key, allowing independent legitimate operations in
  multiple tabs.
- The server requires a syntactically valid UUID. Missing or malformed keys are rejected by
  the form request before any service call.
- Uniqueness is scoped to `(actor_id, operation_type, idempotency_key)`. Another user cannot
  obtain or replay a result through key manipulation, and the same key may be used by
  different actors for independent operations.

### 2.2 Payload binding

The fingerprint is a SHA-256 hash of:

- operation type (`receipt`, `issue`, `adjustment`);
- spare item ID;
- work order ID (issues only);
- quantity normalised to exactly two decimals with `bcadd`/`bcsub` semantics;
- reason trimmed, with empty strings normalised to `null`.

Equivalent quantities such as `1.5` and `1.50` therefore match, while a different quantity,
item, work order or reason is treated as a conflicting reuse of the key.

### 2.3 Request lifecycle

All steps run inside the existing service transaction:

1. Form request validates the key, quantity, reason and related identifiers.
2. Controller applies the existing policy (`receive`, `adjust`, `issueSpare`).
3. Service locks the work order (issues) and/or spare item with the existing lock order.
4. Current state checks run **before** any replay lookup: work order active, actor assigned
   or Chief Engineer, spare item active.
5. `insertOrIgnore` atomically claims the key. A successful insert means this is a new
   operation; zero rows means the key already exists.
6. For an existing key, the stored fingerprint is compared:
   - matching fingerprint — return the original movement and flag the request as replayed;
   - different fingerprint — reject with an `idempotency_key` validation error.
7. A new operation performs the existing balance update, movement insert and audit insert,
   then links the movement ID to the idempotency row in the same transaction.
8. Commit makes the balance, movement, audit event and idempotency result durable together.
   Any exception rolls the whole transaction back, including the claim.

Concurrency safety does not depend on JavaScript, session flags, timestamps or an in-memory
cache. PostgreSQL enforces the unique key and row locks.

### 2.4 Replay and restriction behaviour

- A successful replay returns the original-result confirmation
  (“This stock receipt/adjustment/issue was already processed.”) and creates no second
  movement, audit event or balance change.
- A replay does not re-run stock-sufficiency checks against the current balance; it returns
  the original result when the operation is still permitted.
- Authorisation and inactive-account middleware still run first.
- If the spare item is inactive, or the work order is closed, current access restrictions
  reject the replay and no movement is created. A replay never bypasses present-day rules.
- A failed original transaction leaves no successful idempotency row, so the same key can be
  retried after the request becomes valid.
- A conflicting payload reuse is rejected and leaves the original result and stock unchanged.

## 3. Receipt, issue and adjustment coverage

| Operation | Endpoint | Key field | Replay test | Conflict test | Concurrency test |
|---|---|---|---|---|---|
| Receipt | `spares.receipt` | Yes | Yes | Yes | Yes |
| Adjustment | `spares.adjustment` | Yes | Yes | Yes | Covered by shared ledger logic |
| Issue | `work-orders.spares.store` | Yes | Yes | Yes | Yes |

The service has no separate stock-return operation, so no additional idempotency surface was
invented.

## 4. Database and migration

New additive table `stock_movement_requests`:

| Column | Definition |
|---|---|
| `id` | UUID primary key, `gen_random_uuid()` |
| `actor_id` | UUID FK → `users`, restrict delete |
| `operation_type` | `varchar(20)` with CHECK in (`receipt`,`issue`,`adjustment`) |
| `idempotency_key` | UUID |
| `request_fingerprint` | `char(64)` |
| `spare_item_id` | UUID FK → `spare_items`, restrict delete |
| `work_order_id` | Nullable UUID FK → `work_orders`, restrict delete |
| `spare_movement_id` | Nullable UUID FK → `spare_movements`, restrict delete |
| `created_at` | Timestamp with time zone, default now |

Additional constraints:

- Unique `(actor_id, operation_type, idempotency_key)`.
- Index on `spare_movement_id`.

Migration: `2026_12_02_222429_create_stock_movement_requests_table.php`.

Safety review:

- Additive only: one new table and its constraints; no existing table or row is altered.
- Historical movements have no key and are not rewritten or back-filled.
- Existing append-only triggers, foreign keys, CHECK constraints and decimal arithmetic are
  unchanged.
- Verified in `cmms_test` first, then applied to development only.
- Development `migrations` count changed from **16 to 17**; this is the expected schema
  change. The deployment database was not migrated.

A protected development backup was created before migration:
`/home/zensworth/laravel/recovery-snapshots/phase9_3-pre-migration-20261202_223412.dump`
(mode `0600`). It was restored into a temporary scratch database to prove that every existing
operational table is byte-for-byte unchanged (see §10).

## 5. Duplicate and conflicting requests

| Scenario | Result |
|---|---|
| Same key, same payload, sequential | One movement/audit; second request returns the original result |
| Same key, equivalent normalised quantity | Treated as the same payload |
| Same key, different payload | Rejected with `idempotency_key` error; no mutation |
| Different keys, identical payload | Both succeed and create separate movements |
| Missing/malformed key | Rejected by validation; no mutation |
| Failed operation | Claim, balance, movement and audit all roll back |
| Key reused by another actor | Independent operation; no result disclosure |
| Replay after item deactivated | Rejected by current restriction; no mutation |
| Replay after work order closed | Forbidden by policy; no mutation |

## 6. Actual concurrency verification

Executed with two independent PHP processes and a shared start barrier against `cmms_test`
using `scripts/stock-idempotency-concurrency-check.php` and
`scripts/stock-idempotency-worker.php`. Both scripts refuse to run unless the application
environment is `testing` and the database name ends in `_test`.

| Scenario | Observed outcome | Movements | Idempotency rows | Final balance |
|---|---|---|---|---|
| A. Same key, same payload, simultaneous receipt | One fresh success, one replay, same movement ID | 1 | 1 | 5.00 |
| B. Same key, different payload, simultaneous receipt | One success, one `idempotency_key` conflict | 1 | 1 | 4.00 |
| C. Different keys, identical payload, simultaneous receipt | Two fresh successes | 2 | 2 | 4.00 |
| D. Different keys, insufficient combined stock, simultaneous issue | One success, one insufficient-stock rejection | 1 | 1 | 1.00 |
| E. Same key, same payload, simultaneous issue | One fresh success, one replay, same movement ID | 1 | 1 | 3.00 |

Both worker processes exited with code 0 in the replay scenarios. The database rows, not just
the HTTP messages, were counted. This confirms the unique constraint and row locks behave
correctly under real parallel load.

## 7. Transactional and authorisation integrity

- The balance update, movement, audit event and idempotency link commit or roll back together.
- Lock-order review: the committed Phase 7B implementation already locked the work order before
  the spare item for issues (`003b979…`, the Phase 7 checkpoint). The Phase 7 completion report
  line saying the spare item was locked first is a documentation error, not a code change.
  Current ordering is consistent: issue locks work order → spare item → idempotency row;
  receipt and adjustment lock spare item → idempotency row; closure locks work order → plan.
  No inverse ordering exists, so no new deadlock cycle was introduced.
- The existing Phase 7C issue-versus-closure concurrency evidence remains applicable because
  the lock order did not change: issue-first preserved the issue and closure, closure-first
  rejected the issue against the closed work order.
- Failed issues leave no partial movement, audit or idempotency row.
- Exact decimal arithmetic is preserved; negative adjustments and stock issues remain exact.
- Existing role policies, technician assignment scoping, inactive-user middleware, CSRF,
  login throttling, security headers, private caching, CSV protection and audit redaction
  were re-run through the focused and full suites.
- Append-only protections remain enabled on `audit_events` and `spare_movements`.

## 8. Automated verification

| Scope | Result |
|---|---|
| `StockMovementIdempotencyTest` | **12 passed / 82 assertions** |
| Focused set (idempotency, stock movement, closure, security, CSV) | **71 passed / 364 assertions** |
| Full regression suite | **273 passed / 1125 assertions** |
| Phase 9.2 baseline preserved | 261 passed / 1043 assertions, plus 12 new tests / 82 assertions |
| Laravel Pint (`--test --format agent`) | **passed** |

## 9. Dependency audits

| Audit | Result |
|---|---|
| `composer audit` | **No security vulnerability advisories found** |
| `npm audit --package-lock-only --omit=dev` | **0 vulnerabilities** |

No dependency changes were made in Phase 9.3.

## 10. Data preservation and environment verification

| Check | Evidence |
|---|---|
| Development source mount | `/home/zensworth/laravel/dev/CMMS_S79244` → `/var/www/html` |
| Development project | `cmms_s79244-dev`; PostgreSQL publishes no host port |
| Deployment project | `cmms_s79244`; independent database container/volume |
| Test writes | `cmms_test` only; the concurrency script refuses any other database |
| Development `/up` | **HTTP 200** |
| Tokenless CSRF POST | **HTTP 419** |
| Security headers/private cache | Present on authenticated response |
| Development full fingerprint (incl. `remember_token`) | `b5ed550042cc62123846a3f4366f3b21c87ea4d0a32a59b081b172bfc1395bbe` |
| Development fingerprint excl. `remember_token` | `e75a5211b6bbc0b85fcbde17b55f66f39880593c42666d08af58654e89ae00bf` |
| Pre-migration Phase 9.2 fingerprint excl. `remember_token` | `f5464aff330a55a82dd46b87a1f1cb7b19380f941b01cc41a196524864641ea8` |
| Deployment full fingerprint (incl. `remember_token`) | `e15020887726a9bce932d723636cb9c3f06c13a41f6863a96cebfe5b08bcca2d` |
| Deployment fingerprint excl. `remember_token` | `0843aec3816e600173a93ab18db5d08bce98b0145f2dde847721f4db27b7821c` |
| Existing operational tables vs pre-migration backup | **All 11 tables identical** (scratch restore comparison) |
| `migrations` rows | 16 → **17** (expected additive migration) |
| `stock_movement_requests` rows in development | **0** (no synthetic operations) |
| Synthetic audit record 6 (`test.variants`) | Present, intact, count **1** |
| Deployment synthetic audit rows | **0** |
| Append-only triggers | `audit_events_append_only`, `spare_movements_append_only` enabled |
| `SP-001` quantity | **10.00** in development and deployment |
| Deployment HEAD | `639af0647b3430c3c606f6941f37d3cbcba85600` (unchanged) |
| Deployment status hash | `7003c1dec26f058109330b327f0aa73b6889d2a9a98eac4a0a69c8811c7e98a3` (10 preserved Phase 6A entries) |

The only development fingerprint change is the expected `migrations` row. A scratch restore
of the pre-migration backup confirmed that every existing operational table is unchanged, so
the fingerprint difference is not hidden or redefined, and no operational data was mutated.

## 11. HTTP and Playwright verification (`http://localhost:8081`)

| Check | Chief Engineer | Technician | Viewer |
|---|---|---|---|
| Receipt form on spare detail | Present, guarded, valid UUID key | Absent | Absent |
| Adjustment form on spare detail | Present, guarded, valid UUID key | Absent | Absent |
| Issue form on assigned active work order | Present, guarded, valid UUID key | Present, guarded, valid UUID key | Absent |
| Issue form on another technician's work order | — | Absent | — |
| Page status and console | 200; no unexpected errors | 200; no unexpected errors | 200; no unexpected errors |

- All three tested live keys were valid UUIDs and distinct.
- Existing submit-button disabling remained in place.
- `/up` returned HTTP 200 and tokenless CSRF returned HTTP 419.

## 12. Remaining risks and deployment blockers

Application scope has no unresolved critical/high transaction-integrity defect. The following
remain deployment/public-exposure items carried forward from Phase 9.2:

1. Rotate the previously exposed seed and database credentials and redact plaintext credential
   files/snapshots; this is a public-deployment blocker.
2. Restrict `.env` and sensitive snapshot permissions to `0600`.
3. Reconcile PostgreSQL initialisation credentials with the live role before any volume
   recreation.
4. Give development and deployment distinct session-cookie names before concurrent local use.
5. Enable production HTTPS, `SESSION_SECURE_COOKIE=true`, HSTS, final `APP_URL` and trusted
   proxies in Phase 11.
6. Replace CSP `unsafe-inline` with nonces/hashes in a later UI-hardening phase.

## 13. Files changed in Phase 9.3

Modified:

- `app/Http/Controllers/SpareItemController.php`
- `app/Http/Controllers/WorkOrderSpareController.php`
- `app/Http/Requests/AdjustSpareRequest.php`
- `app/Http/Requests/IssueSpareRequest.php`
- `app/Http/Requests/ReceiptSpareRequest.php`
- `app/Services/SpareMovementService.php`
- `resources/views/spares/show.blade.php`
- `resources/views/work-orders/show.blade.php`
- `tests/Feature/SpareMovementIntegrityTest.php`
- `tests/Feature/SpareMovementTest.php`

Added:

- `app/Models/StockMovementRequest.php`
- `app/ValueObjects/StockMovementResult.php`
- `database/migrations/2026_12_02_222429_create_stock_movement_requests_table.php`
- `scripts/stock-idempotency-concurrency-check.php`
- `scripts/stock-idempotency-worker.php`
- `tests/Feature/StockMovementIdempotencyTest.php`

Documentation:

- `docs/phase-9-3-completion-report.md`
- `docs/phase-9-completion-report.md`
- `docs/phase-9-progress.md`
- `docs/decision-log.md`

## 14. Readiness for Phase 9A

Phase 9.3 is complete and the application security/transaction baseline is green. Phase 9A
UI/UX work can start without changing the stock-movement contract: forms already supply the
hidden key, and any future form redesign must keep generating a fresh key per render while
preserving the same key on validation retries.
