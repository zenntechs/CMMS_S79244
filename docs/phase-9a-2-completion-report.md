# Phase 9A.2 — Completion Report

**Project:** Shipyard CMMS — MNA4003 (S79244)
**Phase:** 9A.2 — Operational module redesign
**Date:** 3 December 2026
**Parent checkpoint:** `93af483dd40c2ada6e843e8e86550f3a6e65d2ea`
**Verdict:** **PASS** — dashboard, vessel profile, asset registry and forms,
maintenance plans and meter readings are rebuilt on the approved 9A.1 design
system. All existing routes, permissions, forms, validation, due-status semantics
and idempotency fields are preserved. No operational data changed. No commit or
push was made.

## 1. Scope completed

- Operational dashboard.
- Vessel profile.
- Asset registry, asset detail, create and edit forms.
- Maintenance-plan register, detail, create and edit forms.
- Meter readings through the existing per-asset route and shared form.

Work orders, spare parts, reports and audit logs remain for 9A.3–9A.4. No Phase
9A.3–9A.5 or Phase 10–12 work was started.

## 2. Dashboard

- Vessel banner with the real active vessel and registered asset count.
- Four KPI cards: assets, active plans, active work orders and spare items.
- Maintenance due-status distribution across active plans, using the existing
  `DueStatus` values.
- Work-order lifecycle distribution scoped by the existing role visibility.
- Maintenance-attention table and low-stock table with real records only.
- Role-appropriate shortcuts: Chief Engineer sees create actions; Technician sees
  “My work orders”; Viewer sees read-only destinations.
- Empty-state wording retained where existing tests depend on it.
- No fabricated trends, targets, sparklines or cross-unit stock totals were added.

## 3. Vessel profile

- Identity hero with vessel code, name, description and registered asset count.
- Summary statistics derived from the real asset collection.
- Technical particulars limited to persisted fields: vessel code, vessel name,
  description, asset count and service status.
- Engineering systems grouped by recorded subsystem, with counts and criticality
  indicators.
- Associated asset table with criticality, service status and hour-meter state.
- No technical specifications, photographs, certificates or other invented data.

## 4. Assets

- Registry with search, subsystem, criticality and service-status filters, result
  count, badges, no-results state, empty state and pagination.
- Detail page with status summary, particulars, meter snapshot, recent readings,
  existing reading form, linked maintenance plans and work-order link.
- Create and edit forms rebuilt with `x-ui.*` inputs and shared `_form` partial.
- Every existing field name, HTTP method, CSRF token, route parameter and
  validation contract is unchanged.

## 5. Maintenance plans

- Register with trigger, interval, next threshold, authoritative due-status and
  activation columns, plus trigger/activation filters.
- Detail page explains the dual-trigger OR rule and shows the authoritative
  `DueStatus` state and trigger.
- Calendar and running-hour panels show baseline, interval, next threshold,
  remaining/overdue amount and presentation-only progress.
- Incomplete-check warnings and the inactive-plan notice are preserved.
- Baseline history and related work orders remain visible when present.
- Progress is derived only from `DueStatus` remaining days/hours and plan
  intervals, with guards for missing or zero values. No second calculation system
  or invented due-soon threshold was introduced.
- Create/edit forms preserve all existing field names and validation behaviour.

## 6. Meter readings

- Summary cards for current hours, last accepted reading, recorded count and meter
  unit.
- Cumulative monotonic guidance: readings cannot decrease and future timestamps
  are rejected.
- Existing `Record a reading` form and permission gate preserved.
- Newest-first history with local Asia/Kuala_Lumpur timestamps, running hours,
  recorded-by and note.
- Optional chart built only from the real accepted readings on the current page;
  labelled as the current page rather than full history.
- No standalone readings route or navigation item was created.

## 7. Design system additions

New reusable components under `resources/views/components/ui/`:

- `stat-card.blade.php`
- `progress-bar.blade.php`
- `criticality-badge.blade.php`
- `service-status-badge.blade.php`
- `due-state-badge.blade.php`

`resources/css/app.css` gained progress track/fill and tone modifier classes.
Existing tokens, the application shell, theme system and all earlier `x-ui.*`
components were reused without changing their contracts.

## 8. Responsive and browser verification

Tested at:

- 1440×900
- 1280×720
- 768×1024
- 390×844

Checked in light and dark themes as Chief Engineer, Technician and Viewer.

| Check | Result |
|---|---|
| Page-level horizontal overflow | None detected |
| Table-container overflow | None after mobile column adjustments |
| Console errors | None |
| Failed requests | None |
| CSP violations | None introduced |
| Theme toggle and persistence | Working |
| Mobile drawer | Opens and closes correctly |
| Role navigation | Consistent with existing permissions |
| Viewer reading form | Not shown |
| Technician shortcuts | Read-only destinations plus “My work orders” |
| Chief Engineer create actions | Shown only where already authorized |

Two visual defects found during review were corrected: timestamp cells forcing
horizontal table overflow on phones, and dense asset/plan tables hiding important
values on small screens.

## 9. Temporary visual evidence

All screenshots are outside the repository under `/tmp/opencode` and are not
committed.

| Area | Examples |
|---|---|
| Dashboard | light/dark 1440, 1280, 768, 390; Chief Engineer, Technician, Viewer |
| Vessel | light/dark 1440; mobile 390 |
| Assets | index light/dark 1440, 1280, 768, 390 |
| Asset detail | light/dark 1440; mobile 390 |
| Plans | index light/dark 1440, 1280, 768, 390; dual-trigger detail light/dark 1440, 1280, 768, 390 |
| Readings | light/dark 1440, 1280; mobile 390 |
| Shell | mobile navigation drawer |

## 10. Regression and quality

| Check | Result |
|---|---|
| New focused UI tests | **8 passed / 68 assertions** |
| Full regression | **285 passed / 1218 assertions** |
| Previous baseline | **277 / 1150 preserved**, plus 8 tests / 68 assertions |
| Laravel Pint | **passed** |
| Vite production build | **succeeded** |
| Composer/npm dependencies | unchanged |
| Migrations | none added or run |
| Database writes | none outside the isolated test database |

Test file: `tests/Feature/Phase9A2UiTest.php`. It covers real dashboard totals,
role shortcuts, vessel particulars, asset filtering and no-results state, asset
detail meter/plan grouping, dual-trigger explanations, readings history/guidance
and existing form field contracts.

## 11. Data preservation

Fingerprint method: per-table MD5 of deterministic row JSON with `remember_token`
removed, then SHA-256 over the ordered table list.

| Item | Evidence |
|---|---|
| Development fingerprint excl. `remember_token` | `e75a5211b6bbc0b85fcbde17b55f66f39880593c42666d08af58654e89ae00bf` (unchanged) |
| Deployment fingerprint excl. `remember_token` | `0843aec3816e600173a93ab18db5d08bce98b0145f2dde847721f4db27b7821c` (unchanged) |
| Development migrations | 17 (unchanged) |
| `stock_movement_requests` rows | 0 |
| Synthetic audit record 6 | Present, count 1 |
| Deployment synthetic audit rows | 0 |
| `SP-001` | 10.00 in both databases |
| Deployment HEAD | `639af0647b3430c3c606f6941f37d3cbcba85600` (unchanged) |
| Deployment status hash | `7003c1dec26f058109330b327f0aa73b6889d2a9a98eac4a0a69c8811c7e98a3` (10 entries) |
| Development `/up` | HTTP 200 |

No migration, seeder, restore, credential change or direct operational database
write was performed. The deployment source remained read-only.

## 12. Files changed

Modified (18):

- `docs/decision-log.md`
- `docs/phase-9a-progress.md`
- `docs/ui-design-system.md`
- `resources/css/app.css`
- `resources/views/assets/_form.blade.php`
- `resources/views/assets/create.blade.php`
- `resources/views/assets/edit.blade.php`
- `resources/views/assets/index.blade.php`
- `resources/views/assets/show.blade.php`
- `resources/views/dashboard/index.blade.php`
- `resources/views/plans/_form.blade.php`
- `resources/views/plans/create.blade.php`
- `resources/views/plans/edit.blade.php`
- `resources/views/plans/index.blade.php`
- `resources/views/plans/show.blade.php`
- `resources/views/readings/_form.blade.php`
- `resources/views/readings/index.blade.php`
- `resources/views/vessel/show.blade.php`

Added (7):

- `resources/views/components/ui/criticality-badge.blade.php`
- `resources/views/components/ui/due-state-badge.blade.php`
- `resources/views/components/ui/progress-bar.blade.php`
- `resources/views/components/ui/service-status-badge.blade.php`
- `resources/views/components/ui/stat-card.blade.php`
- `tests/Feature/Phase9A2UiTest.php`
- `docs/phase-9a-2-completion-report.md`

No `.env`, backup, screenshot, compiled asset, vendor file or log is included.

## 13. Known limitations

- Work orders, spare parts, reports and audit screens still use the Phase 0–9
  markup and the scoped 9A.1 dark compatibility layer until 9A.3–9A.4.
- The readings chart uses only the current paginated page by design and is not a
  full-history trend.
- Meter readings remain reachable only through the existing asset route.
- Dense tables hide lower-priority columns on phones while keeping core
  operational values visible.
- CSP `unsafe-inline` remains a documented public-deployment blocker; it was not
  weakened or expanded for this phase.
- Host `public/build` remains Docker-managed; the verified build was synchronised
  into the Compose `assets` volume and is not committed.
- Deployment blockers carried forward: credential rotation/redaction, file
  permissions, PostgreSQL role reconciliation, distinct session cookies,
  HTTPS/Secure/HSTS/trusted proxies and final CSP.

## 14. Viewing the redesigned site

Open `http://localhost:8081/login` and sign in with an existing project account.
The dashboard links to the vessel, asset registry, plans and work orders. Open an
asset to view its meter snapshot, record readings and see linked plans. Use the
sun/moon control to switch themes; the choice persists.

## 15. Phase 9A.3 readiness

**Ready** after review and checkpoint approval. 9A.3 can rebuild work orders and
spare-parts inventory with the same tokens and components while preserving stock
arithmetic, authorization, idempotency and audit behaviour.
