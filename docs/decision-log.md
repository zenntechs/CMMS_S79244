# Project Decision Log

**Project:** Shipyard CMMS — MNA4003 (FE-MNA4003-S12026-2027)
**Student ID:** **S79244**
**Purpose:** Record confirmed decisions, adopted defaults and their status. Required by the student's Phase 0 condition 3.

**Status values**

- **Accepted** — approved by the student or mandated by the lecturer.
- **Provisional** — a sensible default adopted to avoid blocking work; may be changed without rework.
- **Open** — not decided; requires the student or lecturer.

**Requirement tags:** **[L]** lecturer-mandated, **[L-I]** lecturer-implied, **[R]** architect recommendation.

---

## 1. Binding decisions

| ID | Decision | Status | Basis |
|---|---|---|---|
| ADR-001 | Student ID is **S79244**; hostnames use lowercase **`s79244`**; the short numeric form is never used alone | **Accepted** | Student correction |
| ADR-002 | Stack: **Laravel 13.x**, **PHP 8.4**, **PostgreSQL 18**, **Docker Engine**, **Docker Compose v2**, **Blade + Tailwind CSS**, **Node.js 22**, **Composer 2.9**, **PHPUnit 12.5** | **Accepted** | Student approved the Laravel 13 adjustment on 19 Nov 2026; compatibility verified under condition 5. Supersedes the plan's Laravel 12 selection |
| ADR-003 | Container-only toolchain: no host PHP/Node/Composer required; all build and runtime commands run in Docker | **Accepted** | Reproducibility; Ubuntu 26.04 packages PHP 8.5, not 8.4 |
| ADR-004 | PostgreSQL is never published publicly; only the web app is reachable through Cloudflare Tunnel | **Accepted** | Student condition 7; manual p. 3 |
| ADR-005 | Backups are stored outside the PostgreSQL data volume; never inside `pgdata` | **Accepted** | Student condition 8; manual p. 16 |
| ADR-006 | No secrets in Git; `.env.example` only; backups/dumps/keys ignored | **Accepted** | Student condition 9; manual p. 16 |
| ADR-007 | Existing analysis and plan documents are preserved unchanged | **Accepted** | Student condition 10 |
| ADR-008 | Core assessed functions, tests, backup/restore, clean install and deployment precede optional features | **Accepted** | Student condition 6; manual p. 13 |
| ADR-009 | Do not invent the missing assessment brief, domain, host or budget | **Accepted** | Student condition 4 |
| ADR-010 | Lecturer-stated requirements outrank assumptions; all documents keep [L]/[L-I]/[R]/[?] tags | **Accepted** | Student condition 2 |
| ADR-011 | Timezone `Asia/Kuala_Lumpur`; calendar due dates are local dates | **Accepted** | Manual p. 6 **[L]** |
| ADR-012 | Three fixed roles: Chief Engineer, Technician, Viewer; enforced server-side | **Accepted** | Manual p. 8 **[L]** |
| ADR-013 | One fictional vessel, 10 assets, 8 plans (3 calendar / 3 hours / 2 dual), 6 seed work orders, 6 spare items | **Accepted** | Manual pp. 1, 5 **[L]** |
| ADR-014 | One reusable skill, two bounded agent roles, one read-only MCP, six AI decision records | **Accepted** | Manual pp. 10–12 **[L]** |

### 1.1 Confirmed technology stack (19 November 2026)

| Layer | Confirmed choice |
|---|---|
| Framework | Laravel 13.x |
| Language | PHP 8.4 |
| Database | PostgreSQL 18 |
| Container runtime | Docker Engine |
| Orchestration | Docker Compose v2 |
| Frontend | Blade + Tailwind CSS |
| Build/runtime JS | Node.js 22 |

This list is the authoritative stack for implementation. The earlier Laravel 12 selection in `docs/implementation-plan.md` is superseded but the plan document itself is preserved unchanged.

---

## 2. Adopted defaults (provisional)

These come from `docs/implementation-plan.md` §J.2 and the decision register. They are adopted to avoid blocking Phase 1 and are recorded here as required.

| ID | Area | Default | Status | Can change later? |
|---|---|---|---|---|
| DEF-01 | Framework | Laravel 13 monolith | **Accepted** | No (architectural) |
| DEF-02 | Frontend | Blade + Tailwind 4 + minimal Alpine | **Provisional** | Yes |
| DEF-03 | Asset seed | Manual's suggested A01–A10 set (7 subsystems) | **Provisional** | Yes, schema unchanged |
| DEF-04 | Calendar intervals | Days only; no month-based rules | **Provisional** | Yes, with due-engine work |
| DEF-05 | Stock deduction | At **issue**; returns/receipts are positive movements | **Provisional** | Yes, if lecturer requires closure-time deduction |
| DEF-06 | Dashboard "Due" | Separate Due and Overdue tiles; Overdue ⊆ Due; dual plan counted once; caption states the definition | **Provisional** | Yes |
| DEF-07 | Work-order creation | Chief Engineer only | **Provisional** | Yes |
| DEF-08 | Spare master/corrections | Chief Engineer only | **Provisional** | Yes |
| DEF-09 | Technician visibility | Assigned work orders; read-only asset/plan/spare context | **Provisional** | Yes |
| DEF-10 | Viewer visibility | All operational screens read-only; no audit access | **Provisional** | Yes |
| DEF-11 | Exports | CSV (UTF-8, formula-injection guarded) | **Provisional** | Yes |
| DEF-12 | Primary keys | UUID for domain tables; `bigserial` for audit/history | **Provisional** | Yes |
| DEF-13 | Enums | Native PostgreSQL enum types mirrored by PHP backed enums | **Provisional** | Yes |
| DEF-14 | History tables | `work_order_events` + `plan_baseline_history` | **Provisional** | Yes |
| DEF-15 | Sessions | Database session driver | **Provisional** | Yes |
| DEF-16 | Test date | Seeder uses 2026-12-02, override via `CMMS_TEST_DATE` | **Provisional** | Yes |
| DEF-17 | Accounts | `*.test` synthetic emails; passwords only via approved private channel | **Provisional** | Yes |
| DEF-18 | Release tag | `v1.0.0-s79244` | **Provisional** | Yes, if the brief requires a format |
| DEF-19 | Login throttling | 5 attempts/minute | **Provisional** | Yes |
| DEF-20 | Pagination | 20 rows | **Provisional** | Yes |
| DEF-21 | Confirmation UI | Native browser confirm for close/return | **Provisional** | Yes |
| DEF-22 | Docker images | `php:8.4-apache`, `postgres:18-alpine`, `composer:2`, `node:22`; pin digests after first pull | **Provisional** | Yes |
| DEF-23 | Web server | Apache inside the app image | **Provisional** | Yes |
| DEF-24 | App/DB roles | App role without DDL; migrations use owner role | **Provisional** | Yes |

---

## 3. Open decisions (must not be assumed)

| ID | Question | Whose decision | Default if still unanswered |
|---|---|---|---|
| OPEN-01 | The approved assessment brief (dates, report format, submission channel, demo schedule) | Lecturer | Continue on manual + rubric; re-baseline when provided |
| OPEN-02 | Exact hostname/domain and DNS owner | Lecturer | `s79244-cmms.<lecturer-domain>` |
| OPEN-03 | Hosting arrangement and budget ceiling | Lecturer | Free/local + Cloudflare free tier |
| OPEN-04 | Is the rubric final? | Lecturer | Treat manual as controlling |
| OPEN-05 | Month-based intervals allowed? | Lecturer | Days only (DEF-04) |
| OPEN-06 | Who creates work orders? | Lecturer | Chief Engineer (DEF-07) |
| OPEN-07 | Technician read scope | Lecturer | Assigned only (DEF-09) |
| OPEN-08 | Viewer audit access | Lecturer | No (DEF-10) |
| OPEN-09 | Is CSV sufficient for "exports"? | Lecturer | Yes (DEF-11) |
| OPEN-10 | Stock deduction point | Lecturer/student | At issue (DEF-05) |
| OPEN-11 | Read-only Cloudflare docs MCP acceptable? | Lecturer | Yes; fallback only with approval |

~~OPEN-12~~ **Resolved 19 Nov 2026:** Laravel 13 approved by the student (ADR-002).

No domain, hosting provider, budget figure or missing-brief content has been invented.

---

## 7. Phase 2 database decisions (24 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-015 | `from_state`/`to_state` on `work_order_events` are native `work_order_state` enums, not `varchar` | Accepted | Stricter than requirements §8.2; consistent with plan §B.3 |
| ADR-016 | `audit_events`, `plan_baseline_history`, `work_order_events`, `spare_movements` are append-only via `BEFORE UPDATE OR DELETE` triggers | Accepted | Exceeds the minimum (audit only); matches plan "append-only" wording |
| ADR-017 | Meter monotonicity enforced by a `max(reading_hours)` trigger per asset | Accepted | Stricter than "latest reading" rule; rollover/replacement documented as a limitation |
| ADR-018 | Closed work orders advance plan baselines at seed time (P03 → 2026-11-18, P05 → 4100.00 h) | Accepted | Consistent with FR-18; baselines differ from the illustrative matrix for those two plans |

---

## 4. Version policy

- Pin exact versions in `composer.lock`, `package-lock.json` and Docker image digests.
- Record installed versions in the README and deployment record.
- Do not use floating `latest` tags in the committed Compose file.
- Re-verify compatibility before any major upgrade.
- Security fixes take priority over feature work near release.

---

## 5. Change procedure

Any change to an **Accepted** decision requires:

1. A new ADR entry in this file (or a superseding entry).
2. A note in the Phase report or implementation notes.
3. Confirmation that no lecturer-mandated requirement is weakened.

Changes to **Provisional** defaults may be made during implementation with a one-line note in the relevant phase report.

---

## 6. Development tooling — AI MCP servers (24 November 2026)

**Status:** Accepted. This records developer tooling only; it does **not** change ADR-002 (stack) or ADR-003 (container-only runtime).

| Item | Value |
|---|---|
| Laravel Boost | **2.10.4** (`laravel/boost`, `--dev`) |
| Laravel / PHP (container) | **13.43.0** / **8.4.28** |
| OpenCode | **v2.3.2**, V2 `mcp.servers` schema |
| Node / npm | **22.22.1** / **9.2.0** |
| Playwright MCP | `@playwright/mcp@latest` (headed default), bundled Chromium revision 1255 |
| Host PHP | 8.5.4 — host Composer/scaffolding only; **not** used by the Boost MCP server |

### 6.1 Scopes and configuration

- **Laravel Boost — project scope.** `opencode.json` registers `laravel-boost` as `docker compose exec -T app php artisan boost:mcp`, with the project root as working directory. Boost therefore executes under PHP 8.4 inside the `app` container, consistent with ADR-003.
- **Playwright — global scope.** `~/.config/opencode/opencode.json` registers `playwright` for all projects. It runs headed by default (browser visible) and uses the installed Chromium binary; the absolute browser path lives only in the user-level global config and is not committed.
- **Preserved.** The existing Ollama provider/model (`ollama/qwen2.5-coder:14b`) is unchanged.
- **Generated agent files.** Boost wrote `AGENTS.md`, `CLAUDE.md`, `boost.json`, `.mcp.json`, `.agents/` and `.claude/`. These are agent instruction/configuration files, not application code.

### 6.2 Start and verify

```sh
cd ~/laravel/CMMS_S79244
docker compose up -d
docker compose exec -T app php artisan boost:mcp   # starts; exits 0 when stdin closes
opencode mcp list                                   # expect: laravel-boost connected, playwright connected
```

### 6.3 Functional verification (executed 24 Nov 2026)

- **Boost:** default connection `pgsql`; schema read from PostgreSQL 18; `get-absolute-url` returned `http://localhost:8080`; Laravel 13.x documentation search returned results; 10 routes listed.
- **Playwright:** opened `https://demo.playwright.dev/todomvc`, added the todo "MCP smoke test", confirmed it appeared ("1 item left"), then closed the browser.

### 6.4 Deliberate limitation

These are general-purpose development assistants. They do **not** satisfy the assignment's separate read-only MCP deliverable (ADR-014; manual pp. 10–12). That deliverable still requires a purpose-built, read-only MCP server for the CMMS, with its own design and evidence.

### 6.5 Portability fix (24 November 2026)

The absolute host project path has been removed from both tracked MCP files:

- `opencode.json` — now uses `"cwd": "."`. This is supported by the OpenCode local-server schema; relative paths resolve from the workspace.
- `.mcp.json` — the Claude Code stdio schema defines no `cwd` field, so the Docker project directory is supplied as `--project-directory ${CLAUDE_PROJECT_DIR:-.}` (documented `${VAR:-default}` expansion). The redundant `wsl.exe` wrapper was removed; the Docker execution command is otherwise unchanged.

Verified after the change: both files parse as valid JSON, `opencode mcp list` reports `laravel-boost` and `playwright` connected, Boost returned `http://localhost:8080`, and Playwright loaded `https://example.com`. No credentials are stored in either file; `.env` remains ignored.

---

## 8. Phase 5 meter-reading decisions (26 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-019 | Meter readings are written by `MeterReadingService` inside a database transaction that locks the asset row (`SELECT … FOR UPDATE`) before checking monotonicity and inserting | Accepted | Serialises concurrent submissions per asset; the `meter_readings_no_decrease` trigger remains the final integrity backstop |
| ADR-020 | `reading_at` is stored as a true UTC instant (`timestamptz`); form input is interpreted in `Asia/Kuala_Lumpur` and converted to UTC, and display converts back to KL | Accepted | Matches ADR-011. The Phase 2 seeder wrote UTC-labelled wall-clock strings, so the 16 existing development rows stored 09:30 UTC (17:30 KL) instead of the intended 09:30 KL. The seeder was corrected for fresh databases and the 16 legacy rows were corrected with a narrowly scoped, transactional command (`php artisan cmms:correct-legacy-meter-timestamps --apply`); a fresh backup is retained and the command is idempotent. |
| ADR-021 | Monotonicity floor is the highest accepted reading per asset; equal readings are accepted; future-dated readings are rejected; backdated increases are rejected; a different value at an already-used instant is rejected | Accepted | UUIDv7 ids are only millisecond-ordered, so `id DESC` cannot deterministically rank conflicting values at the same instant; exact duplicates remain harmless |
| ADR-022 | Withdrawn or standby assets may still receive readings when `has_hour_meter` is true; only the meter flag gates submission | Accepted | FR-05 keeps withdrawn assets as history; no planning document authorises blocking their meter records |
| ADR-023 | Test factories use non-overlapping code prefixes (`AST-####`, `PLN-####`, `TST-SP-####`, `TST-WO-####`) | Accepted | Root cause of intermittent `UniqueConstraintViolationException`: random `A##`/`P##` values collided with seeded `A01…`/`P01…` codes |
| ADR-024 | The 16 legacy seed meter-reading timestamps are corrected by `cmms:correct-legacy-meter-timestamps`, which disables `meter_readings_no_decrease` only inside its transaction and always re-enables it; the command is idempotent and refuses unexpected row states | Accepted | Trigger comparison uses `max(reading_hours)` across all other rows, so updating an earlier row's timestamp would otherwise fail even though hours are unchanged. Backup `/tmp/opencode/p5backup/cmms-pre-phase5-fix.dump` (outside repository) precedes the change. |
| ADR-025 | The audit payload and the value returned by `MeterReadingService::record()` use the normalised UTC instant (`$at->toIso8601String()`) and a refreshed model | Accepted | Eloquent stores the naive UTC wall-clock string on insert, which the `datetime` cast would otherwise re-interpret in the application timezone; the service now refreshes the model before returning. |
| ADR-026 | Phase 6A work orders are created only for active plans by Chief Engineers; the plan and asset must match and the assignee must be an active technician | Accepted | Follows the approved plan/activity rules; duplicate active work orders are rejected by the partial unique index `one_active_work_order_per_plan` and surfaced as a validation error. |
| ADR-027 | Technician visibility is limited to work orders assigned to them; Chief Engineers and Viewers may view all work orders | Accepted | Implements the approved RBAC matrix for 6A; start/submit/close remain unimplemented. |

---

## 9. Phase 6A final verification decisions (27 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-028 | The work-order create route is registered before the `{workOrder}` detail route; reference-allocation collisions are retried up to three times and plan conflicts are mapped from `one_active_work_order_per_plan` to a validation error | Accepted | Fixes the create-page 404 and the misleading conflict message found during final verification. The partial unique index remains the concurrency backstop. |
| ADR-029 | The authoritative development source is `/home/zensworth/laravel/dev/CMMS_S79244`, with Compose/tooling in `/home/zensworth/laravel/dev-CMMS_S79244`; deployment remains `/home/zensworth/laravel/CMMS_S79244` | Accepted | Records the corrected Phase 5A isolation layout. Development uses project `cmms_s79244-dev` on port 8081; deployment uses `cmms_s79244` on port 8080. |

---

## 10. Phase 6B lifecycle decisions (27 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-030 | Lifecycle transitions are implemented in a reusable `WorkOrderLifecycleService` using database transactions and `lockForUpdate`, re-validating state after the lock | Accepted | One event and one audit record per transition, written atomically with the state change. |
| ADR-031 | Completion information is validated per plan trigger (calendar, running hours, dual); actual completion date/hours, notes and optional evidence only; no baseline or meter-reading changes | Accepted | UTC storage with `Asia/Kuala_Lumpur` display; no approval timestamp, current meter value or zero is substituted for missing data. |
| ADR-032 | Chief Engineer return requires a reason of at least 5 characters and preserves the earlier submission in the `returned` event snapshot | Accepted | Completion data is retained on return so the technician can correct and resubmit. |

---

## 11. Phase 6C closure decisions (27 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-033 | Submitted work orders are closed only by the Chief Engineer in one transaction that locks the work order and plan rows | Accepted | Re-validates state and completion data after acquiring the locks; rolls back entirely on failure. |
| ADR-034 | Maintenance baselines advance only from actual completion date and hours, and history records the previous and new values | Accepted | Calendar, hours and dual plans update only their applicable fields; non-applicable fields are preserved. |
| ADR-035 | Closure is idempotent: a repeated request leaves state, baselines, history, events and audits unchanged | Accepted | The state guard rejects a second closure with a validation error. |

---

## 12. Phase 7A spare-parts registry decisions (27 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-036 | Spare-item master data is managed by the Chief Engineer only; stock balances are never edited directly | Accepted | New items start at zero stock; all stock changes are reserved for spare movements. |
| ADR-037 | Low-stock status uses `quantity_on_hand < reorder_level` | Accepted | Equality with the reorder level is reported as OK. |
| ADR-038 | All authenticated active users may view spare inventory and movement history; only the Chief Engineer may create or edit master data | Accepted | Hiding controls is not authorization; policies and middleware enforce access. |

---

## 13. Phase 7B stock movement decisions (27 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-039 | Stock changes use signed spare movements with row locking and one transaction | Accepted | Receipt, adjustment and issue update `quantity_on_hand`, insert the movement and write audit records atomically. |
| ADR-040 | Stock can be issued only to active work orders by the Chief Engineer or the assigned Technician | Accepted | Closed work orders cannot receive spare issues. |
| ADR-041 | Stock movements use exact decimal arithmetic with `bcadd` and `bcsub` | Accepted | No floating-point arithmetic is used for inventory quantities. |

---

## 14. Phase 7C inventory integrity decisions (27 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-042 | Duplicate stock submissions are prevented only in the browser; server-side idempotency is not implemented | Accepted | Repeated identical valid requests remain separate movements. |
| ADR-043 | Issuing stock to submitted work orders remains permitted for active work orders | Accepted | The approved requirements do not require rejection after submission; the behaviour is documented. |
| ADR-044 | The seeded `SP-001` ledger discrepancy is reported but not corrected | Accepted | Correcting demonstration stock would violate data-preservation requirements. |

---

## 15. Phase 8A dashboard decisions (27 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-045 | Dashboard due status is calculated only through the existing DueStatusCalculator | Accepted | No second scheduling implementation was introduced. |
| ADR-046 | Technician work-order statistics are scoped to assigned work orders | Accepted | Chief Engineer and Viewer see aggregate totals for all work orders. |
| ADR-047 | Dashboard inventory low-stock status uses quantity_on_hand < reorder_level | Accepted | Consistent with Phase 7A and 7B. |

---

## 16. Phase 8B reporting decisions (27 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-048 | Reports use GET query parameters and server-side validation | Accepted | Filters are preserved across pagination and rejected safely when invalid. |
| ADR-049 | Technician report visibility is scoped to assigned work orders and related movements | Accepted | Filters cannot expose records outside the Technician's authorization. |
| ADR-050 | The dashboard no longer sums spare-item quantities across incompatible units | Accepted | It displays the count of active spare-item types instead. |

---

## 17. Phase 8C CSV export decisions (27 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-051 | CSV exports reuse the existing report query methods and authorization scopes | Accepted | Avoids a second reporting implementation. |
| ADR-052 | Formula injection is neutralised by prefixing dangerous text with an apostrophe | Accepted | Trusted numeric quantities, including negative stock movements, remain numeric. |
| ADR-053 | CSV files include a UTF-8 BOM and use streamed output | Accepted | Improves Excel compatibility and avoids loading all records into memory. |

---

## 18. Phase 9.1 audit trail decisions (27 November 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-054 | Audit-log access is granted to Chief Engineer and Viewer only | Accepted | Technicians remain unable to view the global audit log. |
| ADR-055 | Audit payloads are sanitized and rendered with Blade escaping | Accepted | Sensitive keys are redacted and user-controlled text cannot execute. |
| ADR-056 | Audit events are append-only at the database level | Accepted | PostgreSQL triggers prevent updates and deletes. |

---

## 19. Phase 9.2 security-hardening decisions (2 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-057 | Security response headers are applied globally at the HTTP-kernel boundary | Accepted | Headers cover guest, authenticated, redirect and error responses; authenticated responses also receive private no-store caching. |
| ADR-058 | CSP temporarily permits inline scripts and styles | Accepted | Required by existing inline styles and one inline work-order script; no external script or style origins are allowed. |
| ADR-059 | CSV neutralisation treats leading whitespace, Unicode separators and control characters as hazards before formula prefixes | Accepted | Standalone leading tab, carriage return and line feed are also neutralised; trusted numeric quantities remain unquoted. |
| ADR-060 | Audit redaction is recursive and redacts entire subtrees under sensitive parent keys | Accepted | Key matching normalises case and separators; historical audit events are never rewritten. |
| ADR-061 | CSRF tests exercise the real middleware with the framework unit-test bypass disabled | Accepted | Production CSRF protection was not weakened; a real tokenless HTTP request returned 419. |
| ADR-062 | Report date-boundary fixtures set the test clock before seeding | Accepted | Keeps the date-filter test deterministic without changing report behaviour or coverage. |
| ADR-063 | Dependency patch upgrades are deferred until explicit approval | Accepted | Five Symfony advisories are tracked; practical exposure is low for current application flows. |

---

## 20. Phase 9.2 closeout decisions (2 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-064 | Apply only restricted patch-level Symfony security updates | Accepted | `composer update ... -W --patch-only` remediated five advisories without minor/major bumps or unrelated dependency churn. |
| ADR-065 | The synthetic `test.variants` audit event is preserved as an incident record | Accepted | Record 6 exists only in development; appending is immutable and the event is retained until an approved Phase 10 demonstration-data strategy. |
| ADR-066 | Debugging and test fixtures must target `cmms_test` only | Accepted | Prevent recurrence of operational writes from ad-hoc console sessions. |
| ADR-067 | Credential rotation and plaintext credential-file redaction are public-deployment blockers | Accepted | Untracked `.env` files, the Phase 5A report and some snapshots contain confirmed local credential exposure; rotation is approval-gated. |
| ADR-068 | Development and deployment should use distinct session-cookie names | Accepted | Cookies are not port-scoped; shared `localhost` plus the same cookie name creates a low-risk collision when both run concurrently. |
| ADR-069 | Production HTTPS, Secure cookies, HSTS, final `APP_URL` and trusted proxies are deferred to Phase 11 | Accepted | Deployment-only settings; no application code defect. |

---

## 21. Phase 9.3 idempotency decisions (2 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-070 | Stock-movement idempotency is recorded in an additive `stock_movement_requests` table | Accepted | Unique `(actor_id, operation_type, idempotency_key)`; no historical movement is rewritten or back-filled. |
| ADR-071 | Requests are bound to an actor, operation and normalized payload fingerprint | Accepted | SHA-256 over operation, item, work order, two-decimal quantity and trimmed reason. |
| ADR-072 | The key is claimed with `insertOrIgnore` inside the existing stock transaction | Accepted | Balance, movement, audit and idempotency link commit or roll back together; a failed request leaves no successful claim. |
| ADR-073 | A matching replay returns the original movement; a conflicting payload reuse is rejected | Accepted | Current authorization and item/work-order state checks run before replay, so replay never bypasses present restrictions. |
| ADR-074 | Forms generate a fresh UUID per render and preserve it through validation retries | Accepted | Uses a hidden `idempotency_key` field and `old()`; no new JavaScript dependency. |
| ADR-075 | Concurrency is verified with two independent PHP processes against `cmms_test` | Accepted | The checker refuses to run outside the isolated test database; database rows are counted, not just messages. |
| ADR-076 | Operational preservation is proven by restoring the pre-migration backup to a scratch database | Accepted | All 11 existing operational tables matched; only the expected `migrations` row changed; the scratch database was removed. |
| ADR-077 | Phase 9 application scope is accepted with deployment security blockers still tracked | Accepted | Credential rotation, file permissions, cookie isolation and Phase 11 TLS/HSTS/trusted-proxy/CSP work remain public-deployment items. |
| ADR-078 | The Phase 7 “spare item first” lock-order sentence is superseded by the committed code order | Accepted | The Phase 7B checkpoint already locks work order then spare item for issues; current closure and idempotency paths follow the same consistent order. |

---

## 22. Phase 9A.1 UI foundation decisions (2–3 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-079 | The UI direction is Professional Maritime Enterprise | Accepted | Restrained maritime navy/cyan palette, operational clarity and no decorative invented data. |
| ADR-080 | Design tokens are defined CSS-first for Tailwind v4 | Accepted | Semantic CSS variables cover surfaces, text, borders, actions, status, sidebar and shadows in both themes. |
| ADR-081 | Dark mode is class-based with a browser-local preference and system fallback | Accepted | `html.dark`, `cmms-theme`, `prefers-color-scheme`, and a pre-paint head bootstrap prevent theme flash. |
| ADR-082 | The application shell uses a collapsible sidebar and a responsive drawer without a JS framework | Accepted | Vanilla `resources/js/app.js` provides persistence, Escape handling, focus return and scroll lock. |
| ADR-083 | Reusable presentation components live under `x-ui.*` | Accepted | Buttons, cards, alerts, badges, inputs, page headers, empty states and nav links are Blade-only and route-agnostic. |
| ADR-084 | Legacy module markup is retained for 9A.1 with a scoped dark compatibility layer | Accepted | Module screens remain functional and legible until their scheduled rebuild in 9A.2–9A.4. |
| ADR-085 | Phase 9A.1 introduces no new dependency, migration or role change | Accepted | Existing Vite/Tailwind/font tooling is reused; authentication, authorization and idempotency contracts are untouched. |
| ADR-086 | Meter readings do not receive an invented standalone route | Accepted | The existing per-asset readings route remains the only access path; no fake navigation destination is created. |

---

## 23. Phase 9A.2 operational UI decisions (3 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-087 | Dashboard presents only aggregates already supplied by `DashboardController` | Accepted | No fabricated trends, targets, sparklines or cross-unit stock totals were added; the spare metric remains a count of active item types. |
| ADR-088 | Due status and plan progress reuse the authoritative `DueStatusCalculator` and `DueStatus` values | Accepted | Progress bars are presentation-only derivations from remaining days/hours and plan intervals, guarded for missing or zero data; no second scheduling calculation or invented due-soon threshold exists. |
| ADR-089 | Vessel profile displays only persisted particulars | Accepted | The `Vessel` model stores code, name and description only, so no technical specifications, certificates or photographs were invented. |
| ADR-090 | Meter readings remain on the existing per-asset route | Accepted | The asset detail page and its existing readings route are the only access paths; no standalone route or navigation item was created. |
| ADR-091 | The readings chart plots only the real readings on the current page | Accepted | The chart is labelled as the current page and is not presented as a full-history trend; no synthetic points were added. |
| ADR-092 | Status, criticality and progress presentation is isolated in reusable `x-ui.*` components | Accepted | `stat-card`, `progress-bar`, `criticality-badge`, `service-status-badge` and `due-state-badge` are Blade-only and do not alter business state. |
| ADR-093 | Phase 9A.2 changes presentation only | Accepted | Routes, controllers, policies, validation, CSRF, idempotency fields, stock arithmetic, due semantics and security headers were not changed for visual reasons. |
| ADR-094 | Dense module tables hide lower-priority columns on small screens | Accepted | Core operational values stay visible; hidden metadata is repeated in compact form or remains available on wider viewports. |

---

## 24. Phase 9A.3 work-order and inventory UI decisions (3 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-095 | Work-order lifecycle presentation derives only from the existing `WorkOrderState` and event history | Accepted | The four-stage indicator is presentation-only; no priority, deadline, state or transition was introduced. |
| ADR-096 | Return-for-correction resets the Submitted stage in the lifecycle indicator | Accepted | An in-progress work order with a Returned event shows the return warning and marks the submitted stage incomplete rather than leaving it visually complete. |
| ADR-097 | Stock status keeps the strict database comparison `quantity_on_hand < reorder_level` | Accepted | Equality is not below reorder; zero stock with zero reorder is not below reorder. Zero-stock text is supplementary and never overrides the authoritative status. |
| ADR-098 | Stock-position bars use a shared derived scale and are explicitly not a capacity | Accepted | The scale spans the larger of on-hand and reorder level, preserves exact quantities/units and does not imply a maximum stock level that is not stored. |
| ADR-099 | Every stock movement form keeps its own idempotency key | Accepted | Rendered receipt, adjustment and issue forms retain hidden `idempotency_key` fields with fresh UUIDs and distinct keys; old input is reused only for the matching retried operation. |
| ADR-100 | Phase 9A.3 changes presentation only | Accepted | Controllers, services, models, policies, routes, requests, migrations, lifecycle rules, stock arithmetic, transaction/locking behaviour and security headers were not changed. |

---

## 25. Phase 9A.4 report and audit UI decisions (4 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-101 | Report navigation links only to the four existing report routes | Accepted | No report-overview route, report type or server metric was created. |
| ADR-102 | Report exports keep the existing server-streamed CSV contract | Accepted | Export links reuse current query parameters and existing authorization scopes; no client-side CSV generation was introduced. |
| ADR-103 | Report status presentation reuses the existing badges and calculators | Accepted | Maintenance due status comes only from `DueStatusCalculator`; work-order and movement badges reuse their existing enums; stock status keeps `quantity_on_hand < reorder_level`. |
| ADR-104 | Audit action labels may be friendly while retaining the original identifier | Accepted | Known actions receive readable labels; unknown actions use a neutral headline fallback without invented meaning. |
| ADR-105 | Audit before/after payloads are rendered only from controller-redacted strings | Accepted | Blade decodes the supplied `$before` and `$after` strings; it never reads raw model payloads or bypasses recursive redaction. |
| ADR-106 | Audit payload rendering distinguishes absent fields from explicit nulls | Accepted | Only recorded keys are shown; a recorded null is labelled `null`, booleans/numbers keep their type treatment, and nested objects/lists render recursively with escaped output. |
| ADR-107 | Dense report and audit tables repeat essential values compactly on small screens | Accepted | Lower-priority columns are hidden at narrow widths while core record identity, state and quantities remain visible; page-level horizontal overflow is avoided. |
| ADR-108 | Phase 9A.4 changes presentation only | Accepted | Controllers, services, models, policies, routes, requests, migrations, report definitions, CSV security, redaction, authorization and security headers were not changed for visual reasons. |

---

## 26. Phase 9A.5 final closeout decisions (4 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-109 | The account directory uses the shared page-header/card/table/badge patterns and stays read-only | Accepted | Only presentation changed; Chief Engineer authorization and the absence of account mutation routes are preserved. Mobile layout repeats email and role beneath the name. |
| ADR-110 | The custom 403 page uses the pre-paint theme bootstrap and semantic design tokens | Accepted | The server still returns HTTP 403; explanation, dashboard/sign-in destination and no-change statement are preserved. No protected content is shown. |
| ADR-111 | Stock status exposes semantic `data-stock-status` values for row-scoped tests | Accepted | Values derive from the same strict comparison as the visible badge; the Phase 9A.4 test now asserts the searched item's state instead of a presentation CSS class. |
| ADR-112 | Phase 9A.5 changes presentation and UI-test semantics only | Accepted | No route, controller, model, policy, middleware, migration, business rule, export contract, audit redaction or security header changed. |

---

## 27. Phase 10A.2A dependency remediation decisions (5 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-113 | Update `laravel/framework` to the lowest patched 13.x release, v13.44.1 | Accepted | Resolves `CVE-2026-142610` / `PKSA-7567-ypy7-f3yn` without a major upgrade, unrestricted update or supporting dependency change. |
| ADR-114 | Keep the remediation restricted to the development lockfile | Accepted | `composer.json`, application source, security middleware, configuration, CSP, sessions and operational data were not changed. Deployment dependencies remain read-only until the approved release process. |
| ADR-115 | Do not add a resource-exhaustion regression test | Accepted | The advisory concerns extreme numeric input; safely attacking the application would be destructive and the existing numeric validation contracts are already covered. Verification used the locked audit, platform check, full regression and minimal browser smoke. |

---

## 28. Phase 10A.2B.1 recovery and permission decisions (5 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-116 | Reinstall dependencies from the unchanged lockfile with Ubuntu-packaged Composer 2.9.5 | Accepted | Removes uncertainty about the earlier unverified temporary PHAR. `composer.lock` was not modified; Laravel remained v13.44.1 and regression stayed 306 / 1425. |
| ADR-117 | Use group `www-data` read (`0640`) on live `.env` files instead of `0600` | Accepted | File-permission remediation is complete with this single justified exception: Apache workers run as `www-data` and read `.env` per request, so `0600` would break the application. Owner remains the project user; group is narrowly scoped. |
| ADR-118 | Keep recovery backups as restricted plaintext (`0600` in `0700`) until an approved encryption passphrase workflow exists | Accepted | Backups are permission-restricted plaintext, not encrypted; encryption is outstanding. Secret-bearing env/role checksums stay only in the restricted manifest. Encryption must be decryption-tested before any plaintext copy is removed. |
| ADR-119 | Verify backups by restoring into an isolated `postgres:18-alpine` container with no network or volume | Accepted | Both dumps restored with zero errors and exact fingerprint matches, without touching operational databases or `cmms_test`. This proves database-level recovery only, not cluster-level role recovery or disaster-recovery certification. |
| ADR-120 | Recommend, but do not perform, APP_KEY rotation in 10A.2B.2 | Accepted | Exposed copies match current keys. No encrypted casts/columns were identified, but that does not prove all encryption usage is absent; `Crypt`, signed URLs, queued payloads, cookies and dependencies must be inspected first. Rotation must be approved and paired with session invalidation. |
| ADR-121 | Withdraw the earlier claim that no tracked historical report contained credentials | Accepted | The Phase 5A report contains literal historical seed passwords and a placeholder DB password; the seed values do not match current credentials. Redaction remains in Phase 10A.2B.2. |

---

## 29. Phase 10A.2B.2 credential and session decisions (5 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-122 | Rotate database role passwords together with the environment files and seed values | Accepted | Development and deployment received independent secrets; the running DB containers and volumes were not recreated. Live role and future init values are now aligned, but running init-time container drift remains for 10A.2C. |
| ADR-123 | Verify DB password state with the SCRAM verifier, not only a live connection | Accepted | `pg_hba` trusts local/host connections, so neither a successful nor a failed connection challenges the password. The stored verifier matches the new secret and not the old one in both environments; actual password-authenticated acceptance/rejection is pending 10A.2C. Trust rules are an explicit production blocker. |
| ADR-124 | Rehash all five demo accounts per environment with Laravel `Hash` and clear remember tokens | Accepted | Only `users.password`, `users.remember_token` and `users.updated_at` changed; identities, roles and active flags were preserved and the inactive account stayed inactive. |
| ADR-125 | Invalidate the database `sessions` table and verify an old browser cookie is rejected | Accepted | The database driver was confirmed as the store; a pre-truncation authenticated context was replayed and redirected to `/login`. Cookie names and final session configuration remain 10A.2D. |
| ADR-126 | Deliver demo and database credentials as separate `0600` local files in a `0700` directory | Accepted | Files are permission-restricted plaintext, not encrypted; the user must transfer them to a password manager locally. No secret entered the AI conversation or Git. |
| ADR-127 | Redact the three confirmed literal historical values in the Phase 5A report | Accepted | `Hash::check` matched no account and the value equals no current or previous DB/seed secret. Redaction does not remove the value from earlier Git commits. |
| ADR-128 | Keep APP_KEY unchanged and retain rotation as a blocker | Accepted | No application encryption usage, signed URLs, encrypted casts or encrypted sessions were found. Framework rotation support exists (`config/app.php` `previous_keys`, `Encrypter::getPreviousKeys()`), but `APP_PREVIOUS_KEYS` is unset; absent application usage is not absent capability. Cookies depend on the key and historical copies were exposed. Rotation needs a separate approved and verified change. |

---

## 30. Phase 10A.2C.2 authentication and least-privilege decisions (6 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-129 | Separate the development database-initialisation administrator from the application runtime credential | Accepted | Compose uses `POSTGRES_ADMIN_*` for initialisation and healthchecks, `.env.app` for the application, and the mounted `.env` for runtime credentials only. The database container was not recreated; only the application was. |
| ADR-130 | Retain `cmms` as a peer-mapped break-glass administrator and deny root peer access | Accepted | `pg_ident` maps only the `postgres` OS identity to role `cmms`; all other local, loopback and TCP paths use SCRAM. The peer rule covers all databases so maintenance does not fall through to password authentication. |
| ADR-131 | Use a NOLOGIN owner, a migrator membership, and membership-free runtime and test roles | Accepted | `cmms_owner` owns the database, schema and objects; `cmms_migrator` is its only member; `cmms_app` has no memberships and cannot create, own or delegate objects. `cmms_test_owner` and `cmms_test` provide the isolated test path. |
| ADR-132 | Limit runtime `UPDATE` on `users` to `remember_token` and `updated_at` | Accepted | User management in the application is read-only. All other user columns, including `password` and `name`, are not runtime-updatable. |
| ADR-133 | Cut the deployment application over through an untracked Compose override and protected password file | Accepted, interim | `compose.override.yaml` replaces the database environment with `POSTGRES_USER=cmms` and `POSTGRES_PASSWORD_FILE`; deployment `.env` holds only runtime credentials. `.git/info/exclude` hides only the override, preserving tracked Compose, `HEAD`, the status hash and all ten entries. Permanent reconciliation is deferred to 10A.2C.3. |
| ADR-134 | Treat a PostgreSQL `GRANT` no-op as safe only after effective-privilege inspection | Accepted | `GRANT` may return success with `WARNING: no privileges were granted`. Safety was proven by an unchanged ACL hash, no target privilege, and no `WITH GRANT OPTION` on the runtime role, in both development and deployment. |
| ADR-135 | Withhold final acceptance and request targeted rotation for both sensitive-output incidents | Accepted, completed | The development demo passwords and five database runtime/migrator/test secrets were printed into tool output and were valid. Exactly those ten credentials were rotated in development first, then deployment; every previous value is rejected and every replacement verified. Administrator passwords, deployment demonstration passwords, seed passwords, `APP_KEY`, role attributes, memberships, ownership, ACLs and `pg_hba`/`pg_ident` are untouched. Rotation cannot erase the earlier appearance in retained logs. |

---

## 31. Phase 10A.2C.3 persistence and deployment reconciliation decisions (7 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-136 | Make role, ownership, grant and authentication bootstrap reproducible through canonical init scripts | Accepted | `02-provision-roles.sh` runs only on an empty data directory; `provision-runtime-grants.sh` is explicit and idempotent. Both are byte-identical in development and deployment. No existing-volume startup mutates the operational database. |
| ADR-137 | Deliver database credentials as Docker secrets, with administrator, migrator, runtime and test credentials separated | Accepted | `.env.app` holds runtime credentials only; initialisation uses `POSTGRES_ADMIN_USER`/`POSTGRES_PASSWORD_FILE`; app and migrator secrets mount only into the database. The application container has no `POSTGRES_*` or migrator variables. Secret files are `0640` group `70` so only the host user and the container `postgres` user can read them. |
| ADR-138 | Give each environment an explicit Compose project name and its own volume/network scope | Accepted | Development uses `cmms_s79244-dev`; deployment uses `cmms_s79244`. This prevents invocation-dependent project identity and accidental cross-environment container creation. Volumes remain independent (`cmms_s79244-dev_pgdata`, `cmms_s79244_pgdata`). |
| ADR-139 | Reconcile deployment Compose drift permanently, replacing the interim override | Accepted | Authorised edits to tracked `compose.yaml` plus tracked provisioning/config files. The override and its `.git/info/exclude` entry were removed after verification. Deployment `HEAD` is unchanged; the status hash moved to `1c43370c…226d5e18` with the original ten entries preserved. |
| ADR-140 | Recreate only the deployment database container against the exact existing volume | Accepted and completed | After verified dumps and isolated restore, `ab0f0b455a2f` was replaced by `7bbf69a56310` reusing `cmms_s79244_pgdata` (creation timestamp unchanged). No volume was deleted, reinitialised or restored over. The application was recreated only to load `.env.app`. |
| ADR-141 | Do not modify the tracked legacy `01-create-test-database.sh` | Accepted | Deployment mounts only `02-provision-roles.sh`, so the legacy script cannot run. This avoids a tracked-file change and prevents a redundant test database on fresh deployment initialisation. |
| ADR-142 | Leave the pre-existing deployment `cmms_test` database in place and record it as drift | Accepted | It was created by the historical init mount and is owned by `cmms`; no test role exists. Removing or adopting it modifies operational data and requires separate approval. |
| ADR-143 | Reuse the accepted privilege-matrix evidence because effective security state is unchanged | Accepted | Roles, memberships, `SET ROLE` settings and non-test database/schema/object ACLs are byte-identical to the pre-change capture. The suite still passes 306 tests / 1425 assertions against `cmms_test` only. |

---

## 32. Phase 10A.2D application-security and closeout decisions (7 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-144 | Rotate APP_KEY independently in each environment after confirming no persistent encrypted data | Accepted and completed | No encrypted casts, `Crypt` usage, signed URLs or encrypted queued/session payloads were found. New distinct `base64:` keys were written only to protected runtime env files; `APP_PREVIOUS_KEYS` remains unset and previous keys are inactive. Only application containers were recreated. |
| ADR-145 | Use distinct environment-specific session-cookie names | Accepted and completed | Development uses `cmms_s79244_dev_session`; deployment uses `cmms_s79244_session`. Cookies are `HttpOnly`, `SameSite=Lax`, host-only and non-Secure for local HTTP. Session regeneration, logout invalidation, CSRF and cross-environment isolation were verified. |
| ADR-146 | Rotate exactly the ten demonstration passwords exposed by the Tinker echo incident | Accepted and completed | The second credential-exposure incident affected only the five demo accounts per environment. A reviewed file-fed script generated bcrypt hashes and hash-only SQL; old values were rejected 5/5 and replacements verified 5/5 per environment. No other credential was rotated. |
| ADR-147 | Prohibit Tinker and any source embedding for credential-bearing operations | Accepted | After two exposure incidents, credentials must be read internally by reviewed standalone scripts that emit only fixed status, counts and booleans. Secrets must never enter executable source, arguments, echoed SQL/PHP or verbose exceptions. |
| ADR-148 | Keep local HTTP cookies non-Secure and defer HTTPS/HSTS/proxy configuration | Accepted | Secure-only cookies would break the current `http://localhost` access. Production requirements (HTTPS redirect, `SESSION_SECURE_COOKIE=true`, trusted proxies, HSTS after stability) are documented for Phase 11. |
| ADR-149 | Document but do not execute the GPG encrypted-backup workflow | Accepted, pending | Encryption requires the user’s private passphrase. The workflow uses GPG symmetric AES-256 with pinentry, decrypt/checksum verification and isolated restoration. Backup encryption is recorded as pending until the user executes and verifies it with Phase 10B. |
| ADR-150 | Preserve the pre-existing deployment `cmms_test` database | Accepted | It remains owned by `cmms`; the restricted `cmms_app` role is denied access. Deletion or adoption requires separate operational approval. Fresh deployment initialization does not create test roles or databases. |
| ADR-151 | Do not refactor CSP in this phase | Accepted | Existing headers are reasonable, but CSP still permits `script-src 'unsafe-inline'` and `style-src 'unsafe-inline'`. Tightening needs a dedicated nonce/hash change and belongs to Phase 11; no optional large refactor was performed. |

---

## 33. Phase 10B backup and recovery decisions (7 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-152 | Treat the user-assisted GPG AES-256 archive as the authoritative final recovery archive | Accepted and verified | The user encrypted the package privately; the encrypted archive checksum and extracted-package `SHA256SUMS` passed, and `diff -qr` confirmed the extracted package matched the original. Restoration used the extracted files, not the plaintext originals. |
| ADR-153 | Restore into disposable PostgreSQL 18.7 containers with independent volumes, no network and no host ports | Accepted and completed | All four databases (`cmms` and `cmms_test` in both environments) were restored without touching operational containers, volumes or databases. Scratch containers and volumes were removed afterwards. |
| ADR-154 | Re-apply `GRANTED BY cmms` memberships as `SET ROLE cmms` in scratch environments only | Accepted | The captured role script is correct for the operational cluster but the scratch `postgres` superuser lacks ADMIN on the target role. The workaround is confined to disposable containers; extracted files were not edited. |
| ADR-155 | Apply explicit `public` schema ownership and database ACLs after `pg_restore --no-owner` | Accepted | `--no-owner` restores object ownership through `--role` but leaves the `public` schema owner and database-level ACLs at defaults. The captured schema ownership and database ACLs must be applied explicitly for a faithful recovery. This is documented in the Phase 10B procedure. |
| ADR-156 | Accept the isolated database restore as Phase 10B evidence, not full application clean-install verification | Accepted | Restored fingerprints, counts, roles, ACLs, constraints, indexes, sequences, triggers and authentication matched. Application installation and HTTP behaviour remain Phase 10C. |
| ADR-157 | Leave the nine historical recovery snapshots unencrypted pending user action | Accepted, pending | They remain `0700`/`0600` but are not encrypted. A user-assisted GPG loop is documented; encryption is not claimed until executed and verified. No historical artifact was deleted. |

---

## 34. Phase 10C.2A portable installation decisions (9 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-158 | Make the tracked `compose.yaml` the portable installation definition using Docker secrets | Accepted | `POSTGRES_PASSWORD_FILE`, per-service `secrets:`, a read-only PostgreSQL config mount, `CMMS_PROVISION_TEST_DB=true` and relative paths replace the external-compose dependency. The canonical provisioning scripts are reused unchanged. |
| ADR-159 | Keep runtime and migration database passwords in Docker secret files, not `.env` | Accepted | `docker/entrypoint.sh` resolves `DB_PASSWORD_FILE` and fails closed if unreadable. Runtime uses `cmms_app`; migrations override to `cmms_migrator`. Administrator and test passwords never enter the application environment. |
| ADR-160 | Generate credentials with the required `postgres:18-alpine` image | Accepted | Avoids host PHP/Node/OpenSSL. Generates administrator, runtime, migration, test and per-account demo passwords plus `APP_KEY`; preserves existing values, refuses empty files, prints no secrets. |
| ADR-161 | Do not use fixed Compose project or container names | Accepted | Installations are scoped with `-p`/`COMPOSE_PROJECT_NAME`; networks and volumes are project-scoped; PostgreSQL publishes no port; the app binds loopback only. |
| ADR-162 | Retain the legacy `CMMS_SEED_PASSWORD` fallback until 10C.2B | Accepted, superseded by ADR-167 | Per-account seeding via `CMMS_DEMO_PASSWORDS_FILE` is implemented. Existing runtime behaviour is unchanged; re-seeding now requires the explicit opt-in in ADR-167. No existing password or seed record is changed. |
| ADR-163 | Classify 10C.2A as statically verified, not runtime-proven | Accepted | Shell/Compose/credential validations pass in synthetic fixtures, but PostgreSQL initialisation and container secret readability are deferred to the disposable stack in 10C.2C. A successful clean installation is not claimed yet. |

---

## 35. Phase 10C.2B installation packaging decisions (9 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-164 | Long-running `app` receives only the runtime database secret | Accepted | Migration, test, administrator and demo credentials are not mounted into the normal application service. Secret scoping is verified statically; container-level verification is 10C.2C. |
| ADR-165 | Run migrations, seeding and tests as scoped one-off `ops`-profile services | Accepted | `migrate` uses `cmms_migrator`; `seed` uses `cmms_migrator` plus demo credentials and disables the legacy fallback; `test` uses `cmms_test` with `APP_ENV=testing`. No long-running privileged containers. |
| ADR-166 | Store per-account demo passwords as plaintext in a protected Docker secret file | Accepted | `CMMS_DEMO_PASSWORDS_FILE` holds `email<TAB>password`; `UserSeeder` validates the complete set, hashes with `Hash::make`, and never re-hashes pre-hashed values. The file is Git-ignored and `0600`. |
| ADR-167 | Require explicit opt-in for the legacy shared seed password | Accepted | `CMMS_ALLOW_LEGACY_SEED_PASSWORD=true` is required for `CMMS_SEED_PASSWORD`; a fresh installation never silently falls back to a shared password. Existing runtimes are unaffected, but re-seeding an existing installation requires this flag; compatibility is an explicit opt-in, not an implicit fallback. |
| ADR-168 | Never rotate an existing APP_KEY; refuse malformed keys | Accepted | The generator preserves valid keys and rejects empty, malformed, undersized or inconsistent keys. Empty initialisation is limited to a newly created `.env` or `CMMS_ALLOW_APP_KEY_INIT=1`. |
| ADR-169 | Build frontend assets in the multi-stage image, not a shared assets volume | Accepted | `node:22` with `npm ci` and `vite build` produces `public/build` inside the image; `.dockerignore` excludes stale host artifacts, `.env*` and `secrets/`. No source bind mount and no `public/build` volume, so rebuilding always serves current assets. |
| ADR-170 | Provide a dedicated `test` Compose service for isolated execution | Accepted | The service uses `cmms_test` and `APP_ENV=testing` and retains the existing bootstrap/`TestCase` database safety gates. Full-suite execution in a fresh installation remains 10C.3. |

---

## 36. Phase 10C.2C fresh-install verification findings (9 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-171 | Record 10C.2C as FAILED on a blocking secret-readability defect | Accepted | File-backed Compose secrets preserve host uid/mode (`0600`), but `postgres:18-alpine` runs init scripts as uid 70, so `02-provision-roles.sh` cannot read them. The clone, network, volume and db container are preserved for review. |
| ADR-172 | Do not apply an uncommitted workaround to force the installation through | Accepted | No committed source, image, operational credentials or database were changed. A successful run must use only committed installation resources. |
| ADR-173 | Require a provisioning readiness check, not just server liveness | Accepted, pending fix | The `restart: unless-stopped` policy restarted PostgreSQL after the failed init and reported `healthy`, making `up -d --wait db` a false positive. A future fix must fail readiness unless roles and hardened HBA are present. |
| ADR-174 | Prefer a root-run db entrypoint that stages secrets for the postgres user | Proposed | Compose ignores secret `uid`/`gid`/`mode`; a wrapper that copies mounted secrets to a postgres-owned directory, then execs the official entrypoint, is the minimal portable correction. Approval required before implementation. |

---

## 37. Phase 10C.2C-R1 corrective decisions (9 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-175 | Stage db secrets in a root-run wrapper, not via Compose secret uid/gid/mode | Accepted | Compose ignores those fields for file secrets. The wrapper copies mounted secrets (source `0600`) into a postgres-owned tmpfs dir at `0400`, deriving uid/gid from the image. Host files stay `0600`/`0700`. |
| ADR-176 | Keep provisioning-script compatibility via `CMMS_INIT_SECRETS_DIR` | Accepted | `02-provision-roles.sh` reads `${CMMS_INIT_SECRETS_DIR:-/run/secrets}`, so operational environments without the variable are unaffected. |
| ADR-177 | Replace `pg_isready`-only health with provisioning-aware readiness | Accepted | The check requires a completion marker plus live roles, memberships, non-superuser runtime, SCRAM and no trust/parse-error rules; it needs no application tables, so migrate can still run. |
| ADR-178 | Write the completion marker only after all provisioning steps succeed | Accepted | Marker lives in `$PGDATA` (cluster-scoped), mode `0600`; a stale marker alone cannot pass because readiness also inspects the live cluster. |
| ADR-179 | Fix the init-time HBA reload to use the Unix socket | Accepted | The init cluster does not listen on TCP; peer recovery via `admin_map` applies on the local socket. |
| ADR-180 | Default the wrapper to `postgres` when no args are supplied | Accepted | Compose clears the image CMD when `entrypoint:` is set; the wrapper restores the official default server command. |
| ADR-181 | No corrective change required for app/migrate/seed/test secret reading | Accepted | Those services run as root before dropping to `www-data`; the app-image probe confirmed root can read the `0600` secret while `www-data` cannot. Existing per-service secret scoping is preserved. |

---

## 38. Phase 10C.2C retry decisions (9 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-182 | Accept the second fresh-clone installation as installation acceptance | Accepted | Genuine clone of `ae9d996…` provisioned, migrated, seeded and started; `/up`, `/login` and assets pass. Full TC19 remains pending. |
| ADR-183 | Keep the `cmms10c2retry` environment running | Accepted | Preserved for Phase 10C.3 regression, browser and evidence work. |
| ADR-184 | Retain the original failed `cmms10c2` environment stopped | Accepted | Not restarted, modified or reused; retained as evidence. |
| ADR-185 | Treat `pg_isready` peer-auth log lines as benign noise | Accepted | `pg_isready` probes the socket as root and logs a peer failure without authenticating; readiness uses `gosu postgres psql` and the health check reports `provisioning ready`. |
| ADR-186 | Leave the 306/1425 regression baseline for 10C.3 | Accepted | Not rerun; it does not by itself validate the new packaging. |

---

## 39. Phase 10C.3A regression decisions (10 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-187 | Record 10C.3A as FAIL despite focused tests passing | Accepted | Full suite: 1 failed, 291 warnings, 23 passed, 1447 assertions. Focused UserSeeder passed. |
| ADR-188 | Do not patch tests or source during 10C.3A | Accepted | The phase stopped at the failing full run; remediation is deferred to 10C.3B for review. |
| ADR-189 | Classify the missing-`.env` Dotenv output as test-service warning noise | Accepted | Every app-booting test warns via `tests/TestCase.php:38`; not a functional failure, but it prevents clean pass reporting. |
| ADR-190 | Treat the work-order constraint failure as an order-dependent fixture defect | Accepted | `MaintenancePlan::firstOrFail()` can choose a plan the seeder gave an active work order; the test and class pass in isolation. Not an application regression. |
| ADR-191 | Preserve the `cmms_test` database and retry environment | Accepted | Test one-off containers were removed; normal `cmms` fingerprints and all operational environments are unchanged. |

---

## 40. Phase 10C.3A-R1 remediation decisions (10 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-192 | Add a tracked test-only `.env.testing` containing only `APP_ENV=testing` | Accepted | Laravel looks for the `APP_ENV`-specific file; this removes the missing-`.env` warning without suppressing warnings or loading operational credentials. |
| ADR-193 | Keep `.env.testing` free of credentials and allow it through `.gitignore`/`.dockerignore` | Accepted | Runtime values remain supplied by PHPUnit and the test service; Dotenv is immutable. No operational `.env` is copied or baked. |
| ADR-194 | Use a factory-created maintenance plan in the spare-movement report test | Accepted | The test no longer depends on arbitrary seed row order and cannot collide with a seeded active work order; assertions and the unique index are unchanged. |
| ADR-195 | Verify in a disposable `cmms10c3r1` project rather than any operational or retry database | Accepted | Independent synthetic credentials, no host ports, no operational mounts; normal `cmms` was never migrated. |
| ADR-196 | Accept three random-order class runs as the order-dependence verification | Accepted | Twelve tests / 102 assertions passed under seeds 101, 202 and 303, in addition to the focused method and full-class runs. |
| ADR-197 | Do not rerun the full regression suite in 10C.3A-R1 | Accepted | Explicitly outside this corrective scope; the full suite is required after review before TC19. |
| ADR-198 | Use the 12-table accepted operational fingerprint set | Accepted | The deployment database has no `stock_movement_requests`; the expected development/deployment hashes match this common operational set. Retry fingerprints continue to include its stock table. |
| ADR-199 | Remove only the `cmms10c3r1` verification resources | Accepted | Containers, network, volumes and image removed after label verification; both installation environments and operational resources preserved. |

---

## 41. Phase 10C.3A corrected full-regression decisions (11 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-200 | Test the exact corrected revision `f2ea20bdd9937992bf94e495fb03bfcd485475e2` from a genuine GitHub clone | Accepted | Disposable `cmms10c3verify` clone; tracked tree clean; no operational configuration copied. |
| ADR-201 | Start only `db` and one-off `test` services; never start `app` | Accepted | No host port published by db or test; app port exists only in configuration. |
| ADR-202 | Accept 315 tests / 1454 assertions for the corrected complete suite | Accepted | Zero failures, errors, warnings, skips; exit 0 in 117.10 s. The count was not forced to match the failed run. |
| ADR-203 | Require a second complete run with fixed random order seed 424242 | Accepted | Also 315 / 1454, zero failures/errors/warnings, exit 0 in 108.57 s; strengthens the order-dependence verification. |
| ADR-204 | Preserve the disposable normal `cmms` database at zero application tables | Accepted | Initial and final fingerprint both `a2e4822a98337283e39f7b60acf85ec9`; only `cmms_test` was exercised. |
| ADR-205 | Remove only `cmms10c3verify` resources after evidence and secret scan | Accepted | Exact project labels verified; previous installations and operational resources preserved. |

---

## 42. Phase 10C.3B browser/workflow decisions (11 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-206 | Align the retry clone to `f2ea20b…` and rebuild only the app container | Accepted | Fast-forward from `ae9d996…`; database container, volume, credentials, `APP_KEY` and configuration preserved. Pre/post-realignment fingerprints matched. |
| ADR-207 | Use the protected demo-credentials file through an in-browser `file://` load | Accepted | Values stayed in memory and were never printed, logged, screenshotted or committed. |
| ADR-208 | Accept plan creation but classify activation/deactivation as a blocking defect | Accepted | Both routes return HTTP 500 from `PlanActivationController` closures capturing undefined `$request`; transactions roll back and no audit event is written. |
| ADR-209 | Do not patch application code during 10C.3B | Accepted | This phase records browser acceptance findings only; remediation requires a separate reviewed change and regression coverage. |
| ADR-210 | Reuse the accepted 315/1454 regression evidence without rerunning | Accepted | No source changed after `f2ea20b…`; the uncovered activation/deactivation route is documented rather than masked by a rerun. |
| ADR-211 | Treat the 28 intentional RBAC 403s as expected browser console entries | Accepted | Negative server-side role probes are part of acceptance; only the two plan-scheduling 500s are unexpected. |
| ADR-212 | Report Composer advisories without upgrading dependencies | Accepted | 19 advisories (16 medium, 3 low, none high/critical) affect four packages; `npm audit --omit=dev` reports zero. No dependency changed. |
| ADR-213 | Document retry database mutations instead of restoring them | Accepted | Browser workflows legitimately changed plans, work orders, readings, stock and audits; the retry environment is isolated and disposable. |
| ADR-214 | Do not recommend TC19 | Accepted | Build, migrate, seed, login, RBAC and most workflows pass, but plan activation/deactivation fails the core workflow and browser-error criteria. |
| ADR-215 | Preserve all environments and stop before cleanup or Phase 10D | Accepted | Operational fingerprints, deployment HEAD/status/entries, failed install and zero-residual checks were exact; no commit or push was performed. |

---

## 43. Phase 10C.3B-R1 credential containment decisions (11 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-216 | Classify the transcript line as an isolated demo password | Accepted | File-fed exact comparison matched one `cmms10c2retry` demo password; it matched no database secret, `APP_KEY`, user hash, remember token, session token or operational credential. |
| ADR-217 | Rotate all five isolated demo passwords | Accepted | Only one value was confirmed exposed, but the credential file had been navigated by Playwright; rotating the whole set removes ambiguity. Operational credentials were not involved and were not rotated. |
| ADR-218 | Use a reviewed file-fed rotation script | Accepted | `openssl rand -hex 32`, PHP bcrypt cost 12, stdin-fed SQL, atomic file replacement at mode `600`, no Tinker, no printed values. Temporary secret files removed. |
| ADR-219 | Invalidate all isolated sessions and remember tokens | Accepted | `DELETE FROM sessions` and `remember_token = NULL`; re-verification sessions were deleted afterwards. |
| ADR-220 | Rotate only demo account passwords | Accepted | No database-password or `APP_KEY` exposure was found; those values remain unchanged. |
| ADR-221 | Preserve all browser workflow data | Accepted | Auth-excluded fingerprint unchanged; plans, work orders, stock, readings, audits and events unchanged. Only `password`/`updated_at` and session rows changed. |
| ADR-222 | Do not claim forensic erasure | Accepted | The old invalid password remains in historical transcript and shell-capture storage. `.playwright-mcp` and `retry-login.html` were deleted earlier and cannot be inspected. |
| ADR-223 | Adopt credential-safe Playwright authentication | Accepted | Node `fs` read, in-memory values, localhost-only navigation, no secret-file URLs, no traces/video, sanitised output, contexts closed. |
| ADR-224 | Defer controller fix and dependency upgrade | Accepted | R1 only investigates finding 3; findings 1 and 2 are documented for separately approved stages. |
| ADR-225 | Correct the 10C.3B scan and coverage wording | Accepted | Added a clarification section to the original report without altering its findings. |
| ADR-226 | Preserve all environments and stop before R2 | Accepted | Operational fingerprints, IDs, deployment state, failed install and zero-residual checks were exact; no commit or push. |
| ADR-227 | Fix controller with minimal request injection | Accepted | Add `Illuminate\Http\Request` and inject it into `store()` and `destroy()` only; all authorization, validation, transaction, audit, redirect and message behaviour stays unchanged. |
| ADR-228 | Add deterministic activation regression coverage | Accepted | Factory-only tests cover successful transitions, audit contents, RBAC `403`, missing prerequisites, absence of work-order/baseline side effects and repeated requests. |
| ADR-229 | Verify in a disposable snapshot, not a committed clone | Accepted | Snapshot is `git archive` of `f2ea20b…` plus the uncommitted controller and test files; provenance is recorded and no genuine-clone claim is made. |
| ADR-230 | Run only targeted suites | Accepted | New activation tests plus `Phase3AccessTest`, `MaintenancePlanDueStatusTest` and `AuditLogTest` (36 tests / 177 assertions) and Pint on the changed files; full regression deferred. |
| ADR-231 | Preserve operational and retry environments exactly | Accepted | Exact pre/post fingerprints, IDs, stock levels, health, deployment state and stopped failed installation; no operational restart or mutation. |
| ADR-232 | Remove only disposable R2 resources, no commit | Accepted | File-fed 30-pattern scans passed; only `cmms10c3br2` containers, volumes, network, test image and directory were removed, and no commit, push or credential rotation was performed. |
| ADR-233 | Re-confirm advisories before remediation | Accepted | Fresh audit reproduced the accepted 19 runtime advisories (16 medium, 3 low) in Laravel, Guzzle, CommonMark and Carbon; no severity or scope change. |
| ADR-234 | Use minimal-change dependency resolution | Accepted | Explicit minimum patched versions with `--with-dependencies --minimal-changes` avoid the 29 unrelated Symfony/polyfill updates a plain update proposed. |
| ADR-235 | Update only six runtime lockfile packages | Accepted | Laravel `v13.46.0`, Guzzle `8.6.4`, promises `3.2.0`, PSR-7 `3.6.1`, CommonMark `2.10.9`, Carbon `3.15.2`; zero additions/removals and `composer.json` unchanged. |
| ADR-236 | Verify in disposable `cmms10c3br3` | Accepted | Snapshot built from `f2ea20b…` plus accepted R2 files and R3 lockfile; image build, PHP 8.4 platform checks and 52 focused tests / 258 assertions passed. |
| ADR-237 | Limit npm work to the production audit | Accepted | `npm audit --omit=dev` reported zero vulnerabilities; no npm dependency was upgraded and no production dependency changed. |
| ADR-238 | Preserve operations and defer release alignment | Accepted | Operational and retry fingerprints, IDs, counts, stock, health and deployment state were exact; operational vendor directories were not rebuilt or patched. |
| ADR-239 | Remove only R3 disposable resources, no commit | Accepted | 61-pattern pre-disposal and 46-pattern final file-fed scans passed; only `cmms10c3br3` containers, volumes, network, test image and directory were removed, and no commit, push or credential rotation was performed. |

---

## 44. Phase 10C.3C.1 final acceptance decisions (12 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-240 | Use a genuine GitHub clone at `6d05b74…` | Accepted | Clone URL `https://github.com/zenntechs/CMMS_S79244.git`; branch `main`; tracked worktree clean; no vendor, node_modules, compiled assets, environment file or volumes copied. |
| ADR-241 | Install as `cmms10c3accept` on loopback port 8083 | Accepted | Only `127.0.0.1:8083` is published; PostgreSQL remains internal; fresh project volumes and the unique session cookie isolate the installation. |
| ADR-242 | Follow the committed installer and verify least privilege | Accepted | Independent credentials/key, protected secrets, PostgreSQL 18.7, zero trust/HBA errors, SCRAM, peer administration, `cmms_app` runtime, cross-database denial, and denial of DDL, privilege escalation and append-only mutation. |
| ADR-243 | Accept the fresh seed and 17-migration schema | Accepted | One vessel, 10 assets across 8 subsystems, 8 plans (3/3/2), 6 work orders, 6 spare items, 5 users (4 active), 5 trigger names, zero invalid constraints, empty ledger and 5 legitimate audits; SP-001 `10.00`. |
| ADR-244 | Accept 321 tests / 1511 assertions in normal order | Accepted | Exit 0; zero failures, errors, warnings or skips; 96.16 s. The result matches the expected combined suite without forcing counts. |
| ADR-245 | Require a second complete randomized run with seed 424242 | Accepted | Also 321 / 1511, exit 0, zero failures/errors/warnings/skips; 01:44.484. The initial invalid harness invocation was discarded because it bypassed the entrypoint and test secret. |
| ADR-246 | Preserve the fresh normal `cmms` database after regression | Accepted | Complete and auth-excluded fingerprints matched the pre-test values; seed counts, 5 audits, empty ledger, SP-001 `10.00` and health remained unchanged. |
| ADR-247 | Rotate the synthetic `APP_KEY` after an internal evidence capture | Accepted | One diagnostic config dump included the disposable acceptance key; it was not operational. Evidence was redacted, the key rotated, the app recreated and both complete suites rerun. No operational credential was touched. |
| ADR-248 | Preserve all operational, retry and failed environments | Accepted | Exact fingerprints, IDs, `cmms_app`, SP-001, health, deployment HEAD/status hash/14 entries and the stopped failed installation; no operational mutation or rebuild. |
| ADR-249 | Keep `cmms10c3accept`; do not commit, push or begin browser acceptance | Accepted | Evaluation passed; the installation and credentials are retained for the separately approved browser acceptance stage and TC19 decision. |

---

## 45. Phase 10C.3C.2 browser/workflow acceptance decisions (14 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-250 | Safely clear the exposed acceptance `APP_KEY` from use | Accepted | Rotated synthetic key is the runtime key; runtime vs protected current configuration = `MATCH`; no `APP_PREVIOUS_KEYS` retained; exposed value absent from retained evidence. |
| ADR-251 | Use credential-safe local Playwright over `http://localhost:8083` only | Accepted | Protected file read via `fs`, in-memory values, origin-restricted routing, no traces/videos/HAR/body logging, per-role isolated contexts, all contexts closed. |
| ADR-252 | Treat the three scripted check failures as harness defects | Accepted | Absolute-URL prefix bug, active-plan-only maintenance report, and a Chief-only button asserted in the Technician context; each behaviour confirmed via persisted state (submit event `in_progress -> submitted`, saved completion data, close transition). |
| ADR-253 | Accept the corrected plan activation/deactivation path on the current revision | Accepted | P10C3C2A/B activated and deactivated as Chief with messages and persisted state, no 500; P10C3C2C missing-baseline activation rejected (302) with no audit. |
| ADR-254 | Account for and preserve all acceptance mutations | Accepted | 19 new audits reconcile exactly; rejected operations no side effect/audit; triggers enabled; zero invalid constraints; SP-001 `10.00`; seed and acceptance records intact; no reset/reseed/restore. |
| ADR-255 | Clear transient session rows as security hygiene, not workflow data | Accepted | Browser contexts already closed; authenticated sessions and remember tokens finalised to `0`; no workflow data touched. |
| ADR-256 | Preserve operational, deployment and retry environments exactly | Accepted | Dev/deploy/retry fingerprints, counts, IDs, stock, health, deployment HEAD/status hash all exact; failed `cmms10c2` remains stopped; no rebuild or operational browser test. |
| ADR-257 | Run file-fed secret scan and state its limits | Accepted | 8 available candidate values, 273 text files, 0 hits; binary screenshots and terminal transcripts outside coverage; containment not forensic erasure. |
| ADR-258 | Recommend TC19 for external approval without closing it | Accepted | Browser/workflow scope passed on the approved revision; no commit, push, reset, operational rebuild, TC19 closure, Phase 10D or Phase 11 without separate approval. |

---

## 46. Phase 10C final evidence reconciliation and closure readiness (14 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-259 | Reconcile C.2 evidence without repeating completed work | Accepted | Targeted read-only checks only; no installation, regression or completed workflow repeated; no application source/test/dependency/migration change. |
| ADR-260 | Treat asset/plan editing as covered by current-revision automated tests | Accepted | `Phase3AccessTest` asserts asset update and plan edit baseline preservation; not re-run in browser. |
| ADR-261 | Treat report filters and role/CSV scope as covered by automated + browser evidence | Accepted | `ReportTest`/`CsvExportTest` cover filters, boundaries, invalid input, role scope and read-only; C.2 browser confirms rendering. |
| ADR-262 | Confirm audit detail and redaction via automated tests plus a closure browser check | Accepted | `AuditLogTest` covers detail/redaction/escaping/append-only/403; current-revision audit detail returned 200. |
| ADR-263 | Perform only the smallest targeted mobile-dark verification | Accepted | Read-only current-revision mobile dashboard/assets/work-orders in dark with no overflow; no business mutation. |
| ADR-264 | Explain the 24-vs-14 image difference, do not renumber silently | Accepted | `binary_files_skipped=24` = 14 C.2 + 10 earlier 10C.3B screenshots across scan roots; closure added 4 current-revision images. |
| ADR-265 | Document the three browser harness defects with independent DB support | Accepted | Absolute-URL prefix, active-plan-only maintenance report, and Chief-only button asserted in Technician context; each confirmed via persisted state, not waived. |
| ADR-266 | Reconcile the 8-value and 51-value secret scans with a consolidated scan | Accepted | Different value/target sets; consolidated scan used 59 available values across 8 roots, 0 hits; earlier scans reused. |
| ADR-267 | Preserve environment-specific fingerprint definitions | Accepted | Operational dev/deploy frozen 12-table Phase 10B definition; acceptance/retry 13-table with `stock_movement_requests`; recorded verbatim; no silent change. |
| ADR-268 | Recommend TC19, keep cleanup deferred and TC19 unclosed | Accepted | All mandatory TC19 criteria PASS on `6d05b74…`; resource cleanup and final Git checkpoint remain open; no commit, push or deletion. |

---

## 47. Phase 10C final Git checkpoint and technical closure (14 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-269 | Formally accept TC19 within the verified scope | Accepted | Clean-installation, security and functional scope PASS on `6d05b74…`; 22/22 C.2 matrix; 17 PASS plus one deferred cleanup criterion in the original matrix. |
| ADR-270 | Declare Phase 10C technical scope complete | Accepted | Installation, regression, security, browser/workflow acceptance and evidence reconciliation complete; no application change in closure. |
| ADR-271 | Keep resource cleanup separately deferred | Accepted | No containers, volumes, installations or evidence deleted; `cmms10c3accept`, `cmms10c2retry` and failed `cmms10c2` preserved. |
| ADR-272 | Keep operational release alignment and HTTPS/TC20 pending | Accepted | Operational apps remain on older built dependencies at deployment HEAD `639af064…`; public HTTPS/TC20 not claimed. |
| ADR-273 | Do not start Phase 10D | Accepted | Phase 10D and Phase 11 remain unstarted pending separate approval. |
| ADR-274 | Commit exactly the five authorised documentation files | Accepted | No `git add .`; only the three completion reports plus progress and decision log; one commit, normal push, no force/reset/amend. |
| ADR-275 | Preserve all earlier failures and credential incidents | Accepted | Existing reports and remediation evidence are retained unchanged; closure only updates status. |

---

## 48. Phase 10D final acceptance and assignment compliance review (14 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-276 | Use the lecturer manual and rubric as the authoritative baseline | Accepted | Project requirements documents are approved derivations; no lecturer material or approved requirement was modified. |
| ADR-277 | Accept Phase 10D review scope with no application blocker | Accepted | Application, database, security, testing, usability and clean-installation evidence PASS at `6d05b74…`; no corrective implementation requested. |
| ADR-278 | Reconcile the original acceptance matrix without renumbering | Accepted | TC01–TC19 PASS on existing evidence; TC20 remains PENDING PHASE 11; no criterion removed or replaced. |
| ADR-279 | Classify AI-process artefacts honestly | Accepted | Instructions PASS; one CMMS skill PARTIAL; two bounded roles, read-only MCP and six AI records PENDING PHASE 12; Boost/Playwright not claimed as the read-only MCP. |
| ADR-280 | Keep public deployment items PENDING PHASE 11 | Accepted | No domain, DNS, tunnel, port exposure or production configuration change; operational apps remain older builds. |
| ADR-281 | Reuse accepted evidence and preserve environments | Accepted | No install, regression, browser workflow, reseed, restore or credential rotation; all fingerprints and container identities unchanged. |
| ADR-282 | Produce documentation only and stop before commit | Accepted | New completion report and traceability matrix; updated Phase 10 progress and decision log; no commit or push in the review phase. |
| ADR-283 | Accept Phase 10D and close Phase 10 technical verification | Accepted | Review accepted with no application blocker; TC01–TC19 accepted within demonstrated scope; TC20, AI artefacts and release alignment remain with Phase 11/12. |
| ADR-284 | Commit exactly four Phase 10D documentation files | Accepted | One checkpoint commit `docs: complete Phase 10 final system acceptance`; no application, test, dependency, migration, Compose or deployment change; normal push only. |

---

## 49. Phase 11A deployment readiness and release planning (14 December 2026)

| # | Decision | Status | Note |
|---|---|---|---|
| ADR-285 | Use an immutable release image plus a staged release directory for alignment | Accepted | Build from clean `33952fa…`; never merge, reset, clean or force-checkout the dirty deployment worktree. |
| ADR-286 | Preserve the deployment project, `pgdata` volume, database service and existing secrets | Accepted | Release alignment replaces only the app runtime; no reset, reseed, restore or credential rotation. |
| ADR-287 | Treat the single pending migration as additive and rehearse it first | Accepted | `stock_movement_requests` only; migrate → normalise ownership to `cmms_owner` → re-run runtime grants → verify counts/SP-001. |
| ADR-288 | Add restricted trusted-proxy configuration, not blanket trust | Accepted | Requested for Phase 11D; never trust all proxies or disable CSRF for the tunnel. |
| ADR-289 | Keep public deployment, TC20 and Cloudflare actions pending | Accepted | No domain, DNS, tunnel, port exposure or public URL exists; `trycloudflare.com` is not acceptable. |
| ADR-290 | Prefer a lecturer-managed subdomain within the RM20/year budget | Accepted | Zero-cost and permitted by the brief; any domain purchase requires separate approval. |
| ADR-291 | Preserve the older deployment app and repository as rollback artefacts | Accepted | 14 working-tree entries remain untouched; backups include source, image, DB and runtime config. |
| ADR-292 | Do not start Phase 11B or Phase 12 in this phase | Accepted | Phase 11A is read-only documentation and planning; no commit or push. |
| ADR-293 | Accept the Phase 11A readiness assessment | Accepted | PASS for readiness, PARTIAL for public deployment; no application blocker; checkpoint committed. |
| ADR-294 | Preserve the deployment repository, 14 entries, database and volume | Accepted | Rollback evidence; no merge of the obsolete partial Phase 6 changes; no reset/reseed/restore. |
| ADR-295 | Split Phase 11B into 11B.1–11B.4 | Accepted | Release preparation/backup, isolated migration rehearsal, deployment alignment, development alignment; each requires separate approval. |
| ADR-296 | Gate public exposure on snapshot protection and trusted-proxy verification | Accepted | Historical snapshots protected before exposure; restricted trusted proxy implemented and verified before tunnel routing; domain/Cloudflare and TC20 remain pending. |
