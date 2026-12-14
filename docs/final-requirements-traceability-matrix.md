# Final Requirements Traceability Matrix — MNA4003 S79244

**Purpose:** requirement-to-evidence traceability for the final technical report
and assignment compliance review.
**Student ID:** S79244
**Verified application revision:** `6d05b7485ed81e80ae18f1059f437295e223fcdd`
**Documentation revision:** `90dcb72f3bb166f7b0c02914468c6bc6493d484d`
**Review:** Phase 10D, 14 December 2026.

**Authoritative sources:** `FE-MNA4003-S12026-2027_Student_Manual.pdf` (manual),
`FE-MNA4003-S12026-2027_Rubric.xlsx` (rubric),
`FE-MNA4003-S12026-2027_Student_Templates.docx` (templates). Project documents
are approved derivations and never override the manual.

**Status key:** PASS · PARTIAL · FAIL · PENDING PHASE 11 · PENDING PHASE 12 ·
DEFERRED HOUSEKEEPING · NOT APPLICABLE.

**Environment key:** `ACC` = isolated acceptance installation `cmms10c3accept`
(port 8083); `DEV` = operational development app (8080); `OPS` = operational
deployment app (8081, HEAD `639af064…`, older built dependencies); `TEST` =
isolated `cmms_test` database used by PHPUnit.

---

## 1. Lecturer-mandated starting scope

| ID | Requirement (manual) | Class | Implementation / artefact | Evidence | Revision / env | Status | Remaining action |
|---|---|---|---|---|---|---|---|
| SCOPE-01 | One fictional vessel | Mandatory | `Vessel` model, vessel seeder, vessel controller | `SeedDataTest::test_seed_counts_match_specification`; ACC seed check | `6d05b74…` / TEST, ACC | PASS | None |
| SCOPE-02 | 10 assets with unique ID, name, subsystem, location, criticality, service status; hour meter only where applicable | Mandatory | `Asset` model/migration, `AssetSeeder`, registry | `SeedDataTest`, `Asset` tests, browser registry | `6d05b74…` / TEST, ACC | PASS | None |
| SCOPE-03 | At least 3 distinct ship systems | Mandatory | Eight seeded subsystems | `test_assets_cover_at_least_three_subsystems` | `6d05b74…` / TEST | PASS | None |
| SCOPE-04 | 8 plans: 3 calendar + 3 hours + 2 dual, each linked to an asset | Mandatory | `MaintenancePlan`, `MaintenancePlanSeeder` | `test_plan_trigger_distribution` | `6d05b74…` / TEST | PASS | None |
| SCOPE-05 | 6 seed work orders across useful lifecycle states; no two active per plan | Mandatory | `WorkOrderSeeder`, partial unique index | `test_work_order_state_distribution`, `test_partial_unique_index_exists` | `6d05b74…` / TEST | PASS | None |
| SCOPE-06 | 6 spare items with code, description, unit, quantity, reorder level; demo issue and shortage | Mandatory | `SpareItem`, `SpareItemSeeder` | `SeedDataTest`, `SpareItemRegistryTest`, `SpareMovementTest` | `6d05b74…` / TEST | PASS | None |
| SCOPE-07 | Chief Engineer, Technician and Viewer synthetic accounts | Mandatory | `UserSeeder`, `UserRole` enum | `UserSeederTest`, browser logins | `6d05b74…` / TEST, ACC | PASS | None |
| SCOPE-08 | Asia/Kuala_Lumpur display timezone; local-date calendar boundaries | Mandatory | `config/app.php`, date handling, formatters | Timezone/boundary tests, `DueStatusCalculatorTest` | `6d05b74…` / TEST | PASS | None |
| SCOPE-09 | Synthetic data only; no real vessel/crew data | Mandatory | Seeded fictional vessel, fictional accounts, privacy scans | Seed review, credential/secret scans | `6d05b74…` / repo | PASS | None |

---

## 2. Functional requirements

Descriptions are abbreviated; the authoritative text is
`docs/requirements-analysis.md` §4, which cites the manual.

| ID | Requirement (abridged) | Class | Implementation | Evidence | Revision / env | Status | Remaining action |
|---|---|---|---|---|---|---|---|
| FR-01 | Store vessel record, one-to-many assets | Mandatory | `Vessel`, relationship | `ModelRelationshipTest`, `SeedDataTest` | `6d05b74…` / TEST | PASS | None |
| FR-02 | Store asset attributes, unique code | Mandatory | `Asset` migration/model | `DatabaseIntegrityTest`, registry tests | `6d05b74…` / TEST | PASS | None |
| FR-03 | Hour meter only where applicable | Mandatory | `has_hour_meter`, conditional validation | `MeterReadingTest`, plan validation tests | `6d05b74…` / TEST | PASS | None |
| FR-04 | Seed exactly 10 assets, ≥3 systems | Mandatory | `AssetSeeder` | `SeedDataTest` | `6d05b74…` / TEST | PASS | None |
| FR-05 | Withdraw asset without deletion | Mandatory | Service status field/flows | Registry tests, model constraints | `6d05b74…` / TEST | PASS | None |
| FR-06 | Reject duplicate asset codes | Mandatory | Unique constraint | `test_duplicate_asset_code_is_rejected` | `6d05b74…` / TEST | PASS | None |
| FR-07 | 8 plans, 3/3/2 split | Mandatory | Plan migration, seeder | `test_plan_trigger_distribution` | `6d05b74…` / TEST | PASS | None |
| FR-08 | Plan stores task, trigger, interval, baseline, source | Mandatory | `MaintenancePlan` fields | `MaintenancePlanDueStatusTest`, `DatabaseSchemaTest` | `6d05b74…` / TEST | PASS | None |
| FR-09 | Reject non-positive intervals | Mandatory | Form request validation | Plan validation tests | `6d05b74…` / TEST | PASS | None |
| FR-10 | Activation requires every applicable baseline; never zero-substitute | Mandatory | Plan activation service/controller | `MaintenancePlanActivationTest`, `test_dual...missing_baseline` | `6d05b74…` / TEST | PASS | None |
| FR-11 | Calendar due/overdue rules | Mandatory | `DueStatusCalculator` | `DueStatusCalculatorTest` | `6d05b74…` / TEST | PASS | None |
| FR-12 | Hours due/overdue rules | Mandatory | `DueStatusCalculator` | `DueStatusCalculatorTest` | `6d05b74…` / TEST | PASS | None |
| FR-13 | Dual is calendar OR hours | Mandatory | `DueStatusCalculator` | Dual boundary tests | `6d05b74…` / TEST | PASS | None |
| FR-14 | Equality is Due | Mandatory | `DueStatusCalculator` | Equality cases | `6d05b74…` / TEST | PASS | None |
| FR-15 | State causing trigger and status | Mandatory | `DueStatus` value object, views | Due-status presentation tests | `6d05b74…` / TEST | PASS | None |
| FR-16 | Missing meter → incomplete hours check; preserve calendar status | Mandatory | Calculator, plan views | `test_dual_one_missing_calendar_incomplete_preserves_hours_due` | `6d05b74…` / TEST | PASS | None |
| FR-17 | Opening/submitting does not move baseline | Mandatory | Lifecycle service | `WorkOrderLifecycleTest`, `WorkOrderClosureTest` | `6d05b74…` / TEST | PASS | None |
| FR-18 | Closure baseline uses actual completion date/hours | Mandatory | Closure transaction | `WorkOrderClosureTest` | `6d05b74…` / TEST | PASS | None |
| FR-19 | Cumulative readings with asset, hours, timestamp, user | Mandatory | `MeterReading` | `MeterReadingTest`, schema tests | `6d05b74…` / TEST | PASS | None |
| FR-20 | Reject lower reading | Mandatory | Reading service/validation | Cumulative regression tests | `6d05b74…` / TEST | PASS | None |
| FR-21 | Numeric hours; missing distinct from zero | Mandatory | `numeric`/nullable columns | Schema/integrity tests | `6d05b74…` / TEST | PASS | None |
| FR-22 | Lifecycle Open → In progress → Submitted → Closed | Mandatory | `WorkOrder` state machine | `WorkOrderLifecycleTest` (26) | `6d05b74…` / TEST | PASS | None |
| FR-23 | Active = Open/In progress/Submitted; closed retained | Mandatory | State helpers, indexes | Lifecycle tests, `test_partial_unique_index_blocks_second_active_work_order` | `6d05b74…` / TEST | PASS | None |
| FR-24 | Start restricted to assigned Technician/Chief; record who/when | Mandatory | Policy/controller + events | Lifecycle/authorization tests | `6d05b74…` / TEST | PASS | None |
| FR-25 | Submit validates completion details | Mandatory | Form request/service | Lifecycle tests | `6d05b74…` / TEST | PASS | None |
| FR-26 | Return by Chief only, reason required, history preserved | Mandatory | `ReturnWorkOrderRequest`, events | Lifecycle tests, `test_return_reason_is_mandatory` | `6d05b74…` / TEST | PASS | None |
| FR-27 | Close by Chief only; atomic baseline advance | Mandatory | Closure transaction/service | `WorkOrderClosureTest` | `6d05b74…` / TEST | PASS | None |
| FR-28 | Reject invalid transitions (Open → Closed) | Mandatory | State machine guards | Closure tests | `6d05b74…` / TEST | PASS | None |
| FR-29 | Reject submission with missing details | Mandatory | Validation | `test_missing_completion_information_prevents_closure` | `6d05b74…` / TEST | PASS | None |
| FR-30 | Max one active WO per plan under concurrency | Mandatory | Partial unique index | `test_no_duplicate_active_work_orders_per_plan`, concurrency script | `6d05b74…` / TEST | PASS | None |
| FR-31 | Repeated closure idempotent | Mandatory | Transaction/idempotency guards | Closure/idempotency tests | `6d05b74…` / TEST | PASS | None |
| FR-32 | Chief manages plans/assignments/history | Mandatory | Policies/controllers | `AuthorizationTest`, `Phase3AccessTest`, browser | `6d05b74…` / TEST, ACC | PASS | None |
| FR-33 | Technician reads assigned work, records progress/completion/spares | Mandatory | Policies/controllers | Authorization + lifecycle tests, browser | `6d05b74…` / TEST, ACC | PASS | None |
| FR-34 | Viewer read-only | Mandatory | Policies/controllers | `test_viewer_*`, browser 403 | `6d05b74…` / TEST, ACC | PASS | None |
| FR-35 | Server-side permissions on every request | Mandatory | Middleware/policies/form requests | `AuthorizationTest`, `Phase3AccessTest`, `SecurityHardeningTest` | `6d05b74…` / TEST | PASS | None |
| FR-36 | Denied action leaves DB unchanged | Mandatory | Authorization before mutation | Authorization tests, browser + DB checks | `6d05b74…` / TEST, ACC | PASS | None |
| FR-37 | 6 spares with required fields | Mandatory | `SpareItem` migration/seeder | `SeedDataTest`, registry tests | `6d05b74…` / TEST | PASS | None |
| FR-38 | Traceable movement linked to work order | Mandatory | `SpareMovement`, `WorkOrderSpare` | `SpareMovementTest` | `6d05b74…` / TEST | PASS | None |
| FR-39 | Deduct once at defined point | Mandatory | Issue service | `SpareMovementIntegrityTest`, idempotency tests | `6d05b74…` / TEST | PASS | None |
| FR-40 | Reject insufficient/negative stock | Mandatory | Validation + check constraint | `test_issue_rejects_insufficient_stock`, `test_quantity_on_hand_cannot_be_negative` | `6d05b74…` / TEST | PASS | None |
| FR-41 | Corrections as separate traceable actions | Mandatory | Adjustment movements + audits | `SpareMovementTest`, `AuditLogTest` | `6d05b74…` / TEST | PASS | None |
| FR-42 | Seed demonstrates issue and shortage | Mandatory | Seeded stock levels | Spare tests | `6d05b74…` / TEST | PASS | None |
| FR-43 | Show stock/reorder status and movement history | Mandatory | Inventory views/controllers | Registry/movement tests, browser | `6d05b74…` / TEST, ACC | PASS | None |
| FR-44 | Audit stores actor, action, record, timestamp, change/reason | Mandatory | `AuditEvent`, observers/services | `AuditLogTest` | `6d05b74…` / TEST | PASS | None |
| FR-45 | No passwords/tokens in audit | Mandatory | Redaction | `AuditLogTest` redaction cases | `6d05b74…` / TEST | PASS | None |
| FR-46 | Retain closed work orders and evidence | Mandatory | Closed states retained | Lifecycle/closure tests | `6d05b74…` / TEST | PASS | None |
| FR-47 | Only approved workflow changes closed records | Mandatory | Append-only events, guarded services | Closure/audit tests | `6d05b74…` / TEST | PASS | None |
| FR-48 | Actual completion separate from submission/approval | Mandatory | Distinct fields | Closure tests, schema tests | `6d05b74…` / TEST | PASS | None |
| FR-49 | Dashboard counts reconcile | Mandatory | `DashboardController` | `DashboardTest` (8), browser | `6d05b74…` / TEST, ACC | PASS | None |
| FR-50 | Due definition explicit; dual counted once | Mandatory | Dashboard queries, due statuses | `DashboardTest`, `test_dual...counted_once`-class cases | `6d05b74…` / TEST | PASS | None |
| FR-51 | CSV exports match filtered data | Mandatory | `ReportController`, CSV responses | `CsvExportTest` (13) | `6d05b74…` / TEST | PASS | None |
| FR-52 | Due/overdue report filters (subsystem, criticality, assignee, status) | Should | Report filters | `ReportTest` (16) | `6d05b74…` / TEST | PASS | None |
| FR-53 | WO history, stock/movement and audit views | Mandatory | Views/controllers | Report/audit/movement tests, browser | `6d05b74…` / TEST, ACC | PASS | None |
| FR-54 | Persist records in PostgreSQL | Mandatory | PostgreSQL 18 via Compose | Clean install, fingerprints | `6d05b74…` / ACC | PASS | None |
| FR-55 | Migrations + repeatable seed scripts committed | Mandatory | 17 migrations, seeders | C.1 clean install; `SeedDataTest` | `6d05b74…` / TEST, ACC | PASS | None |
| FR-56 | Dockerfile + Compose (web + PostgreSQL + volume) | Mandatory | `Dockerfile`, `compose.yaml`, `docker/` | C.1 install, README | `6d05b74…` / ACC | PASS | None |
| FR-57 | Public HTTPS on authorised hostname containing S79244 via Cloudflare Tunnel | Mandatory | Not implemented | None | — | PENDING PHASE 11 | Tunnel, DNS/hostname, HTTPS, TC20 |
| FR-58 | PostgreSQL private; expose only web | Mandatory | Compose publishes only app on `127.0.0.1`; DB not published | `compose.yaml`, live check | `6d05b74…` / ALL | PASS | None |
| FR-59 | Secrets separated; `.env.example` placeholders only | Mandatory | `.env.example`, generator, ignored secrets | C.1 security checks, secret scans | `6d05b74…` / repo | PASS | None |
| FR-60 | Tested backup and restore | Mandatory | `pg_dump`/`pg_restore` procedure | Phase 10B report, restored fingerprints | `6d05b74…` / restore env | PASS | None |
| FR-61 | Data survives restart | Mandatory | Named volumes | Phase 10B restart/restore evidence; 10C volume checks | `6d05b74…` / ACC | PASS | Not re-executed in 10D |
| FR-62 | Clean checkout reproduces build → migrate → seed → login → workflow | Mandatory | README + install scripts | Phase 10C.1/C.2, TC19 accepted | `6d05b74…` / ACC | PASS | None |
| FR-63 | One project instruction file | Mandatory (AI) | `AGENTS.md`, `CLAUDE.md` | Tracked and used across phases | `6d05b74…` / repo | PASS | None |
| FR-64 | One reusable skill with evidenced invocation | Mandatory (AI) | Five generic Boost skills installed | Skill tooling used in sessions; no committed invocation record for a CMMS-specific skill | `6d05b74…` / repo | PARTIAL | Phase 12: adopt/author one skill and record real invocation |
| FR-65 | Two bounded agent roles with inputs/tools/outputs/review points | Mandatory (AI) | Harness subagents exist; no documented role cards | None | — | PENDING PHASE 12 | Define Builder/Reviewer roles + evidence |
| FR-66 | One read-only MCP integration or approved fallback | Mandatory (AI) | Laravel Boost MCP and Playwright MCP registered | Boost tools include DB query/schema/tinker, so not a read-only CMMS MCP; decision-log §6/ADR-014 | `6d05b74…` / repo | PENDING PHASE 12 | Implement/register read-only MCP with permission boundary and redacted evidence |
| FR-67 | Six substantive AI decision records (prompt → output → judgement → code → test) | Mandatory (AI) | Project ADR log only; no lecturer AI-record forms | `docs/decision-log.md` (not the required artefact) | — | PENDING PHASE 12 | Produce six completed records |
| FR-68 | Optional in-app AI that never mutates records | Optional | Not implemented | — | — | NOT APPLICABLE | None (optional) |

---

## 3. Non-functional requirements

| ID | Requirement (abridged) | Implementation | Evidence | Revision / env | Status | Remaining action |
|---|---|---|---|---|---|---|
| NFR-01 | Transactional related changes | Service transactions | Closure/spare integrity tests | `6d05b74…` / TEST | PASS | None |
| NFR-02 | Concurrency-safe single active WO | Partial unique index | `test_partial_unique_index_blocks_second_active_work_order`, concurrency script | `6d05b74…` / TEST | PASS | None |
| NFR-03 | Idempotent submit/close | Guarded services | Closure/idempotency tests | `6d05b74…` / TEST | PASS | None |
| NFR-04 | Hashed passwords, sessions, server-side authz, validation, parameterised queries, generic errors, least-privilege DB | Framework auth, policies, form requests, Eloquent, `cmms_app` | `AuthenticationTest`, `SecurityHardeningTest`, Phase 10A, C.1 role checks | `6d05b74…` / TEST, ACC | PASS | None |
| NFR-05 | Every privileged action attributable | Append-only audit events | `AuditLogTest`, DB audit counts | `6d05b74…` / TEST, ACC | PASS | None |
| NFR-06 | Reproducibility: pinned versions, lock files, tested Docker | Composer/npm locks, Dockerfiles | C.1 clean install; dependency audits | `6d05b74…` / ACC | PASS | Re-audit at release (Phase 11) |
| NFR-07 | Persistence and verified restore | Named volumes; Phase 10B restore | Phase 10B report, fingerprints | `6d05b74…` / ACC, restore env | PASS | None |
| NFR-08 | Timezone correctness | Asia/Kuala_Lumpur config/formatting | Due-status/timezone tests | `6d05b74…` / TEST | PASS | None |
| NFR-09 | Usability, validation feedback, keyboard, responsive | Blade/Tailwind UI | Phase 9A reports, browser acceptance | `6d05b74…` / ACC | PASS | No formal accessibility certification claimed |
| NFR-10 | Student can explain important functions | Documentation and code structure | Reports, README, code | `6d05b74…` / repo | PASS | Demonstrated at C9 event |
| NFR-11 | Synthetic data and privacy | Fiction seed, redaction | Seed review, scans | `6d05b74…` / repo | PASS | None |
| NFR-12 | Maintainable conventional architecture | Single Laravel app, services | Code structure, reports | `6d05b74…` / repo | PASS | None |
| NFR-13 | Scope control | Feature freeze since testing | Decision log, phase reports | `6d05b74…` / repo | PASS | None |
| NFR-14 | Cost control | Local Docker, free tooling | Decision log | `6d05b74…` / repo | PASS | Record Phase 11 domain/tunnel costs |

---

## 4. Original lecturer acceptance tests

| ID | Expected behaviour | Evidence | Revision / env | Status | Limitation |
|---|---|---|---|---|---|
| TC01 | Calendar 1 Nov + 30 d: not due on 30 Nov | `DueStatusCalculatorTest` | `6d05b74…` / TEST | PASS | None |
| TC02 | Due at equality | `DueStatusCalculatorTest` | `6d05b74…` / TEST | PASS | None |
| TC03 | Overdue by one day | `DueStatusCalculatorTest` | `6d05b74…` / TEST | PASS | None |
| TC04 | Hours 1200 + 250 at 1449/1450/1451 | `DueStatusCalculatorTest` | `6d05b74…` / TEST | PASS | None |
| TC05 | Dual due by date | Dual boundary tests | `6d05b74…` / TEST | PASS | None |
| TC06 | Dual due by hours | Dual boundary tests | `6d05b74…` / TEST | PASS | None |
| TC07 | Reject lower reading | `MeterReadingTest` | `6d05b74…` / TEST | PASS | None |
| TC08 | Reject missing dual baseline | Activation tests | `6d05b74…` / TEST | PASS | None |
| TC09 | One active WO under concurrency | Partial unique index + test + concurrency script | `6d05b74…` / TEST | PASS | Verified at DB-constraint and scripted level, not a live load test |
| TC10 | Baseline from completion; repeat close no-op | `WorkOrderClosureTest` | `6d05b74…` / TEST | PASS | None |
| TC11 | Viewer direct update denied | Authorization tests + browser | `6d05b74…` / TEST, ACC | PASS | None |
| TC12 | Technician close denied | Authorization tests + browser | `6d05b74…` / TEST, ACC | PASS | None |
| TC13 | Return reason required/preserved | Lifecycle tests | `6d05b74…` / TEST | PASS | None |
| TC14 | Open → Closed rejected | Closure tests | `6d05b74…` / TEST | PASS | None |
| TC15 | Incomplete submission rejected | Closure/lifecycle tests | `6d05b74…` / TEST | PASS | None |
| TC16 | Over-issue rejected | Spare tests + constraint | `6d05b74…` / TEST | PASS | None |
| TC17 | Persistence across restart | Phase 10B/10C volume evidence | `6d05b74…` / ACC | PASS | Not re-executed in 10D |
| TC18 | Backup restore to separate DB | Phase 10B report/fingerprints | `6d05b74…` / restore env | PASS | Not re-executed in 10D |
| TC19 | Clean checkout build/migrate/seed/login/workflow | Phase 10C reports | `6d05b74…` / ACC | PASS | Accepted; not repeated |
| TC20 | Public student hostname over HTTPS from second device | None | — | PENDING PHASE 11 | Depends on tunnel/DNS |

---

## 5. AI-process deliverables

| ID | Artefact | Current evidence | Status | Phase 12 action |
|---|---|---|---|---|
| AI-01 | Project instruction file | `AGENTS.md`, `CLAUDE.md` | PASS | Cite usage evidence |
| AI-02 | One reusable skill + invocation | Generic Boost skills only | PARTIAL | Author/select one skill, record invocation, change and verification |
| AI-03 | Two bounded agent roles | Harness subagents available, undocumented | PENDING PHASE 12 | Role cards: purpose, tools, inputs, outputs, review gate, evidence |
| AI-04 | Read-only MCP integration | Boost (DB query/schema/tinker) + Playwright; not read-only CMMS | PENDING PHASE 12 | Purpose-built read-only MCP (or approved fallback) + permission boundary evidence |
| AI-05 | Six AI decision records | ADR log only | PENDING PHASE 12 | Six template records including one rejected/incorrect suggestion |
| AI-06 | Redaction and provenance | Secret scans, citation practice | PASS (ongoing) | Keep redaction in new evidence |
| AI-07 | In-app AI (optional) | None | NOT APPLICABLE | None |

---

## 6. Deployment and submission deliverables

| ID | Deliverable (templates) | Current evidence | Status | Remaining action |
|---|---|---|---|---|
| D1 | Hosted system | Local Docker only | PENDING PHASE 11 | Cloudflare Tunnel + HTTPS hostname containing `s79244` |
| D2 | Source and release | Git repo, accepted checkpoint | PASS | Tag/release at Phase 11 |
| D3 | Technical report | Phase reports + this matrix | PARTIAL | Assemble final report (Phase 12) |
| D4 | User and deployment guides | README, install README | PARTIAL | Add public deployment/HTTPS guide (Phase 11) |
| D5 | Test and recovery evidence | Test suites, Phase 10B/C reports | PASS | Preserve evidence |
| D6 | AI and provenance records | See AI-01…AI-05 | PARTIAL | Complete Phase 12 artefacts |
| D7 | Recording and demonstration | None | PENDING | C9 demonstration/recording |

---

## 7. Acceptance-test coverage summary

- Lecturer minimum: 15 of 20 cases. Implemented: 19 of 20 (TC01–TC19), with
  TC20 pending Phase 11.
- Coverage includes scheduling boundaries, both dual paths, server permissions,
  invalid data, stock integrity, persistence, actual backup restoration, clean
  installation and (pending) deployment.
- Automated suite: 321 tests / 1511 assertions, normal and randomized order,
  zero failures/errors/warnings/skips on `6d05b74…` (`TEST`).
- Browser acceptance: 22/22 updated matrix PASS on `6d05b74…` (`ACC`).

---

## 8. Limitations and non-claims

- No current vulnerability-free claim beyond the December 2026 audits at
  `6d05b74…`.
- No comprehensive accessibility certification.
- Operational apps are older builds; only the acceptance installation was
  verified end-to-end.
- TC09 concurrency was verified by database constraints and scripted checks,
  not sustained load testing.
- Rotated/historical credentials are unavailable to scans; containment is not
  forensic erasure.
- C9 is an individual assessment event, not a repository artefact.
