# Phase 9A.1 — Completion Report

**Project:** Shipyard CMMS — MNA4003 (S79244)
**Phase:** 9A.1 — Professional maritime UI/UX foundation
**Date:** 2–3 December 2026
**Starting checkpoint:** `179970840903d2fc9f7be25db060b52c6666bb0e`
**Verdict:** **PASS** — design system, login, shared shell, sidebar, top navigation and
light/dark theme toggle are implemented and verified. No functional regression or
operational data change was found. No commit or push was made.

## 1. Design system

- CSS-first Tailwind v4 tokens in `resources/css/app.css`.
- Palette: maritime navy `#0F172A`, ocean blue `#0369A1`, marine cyan `#06B6D4`,
  slate `#64748B`, light canvas `#F8FAFC`, white surface `#FFFFFF`.
- Semantic tokens cover canvas, surfaces, borders, primary/secondary text, primary
  action, focus ring, status colours, sidebar, radii and card shadows.
- Dark values are a separate token set, not an inverted filter.
- Typography uses the existing self-hosted Instrument Sans font through the
  repository’s existing Vite/Bunny font plugin; no CDN or new font dependency.
- Existing business states keep their meanings. Status tones are visual wrappers
  only: success/normal = green, due soon = amber, overdue = red, in progress = blue,
  inactive/neutral = slate.

## 2. Shared layout and sidebar

- Enterprise shell with a fixed/sticky maritime sidebar, sticky top bar, main content
  area and compact footer.
- Grouped navigation: Overview, Maintenance, Inventory, Monitoring, Administration.
- Active-page highlighting uses the real route names and keeps `aria-current="page"`.
- Desktop collapse reduces the sidebar to an icon rail and persists the choice.
- Mobile and tablet navigation uses an overlay drawer with a close control, overlay
  click, Escape handling, focus entry/return and body scroll lock.
- Top bar includes breadcrumb/title, theme toggle, authenticated name, role and the
  existing CSRF-protected sign-out form.
- Chief Engineer, Technician and Viewer visibility is unchanged. Audit logs remain
  hidden from Technicians and visible to Chief Engineers and Viewers; User accounts
  remain Chief-Engineer only. Server-side authorization was not modified.
- “Meter readings” is not given a invented standalone page. It remains reachable
  through the existing asset detail route.

## 3. Login page

- Two-panel maritime layout: brand/feature panel on desktop, focused sign-in card.
- Existing email, password, remember-me, CSRF token, validation and rate limiting are
  preserved.
- Field errors render next to their inputs with `aria-invalid` and `aria-describedby`.
- Supporting description: “Computerized Maintenance Management System for vessel
  assets, planned maintenance, work orders and spare-parts inventory.”
- No credentials, registration, password reset or external stock imagery added.
- Theme toggle is available on the login page and the selected theme carries through
  authentication into the application shell.

## 4. Light and dark themes

- Class-based theme on `<html>`, stored in browser local storage under `cmms-theme`.
- No stored preference follows `prefers-color-scheme`; system changes apply live.
- A small head bootstrap applies the theme before stylesheet paint to avoid a visible
  flash.
- Toggle is a native button with `aria-pressed`, dynamic accessible label and keyboard
  support. Verified with Enter.
- Both themes were checked on login, dashboard, spares and work-order screens.
- CSP was not weakened. The existing `script-src 'self' 'unsafe-inline'` policy already
  covers the head bootstrap; external scripts were not introduced.

## 5. Reusable components

Added under `resources/views/components`:

- `icon` — local inline SVG icon set.
- `ui/button` — primary, secondary, danger and ghost variants with sizes.
- `ui/card` — surface panel.
- `ui/alert` — success, warning, danger and info alerts.
- `ui/status-badge` — success, warning, danger, info and neutral tones.
- `ui/page-header` — heading, description, breadcrumbs and actions.
- `ui/empty-state` — consistent no-data presentation.
- `ui/input` — label, hint, error and accessible attribute handling.
- `ui/nav-link` — sidebar link with active state.

The existing hidden stock-movement idempotency fields, route parameters, HTTP methods
and form names were not changed.

## 6. Responsive and accessibility verification

- Viewports: 1440×900, 1280×720, 768×1024 and 390×844.
- No page-level horizontal overflow at any tested viewport.
- Drawer opened/closed correctly; overlay visible on mobile/tablet only; Escape closed
  it; `aria-expanded` and focus handling worked.
- Sidebar collapse persisted across refresh.
- Theme persisted across refresh and navigation.
- Focus-visible outlines and native keyboard activation verified.
- Computed contrast checks: body text on canvas **17.06:1** light and **16.5:1** dark;
  sidebar links approximately **21:1** in both themes.
- Reduced-motion media query added.

## 7. Playwright verification

| Area | Result |
|---|---|
| Login light/dark, desktop and mobile | Correct layout, no clipping, no console errors |
| Invalid login | Field error visible, `aria-invalid="true"`, no console errors |
| Chief Engineer navigation | All groups, audit and user administration visible |
| Technician navigation | No Audit logs or User accounts |
| Viewer navigation | Audit logs visible; no User accounts |
| Sidebar collapse | 80 px icon rail, persisted after reload |
| Mobile drawer | 288 px, overlay, Escape close, focus return |
| Spare detail | Both idempotency keys present and distinct |
| Work-order detail | Issue idempotency key present; dark theme applied |
| Network/console | No failed requests or CSP violations |

Temporary screenshots were inspected and corrected where needed (drawer brand
truncation, light-mode primary button colour). No screenshots are committed.

### 7.1 Temporary visual evidence

All files are outside the repository under `/tmp/opencode`:

| File | Page / theme / viewport |
|---|---|
| `9a1-login-light-1440.png` | Login, light, 1440×900 |
| `9a1-login-dark-1440.png` | Login, dark, 1440×900 |
| `9a1-login-mobile-390.png` | Login, light, 390×844 |
| `9a1-dashboard-light-1440.png` | Dashboard shell, light, 1440×900 |
| `9a1-dashboard-dark-1440.png` | Dashboard shell, dark, 1440×900 |
| `9a1-dashboard-dark-collapsed-1440.png` | Collapsed 80 px rail, dark, 1440×900 |
| `9a1-dashboard-light-1280.png` | Dashboard shell, light, 1280×720 |
| `9a1-dashboard-tablet-768.png` | Dashboard shell, light, 768×1024 |
| `9a1-drawer-tablet-768.png` | Tablet navigation drawer, light, 768×1024 |
| `9a1-dashboard-mobile-390.png` | Dashboard shell, light, 390×844 |
| `9a1-drawer-mobile-dark-390.png` | Mobile drawer, dark, 390×844 |
| `9a1-spares-light-1440.png` | Spares index, light, 1440×900 |
| `9a1-spares-dark-1440.png` | Spares index, dark, 1440×900 |
| `9a1-spare-detail-dark-1440.png` | Spare detail with stock forms, dark, 1440×900 |
| `9a1-work-order-dark-1440.png` | Work order with issue form, dark, 1440×900 |

Screenshots are runtime evidence only and are excluded from version control.

## 8. Frontend build

- `npm ci` succeeded (existing lockfile, no dependency changes).
- Vite production build succeeded: app CSS, app JS and self-hosted font assets.
- Host `public/build` is Docker-managed; the build was written to a temporary output
  directory and synchronised into the Compose `assets` volume for verification.
- A clean checkout reproduces the assets from tracked sources with:

```bash
cd /home/zensworth/laravel/dev/CMMS_S79244
npm ci
npm run build

cd /home/zensworth/laravel/dev-CMMS_S79244
docker compose -p cmms_s79244-dev cp ../dev/CMMS_S79244/public/build/. app:/var/www/html/public/build/
```

- No new runtime dependency or UI framework was introduced.
- Clean-install host ownership of `public/build` is carried to Phase 10 as an
  environment concern; compiled assets are not committed.

## 9. Regression and quality

| Check | Result |
|---|---|
| New UI tests | 4 passed |
| Authentication + authorization + UI | 18 passed / 78 assertions |
| Full regression | **277 passed / 1150 assertions** |
| Previous baseline | 273 / 1125 preserved, plus 4 tests / 25 assertions |
| Laravel Pint | **passed** |
| Composer audit | no advisories (unchanged) |
| npm production audit | 0 vulnerabilities (unchanged) |

## 10. Data preservation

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

No migration, seeder, restore or direct database write was performed.

## 11. Files changed

Modified (6):

- `resources/css/app.css`
- `resources/js/app.js`
- `resources/views/auth/login.blade.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/guest.blade.php`
- `docs/decision-log.md`

Added (14):

- `resources/views/components/icon.blade.php`
- `resources/views/components/ui/alert.blade.php`
- `resources/views/components/ui/button.blade.php`
- `resources/views/components/ui/card.blade.php`
- `resources/views/components/ui/empty-state.blade.php`
- `resources/views/components/ui/input.blade.php`
- `resources/views/components/ui/nav-link.blade.php`
- `resources/views/components/ui/page-header.blade.php`
- `resources/views/components/ui/status-badge.blade.php`
- `resources/views/partials/theme-bootstrap.blade.php`
- `tests/Feature/UserInterfaceTest.php`
- `docs/phase-9a-progress.md`
- `docs/phase-9a-1-completion-report.md`
- `docs/ui-design-system.md`

No `.env`, backup, screenshot, build artefact, vendor file or log is included.

## 12. Known limitations

- Module pages are still the Phase 0–9 markup; they are kept legible in dark mode by a
  temporary compatibility layer and will be rebuilt in 9A.2–9A.4.
- Wide tables remain horizontally scrollable on phones until 9A.3–9A.4.
- Page headings currently repeat between the top-bar breadcrumb and module content on
  legacy pages; 9A.2 will standardise them with `x-ui.page-header`.
- CSP `unsafe-inline` remains a public-deployment blocker, unchanged by this phase.

## 13. Viewing the redesigned site

Open `http://localhost:8081/login`. Sign in with an existing project account. Use the
sun/moon control in the top-right corner (or login header) to switch themes; the choice
persists. On desktop the panel button collapses the sidebar, and on mobile/tablet the
menu button opens the navigation drawer. Development `/up` returns HTTP 200.

## 14. Phase 9A.2 readiness

**Ready** after review and checkpoint approval. 9A.2 can restyle the dashboard, vessel,
assets, plans and readings using the tokens and `x-ui.*` components. It must keep all
routes, role rules, query parameters, forms and business calculations unchanged.
