# Phase 9A — Progress

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 9A — Professional Maritime UI/UX
**Starting checkpoint:** `179970840903d2fc9f7be25db060b52c6666bb0e`
**9A.2 parent checkpoint:** `93af483dd40c2ada6e843e8e86550f3a6e65d2ea`
**9A.3 parent checkpoint:** `e147a124f204d3015db6add29cce7b74e650d1a0`
**9A.4 parent checkpoint:** `8d56815964bb91dcef2adfad6db9a8806056ebb9`
**9A.5 parent checkpoint:** `7e80831c9d2154bcf84d9119f44375b2e8adcc6a`
**Status:** 9A.1–9A.5 COMPLETE — the Professional Maritime Enterprise design system
now covers login, application shell, dashboard, vessel, assets, maintenance plans,
meter readings, work orders, spare inventory, reports, audit logs, account
administration and the custom 403 state. Phase 9A.5 awaits explicit Git checkpoint
approval; Phase 10 has not started.

## Milestones

- 9A.1 — Design system, login, shared layout, sidebar, top navigation and theme toggle — **complete**.
- 9A.2 — Dashboard, vessel, assets, maintenance plans and meter readings — **complete**.
- 9A.3 — Work orders and spare-parts inventory — **complete**.
- 9A.4 — Reports, audit logs and responsive polishing — **complete**.
- 9A.5 — Final application-wide verification and closeout — **complete (pending checkpoint)**.

## 9A.1 scope

- Approved Professional Maritime Enterprise design direction.
- Maritime navy, ocean blue, marine cyan and slate design tokens.
- Light and dark themes with a persistent toggle and system-preference fallback.
- Responsive application shell with grouped sidebar, top bar and account context.
- Collapsible desktop sidebar and accessible mobile drawer.
- Redesigned maritime login page.
- Reusable Blade components for buttons, cards, alerts, status badges, inputs,
  page headings, empty states and sidebar links.
- Focused UI tests, full regression, Pint, Vite production build and Playwright review.

## 9A.1 results

- Design tokens and component layer: `resources/css/app.css`.
- Theme and navigation behaviour: `resources/js/app.js`.
- Shell: `resources/views/layouts/app.blade.php`; login shell:
  `resources/views/layouts/guest.blade.php`; login form:
  `resources/views/auth/login.blade.php`.
- Components: `resources/views/components/icon.blade.php` and
  `resources/views/components/ui/*`.
- Focused UI tests: 4 new tests. Combined authentication/authorization/UI run:
  18 passed / 78 assertions.
- Full regression: **277 passed / 1150 assertions** (273 / 1125 baseline preserved
  plus 4 tests / 25 assertions).
- Laravel Pint: passed.
- Vite production build: succeeded; fonts self-hosted through the existing Bunny
  font plugin.
- Playwright: 1440×900, 1280×720, 768×1024 and 390×844; light and dark; Chief
  Engineer, Technician and Viewer; no console errors, failed requests, CSP
  violations or page-level horizontal overflow.
- Operational fingerprints unchanged. No migration, database record change or
  deployment change.

## 9A.2 scope

Rebuild the operational modules using the 9A.1 tokens, shell and `x-ui.*`
components without changing routes, controllers, policies, validation, business
rules or idempotency fields:

- Operational dashboard.
- Vessel profile.
- Asset registry, asset detail, create and edit forms.
- Maintenance-plan register, detail, create and edit forms.
- Meter readings through the existing per-asset route and shared form.

New reusable components: `x-ui.stat-card`, `x-ui.progress-bar`,
`x-ui.criticality-badge`, `x-ui.service-status-badge`, `x-ui.due-state-badge`.
New CSS classes: progress track/fill and progress tone modifiers.

## 9A.2 results

- Dashboard: vessel banner, four KPI cards, maintenance due-status distribution,
  work-order lifecycle distribution, maintenance-attention list, low-stock table
  and role-appropriate shortcuts. All values come from `DashboardController`;
  no invented metrics or trends.
- Vessel profile: identity hero, real registered particulars, summary statistics,
  subsystem groupings and associated asset table. No technical particulars are
  invented because the `Vessel` model stores only code, name and description.
- Assets: filter panel, result count, criticality/service badges, no-results and
  empty states, responsive tables, detail status summary, meter snapshot/history,
  existing reading form, linked plans and work-order link. Create/edit forms keep
  every existing field name, method, prefix and validation contract.
- Maintenance plans: register with trigger/interval/next-threshold/due-status and
  activation columns; detail with the dual-trigger OR explanation, authoritative
  `DueStatus` state/trigger, calendar and running-hour progress, incomplete-check
  warnings and inactive-plan notice; create/edit forms preserve existing names and
  validation. Progress is presentation-only, derived from authoritative
  `DueStatus` remaining days/hours and plan intervals, with guards for missing or
  zero values.
- Meter readings: latest hours, timestamp, recorded count, meter unit, cumulative
  monotonic guidance, existing recording form, newest-first history, recorded-by
  and note, plus a chart built only from the real readings on the current page.
  The chart is explicitly labelled as the current page, not full history.
- Focused UI tests: 8 new tests in `tests/Feature/Phase9A2UiTest.php`.
- Full regression: **285 passed / 1218 assertions** (277 / 1150 baseline preserved
  plus 8 tests / 68 assertions).
- Laravel Pint: passed.
- Vite production build: succeeded and synchronised to the Compose `assets` volume.
- Playwright: 1440×900, 1280×720, 768×1024 and 390×844; light and dark; Chief
  Engineer, Technician and Viewer; no console errors, failed requests, CSP
  violations or page-level horizontal overflow.
- Operational fingerprints, migration count, synthetic audit record, `SP-001`
  ledger value and deployment HEAD/status unchanged.
- Temporary screenshots are stored outside the repository under `/tmp/opencode`
  and are not committed.

## 9A.2 known limitations

- Work orders, spare parts and reports/logs screens still use the Phase 0–9
  markup and remain covered by the 9A.1 compatibility layer until 9A.3–9A.4.
- The readings chart plots only the current paginated page of accepted readings.
  It is deliberately not presented as a full-history trend.
- Meter readings still have no standalone route; access remains through the asset
  detail page and its existing readings route.
- Dense tables scroll inside their own container on the smallest screens, with
  lower-priority columns hidden to keep operational values visible.
- CSP `script-src 'unsafe-inline'` remains a documented deployment blocker; it was
  not weakened or expanded for this phase.
- The host `public/build` directory remains Docker-managed; the production build
  is synchronised into the Compose `assets` volume and compiled assets are not
  committed.

## 9A.3 scope

Rebuild the remaining operational registers and transaction interfaces with the
same tokens and `x-ui.*` components, without changing routes, controllers,
policies, validation, lifecycle rules, stock arithmetic, idempotency, audit
behaviour or security headers:

- Work-order registry, create/assignment form, detail workspace and lifecycle
  actions.
- Spare-parts registry, item detail, master-data create/edit forms.
- Stock receipt, adjustment and issue interfaces.
- Existing spare-parts usage inside work orders.

New reusable components: `x-ui.work-order-state-badge`, `x-ui.stock-status-badge`,
`x-ui.movement-type-badge` and `x-ui.work-order-lifecycle`. No controller,
service, model, policy, route, request, migration or CSS-token change was made.

## 9A.3 results

- Work-order registry: search, lifecycle-state and technician filters, result
  count, state badges, plan/asset links, assigned technician, created date and
  key lifecycle dates. Technician scoping stays enforced by the controller;
  filtered and unfiltered empty states are distinguished.
- Work-order creation: grouped plan/assignment fields, automatic asset linkage,
  active-plan and active-technician guidance, one-active-work-order-per-plan
  notice, inline validation and preserved field names, asset sync and role
  restrictions.
- Work-order detail: state badge and lifecycle indicator, plan/asset identity,
  maintenance instructions, assignment/timestamps, completion information,
  current-state explanation and role-appropriate next action, spare-parts usage,
  issue form, and real event history.
- Return-for-correction: the lifecycle shows the return warning, resets the
  Submitted step to incomplete, and keeps the event history. No previously
  submitted stage is presented as complete after a return.
- Completion and approval: separate guidance for starting, recording completion,
  submitting, returning and approving. Approval text states that the baseline is
  advanced from the actual completion date and hours, not the approval time.
  Existing validation, policy visibility, transaction boundaries and events are
  unchanged.
- Spare-parts registry: code, description, unit, stored on-hand quantity, reorder
  level, strict stock status and active/inactive state. On phones the key
  quantities, unit and status are repeated compactly; descriptions and state stay
  visible.
- Spare-item detail: authoritative on-hand balance, reorder level, status, item
  state, a shared-scale stock-position bar (labelled as not a storage capacity),
  receipt/adjustment forms and newest-first movement history with actor, work
  order, reason and recorded balance.
- Stock status uses the existing strict rule: `quantity_on_hand < reorder_level`.
  Equality is not below reorder. Zero quantity with zero reorder is not below
  reorder. Zero-stock text is supplementary and does not replace the status.
- Idempotency: all receipt, adjustment and issue forms retain their hidden
  `idempotency_key`, fresh per-render UUIDs and distinct keys for distinct forms,
  old-input retry behaviour, submit-button disabling and existing PRG flow.
  Server-side replay, conflict, locking and transaction logic is untouched.
- Focused UI tests: 7 new tests in `tests/Feature/Phase9A3UiTest.php` covering
  lifecycle state presentation, return-for-correction reset, role-specific
  actions, strict reorder and zero-stock edges, rendered field contracts and
  distinct idempotency keys.
- Full regression: **292 passed / 1304 assertions** (285 / 1218 baseline preserved
  plus 7 tests / 86 assertions).
- Laravel Pint: passed.
- Vite production build: succeeded and synchronised to the Compose `assets` volume.
- Playwright: 1440×900, 1280×720, 768×1024 and 390×844; light and dark; Chief
  Engineer, Technician and Viewer; theme persistence verified; no console errors,
  failed requests, CSP violations or page-level horizontal overflow.
- Operational fingerprints, migration count, synthetic audit record, `SP-001`
  ledger value, empty `stock_movement_requests` table and deployment HEAD/status
  unchanged.
- Temporary screenshots are stored outside the repository under `/tmp/opencode`
  and are not committed.

## 9A.3 known limitations

- Reports and audit-log screens still use the Phase 0–9 markup and remain covered
  by the 9A.1 compatibility layer until 9A.4.
- Stock-position bars use a shared derived scale (the larger of on-hand and
  reorder level) and are explicitly not a capacity or forecast.
- Dense movement tables hide lower-priority columns on phones, repeating the
  occurrence time, movement type and balance in compact form.
- Work-order completion and approval forms use the existing single-page layout;
  no multi-step wizard or new lifecycle state was introduced.
- CSP `script-src 'unsafe-inline'` remains a documented deployment blocker; it was
  not weakened or expanded for this phase.
- The host `public/build` directory remains Docker-managed; the production build
  is synchronised into the Compose `assets` volume and compiled assets are not
  committed.

## 9A.4 scope

Rebuild the existing reporting and audit-log screens with the same tokens and
`x-ui.*` components, without changing routes, controllers, policies, validation,
report definitions, export contracts, redaction or security headers:

- Report navigation and the four existing reports.
- Maintenance due, work-order, spare inventory and spare movement reports.
- Existing report filters, pagination and CSV export controls.
- Audit-log registry and audit-event detail.
- Structured before-and-after payload presentation using only the redacted
  controller-supplied data.

New reusable components: `x-ui.report-card`, `x-ui.audit-action-badge`,
`x-ui.audit-value` and `x-ui.audit-scalar`. No controller, service, model, policy,
route, request, migration or CSS-token change was made.

## 9A.4 results

- Report navigation: four purpose-built report cards, breadcrumbs, consistent
  export guidance and a clear explanation that CSV exports contain all authorised
  matching records rather than only the displayed page.
- Maintenance due report: labelled filters, plan/asset identity, trigger type,
  existing due-state badge, trigger cause, due date or running-hour threshold and
  latest meter reading. Missing schedule or reading values are shown as
  "Not recorded". Due semantics still come only from `DueStatusCalculator`.
- Work-order report: filter panel, result count, work-order state badge, plan and
  asset links, assignee, creation, submission and closure dates. Technician
  scoping stays enforced by `ReportController`; the assignment filter is hidden
  from technicians.
- Spare inventory report: strict stock-status badge based on
  `quantity_on_hand < reorder_level`, stored balances and reorder levels, unit and
  active/inactive state. Equality and zero/zero are not below reorder.
- Spare movement report: movement-type badges, signed quantities with exact
  decimals, recorded balance after, related work order, actor and reason.
  Historical balances are displayed as stored and never recalculated.
- Report filters retain their existing names, validation and query parameters.
  Pagination links persist filters; export links carry the same query parameters
  and remain server-streamed by the existing controller.
- Audit registry: timestamp, actor, friendly action label with the original
  identifier retained, entity type, entity identifier, reason and detail links.
  Filters, ordering, pagination and Chief Engineer/Viewer read-only access are
  unchanged; Technician access remains denied.
- Audit detail: event identity, actor and timestamp, entity, reason, and structured
  before/after rendering for nested objects, lists, booleans, numbers, long
  strings, empty values and explicit nulls. A recorded null is distinguished from
  an absent field.
- Redaction: before/after payloads are decoded only from the strings already
  produced by `AuditController`; no raw model payload is read in Blade or
  JavaScript. Nested sensitive keys and sensitive-parent subtrees remain
  `[redacted]`; untrusted text stays escaped.
- Focused UI tests: 12 new tests in `tests/Feature/Phase9A4UiTest.php` covering
  report navigation, filter/export/pagination contracts, role-specific visibility,
  status badges, strict reorder edges, signed movement quantities, structured
  audit payloads, nested redaction, escaping, empty states and read-only behaviour.
- Full regression: **304 passed / 1403 assertions** (292 / 1304 baseline preserved
  plus 12 tests / 99 assertions).
- Laravel Pint: passed.
- Vite production build: succeeded and synchronised to the Compose `assets` volume.
- Playwright: 1440×900, 1280×720, 768×1024 and 390×844; light and dark; Chief
  Engineer, Technician and Viewer; no console errors, failed requests, CSP
  violations or page-level horizontal overflow. Technician audit access returned
  the expected 403.
- Operational fingerprints, migration count, synthetic audit record, `SP-001`
  ledger value, empty `stock_movement_requests` table and deployment HEAD/status
  unchanged.
- Temporary screenshots are stored outside the repository under `/tmp/opencode`
  and are not committed.

## 9A.4 known limitations

- Report definitions and CSV columns are unchanged; the UI does not add new
  metrics, filters or derived totals.
- CSV exports remain server-generated streams. The interface explains their scope
  but does not preview or download files during verification.
- Dense report and audit tables hide lower-priority columns on smaller viewports
  and repeat essential values compactly; the table container may scroll
  horizontally without causing page-level overflow.
- Audit payloads are presented as recorded before/after values, not as a computed
  field-level diff.
- CSP `script-src 'unsafe-inline'` remains a documented deployment blocker; it was
  not weakened or expanded for this phase.
- The host `public/build` directory remains Docker-managed; the production build
  is synchronised into the Compose `assets` volume and compiled assets are not
  committed.

## 9A.5 scope

Final application-wide quality control, not a redesign. Inspect every supported
user-facing route, shared shell, navigation, theme control, operational module,
report, audit page, account directory and error state; fix confirmed defects only.

## 9A.5 results

- Account directory (`/admin/users`): rebuilt with the shared page header,
  breadcrumbs, account count, card/table, semantic status badges and a responsive
  layout that moves email and role beneath the account name on small screens.
  Remains read-only and Chief Engineer only.
- Custom 403 page: rebuilt as a theme-aware standalone page with the pre-paint theme
  bootstrap, semantic tokens, skip link, labelled main landmark, brand header,
  theme toggle, accessible button and the original server-supplied 403 status and
  explanation.
- Strict reorder UI assertion: `x-ui.stock-status-badge` now exposes
  `data-stock-status="below|ok"`; the Phase 9A.4 test asserts the searched item's
  semantic state in document order instead of a presentation CSS class.
- Focused tests: 2 new tests in `tests/Feature/Phase9A5UiTest.php` (19 assertions)
  covering the account directory and 403 design contract, plus three strengthened
  strict-reorder assertions in the Phase 9A.4 test.
- Full regression: **306 passed / 1425 assertions** (304 / 1403 baseline preserved
  plus 2 tests and 22 assertions).
- Laravel Pint: passed.
- Vite production build: succeeded and synchronised to the Compose `assets` volume.
- Playwright: all four viewports, both themes, all three roles; no page-level
  overflow; theme persistence verified through login, navigation, refresh and
  logout; drawer Escape/overlay/focus behaviour verified; no unexpected console or
  CSP errors.
- Representative contrast samples: light 4.55–17.06, dark 7.02–16.50; statuses keep
  text labels.
- Operational fingerprints, migration count, synthetic audit record, `SP-001`
  ledger value, empty `stock_movement_requests` table and deployment HEAD/status
  unchanged.
- Temporary screenshots under `/tmp/opencode/9a5-*.png`; none committed.

## 9A.5 known limitations

- The legacy compatibility CSS is retained defensively; no live redesigned page
  depends on it.
- Dense tables compact lower-priority columns and may scroll within their
  containers.
- Audit payloads remain recorded before/after values, not a computed diff.
- Contrast checks were representative samples, not a full WCAG audit.
- Deployment security blockers remain outstanding (credential rotation/redaction,
  environment/snapshot permissions, PostgreSQL role reconciliation, distinct
  session cookies, HTTPS/Secure/HSTS/trusted proxies, final CSP hardening, backup
  and clean-install verification).
- Phase 10 clean-install `public/build` ownership remains a concern.

## Next

Phase 9A.5 awaits explicit review and Git checkpoint approval. Phase 10 has not
begun. Production readiness is not claimed while the documented deployment blockers
remain.
