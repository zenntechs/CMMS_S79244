# Phase 9A — Progress

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 9A — Professional Maritime UI/UX
**Starting checkpoint:** `179970840903d2fc9f7be25db060b52c6666bb0e`
**9A.2 parent checkpoint:** `93af483dd40c2ada6e843e8e86550f3a6e65d2ea`
**Status:** 9A.1 and 9A.2 COMPLETE — design system, login, application shell,
dashboard, vessel profile, asset registry and forms, maintenance plans and meter
readings verified. 9A.3–9A.5 not started.

## Milestones

- 9A.1 — Design system, login, shared layout, sidebar, top navigation and theme toggle — **complete**.
- 9A.2 — Dashboard, vessel, assets, maintenance plans and meter readings — **complete**.
- 9A.3 — Work orders and spare-parts inventory — **not started**.
- 9A.4 — Reports, audit logs and responsive polishing — **not started**.
- 9A.5 — Browser verification, accessibility review, full regression and final UI acceptance — **not started**.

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

## Next

Phase 9A.3 may begin after explicit review and Git checkpoint approval. It should
rebuild work orders and spare-parts inventory with the same tokens and components,
without changing routes, authorization, stock arithmetic, idempotency or audit
behaviour.
