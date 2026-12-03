# Phase 9A — Progress

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 9A — Professional Maritime UI/UX
**Starting checkpoint:** `179970840903d2fc9f7be25db060b52c6666bb0e`
**Status:** 9A.1 COMPLETE — design system, login, application shell, sidebar and theme
toggle verified. 9A.2–9A.5 not started.

## Milestones

- 9A.1 — Design system, login, shared layout, sidebar, top navigation and theme toggle — **complete**.
- 9A.2 — Dashboard, vessel, assets, maintenance plans and meter readings — **not started**.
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

## 9A.1 known limitations

- Module screens outside the shell still use their Phase 0–9 markup. A temporary
  compatibility layer keeps them legible in dark mode; they are rebuilt in 9A.2–9A.4.
- Meter readings have no standalone route. Navigation therefore omits a separate
  “Meter readings” item and keeps the existing asset-detail access path.
- Wide operational tables scroll horizontally inside their container on phones;
  card/table reflow is scheduled for 9A.3–9A.4.
- The host `public/build` directory is Docker-managed. The production build is
  produced with Vite and synchronised to the Compose `assets` volume.
- Existing CSP `script-src 'unsafe-inline'` remains a documented deployment
  blocker; it was not weakened or expanded for this phase.

## Next

Phase 9A.2 may begin after explicit review and Git checkpoint approval. It must
reuse the tokens and components without changing routes, authorization, business
rules or idempotency fields.
