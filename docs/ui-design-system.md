# Shipyard CMMS — UI Design System

**Phase:** 9A.1 foundation and 9A.2 operational modules
**Direction:** Professional Maritime Enterprise
**Stack:** Laravel Blade, Tailwind CSS v4, Vite, locally hosted Instrument Sans

## 1. Principles

1. Operational clarity before decoration. Data, state and actions are the visual
   hierarchy.
2. Maritime character is restrained: navy surfaces, a cyan accent, an anchor mark and
   subtle chart-like linework.
3. Light and dark themes are first-class and share the same semantic tokens.
4. Every reusable element must work for Chief Engineer, Technician and Viewer without
   changing authorization.
5. No invented metrics, fake notifications, decorative charts or non-functional
   controls.

## 2. Colour palette

### Brand and neutrals

| Token | Light | Dark | Use |
|---|---|---|---|
| `--canvas` | `#F8FAFC` | `#070D18` | Page background |
| `--surface` | `#FFFFFF` | `#0F1A2B` | Cards, inputs, top bar |
| `--surface-muted` | `#F1F5F9` | `#132136` | Table heads, hover, subtle panels |
| `--border` | `#E2E8F0` | `#1E2F47` | Dividers and card borders |
| `--border-strong` | `#CBD5E1` | `#2B405C` | Input borders |
| `--ink` | `#0F172A` | `#E6EDF7` | Primary text |
| `--ink-muted` | `#475569` | `#AEBCCF` | Secondary text |
| `--ink-subtle` | `#64748B` | `#8B9DB4` | Hints and metadata |
| `--primary` | `#0369A1` | `#38BDF8` | Primary action and focus |
| `--accent` | `#06B6D4` | `#22D3EE` | Brand accent and active rail |
| `--sidebar` | `#0F172A` | `#050A13` | Sidebar gradient start |
| `--sidebar-end` | `#111D31` | `#0B1422` | Sidebar gradient end |

The approved palette anchors are maritime navy `#0F172A`, ocean blue `#0369A1`,
marine cyan `#06B6D4` and slate `#64748B`.

### Status mapping

| Business state | Tone | Visual |
|---|---|---|
| Normal / OK / closed / not due | `success` | Green |
| Due soon / below reorder | `warning` | Amber |
| Overdue / destructive | `danger` | Red |
| In progress / informational | `info` | Blue |
| Inactive / neutral / open | `neutral` | Slate |

Status tones are presentation only. They do not add or change business states.

## 3. Typography and spacing

- Family: Instrument Sans, self-hosted through the existing Vite font plugin.
- Body: 14–16 px with 1.5–1.6 line height.
- Page title: 24 px semibold, tight tracking.
- Section heading: 14–16 px semibold.
- Metadata: 12 px, muted colour.
- Spacing rhythm: 4, 8, 12, 16, 24, 32, 40 px. Main content uses 16/24/32 px
  responsive padding.
- Radius: 10 px controls, 12 px alerts, 16 px cards, full pills for badges.
- Shadow: one soft card shadow (`--shadow-card`); no neon or heavy elevation.

## 4. Theme implementation

- `html.dark` activates the dark token set.
- Tailwind v4 custom variant: `@custom-variant dark (&:where(.dark, .dark *));`
- Preference key: `cmms-theme` with values `light` or `dark`.
- No stored preference uses `matchMedia('(prefers-color-scheme: dark)')`.
- `resources/views/partials/theme-bootstrap.blade.php` runs before stylesheet paint to
  prevent a flash of the wrong theme.
- `resources/js/app.js` synchronises labels, persists toggles and reacts to system
  changes only when no explicit preference exists.
- Toggle contract: `[data-theme-toggle]`, `aria-pressed`, dynamic `aria-label`,
  sun/moon icons.
- CSP is unchanged. The bootstrap is covered by the existing style/script policy; no
  new external origin was added.

## 5. Layout architecture

- `.app-shell` owns the desktop collapse state (`data-collapsed`).
- `.app-sidebar` is a sticky 18 rem maritime panel on desktop and a fixed drawer below
  1024 px.
- `.app-topbar` contains navigation controls, breadcrumb, theme toggle, account context
  and the CSRF-protected sign-out form.
- Main content is padded and constrained by the shell; pages provide their own headers.
- Mobile drawer: overlay, close button, Escape support, focus return and body scroll
  lock. Desktop collapse is persisted in local storage.

## 6. Component contracts

| Component | Usage |
|---|---|
| `<x-icon name="..." />` | Inline local SVG, inherits `currentColor` |
| `<x-ui.button variant="primary\|secondary\|danger\|ghost" size="sm" href="...">` | Actions and links |
| `<x-ui.card>` | Surface panel; `:padded="false"` for custom headers |
| `<x-ui.alert tone="success\|warning\|danger\|info">` | Flash and inline messages |
| `<x-ui.status-badge tone="success\|warning\|danger\|info\|neutral" :dot="true">` | State pills |
| `<x-ui.page-header title="..." :description="..." :breadcrumbs="[...]">` | Page heading and actions slot |
| `<x-ui.empty-state title="..." description="..." />` | No-data state |
| `<x-ui.input name="..." label="..." :error="..." hint="..." />` | Labelled form input |
| `<x-ui.nav-link href="..." icon="..." :active="...">` | Grouped sidebar link |
| `<x-ui.stat-card label="..." :value="..." hint="..." icon="..." :href="...">` | Operational KPI card; links only when a real destination exists |
| `<x-ui.progress-bar :value="0–100" tone="success\|warning\|danger" label="...">` | Presentation-only progress built from authoritative values |
| `<x-ui.criticality-badge :criticality="$asset->criticality" />` | Asset criticality pill with its existing meaning |
| `<x-ui.service-status-badge :status="$asset->service_status" />` | Asset service-status pill |
| `<x-ui.due-state-badge :state="$dueStatus->state" />` | Due-state pill driven by the existing `DueState` |
| `<x-ui.work-order-state-badge :state="$workOrder->state" />` | Work-order state pill driven by the existing `WorkOrderState` |
| `<x-ui.stock-status-badge :item="$spareItem" />` | Strict stock-status pill using `quantity_on_hand < reorder_level` |
| `<x-ui.movement-type-badge :type="$movement->movement_type" />` | Receipt/issue/adjustment/return movement pill |
| `<x-ui.work-order-lifecycle :state="$workOrder->state" :returned="$wasReturned" />` | Presentation-only four-stage lifecycle indicator |
| `<x-ui.report-card title="..." description="..." :href="..." icon="..." meta="..." />` | Report navigation card; links only to an existing report route |
| `<x-ui.audit-action-badge :action="$event->action" />` | Friendly known-action label that retains the original audit identifier |
| `<x-ui.audit-value :value="$decodedPayload" />` | Structured, escaped audit payload rendering for objects, lists and scalars |
| `<x-ui.audit-scalar :value="$value" />` | Null, boolean, numeric and string payload values with explicit type treatment |

Existing forms keep their names, methods, CSRF tokens, route parameters and hidden
idempotency fields. Presentation components must not recalculate business state:
progress and badges consume values already produced by models, enums and
`DueStatusCalculator`.

## 7. Utility classes

| Class | Purpose |
|---|---|
| `.app-card` | Bordered surface with card shadow |
| `.app-card-header` / `.app-card-body` | Panel sections |
| `.app-label` / `.app-input` / `.app-help` / `.app-error` | Form controls |
| `.btn` + `.btn-primary` etc. | Buttons |
| `.badge` + tones | Status pills |
| `.app-table` | Optional semantic table styling for rebuilt modules |
| `.progress-track` / `.progress-fill` | Neutral track and tone-aware progress fill |
| `.skip-link` | Keyboard skip-to-content link |

## 8. Accessibility

- Visible focus ring on all interactive elements via `:focus-visible`.
- Skip link to `#main-content`.
- Native buttons and links; no click-only divs.
- Drawer controls use `aria-controls` and `aria-expanded`; theme uses `aria-pressed`.
- Form errors are linked with `aria-describedby` and marked `aria-invalid`.
- Decorative icons are `aria-hidden`.
- Text contrast measured above WCAG AA for body and navigation pairs in both themes.
  Representative Phase 9A.5 samples ranged from 4.55 to 17.06 in light and 7.02 to
  16.50 in dark.
- Reduced-motion preference disables non-essential transitions.
- The mobile drawer focuses the close control on open, closes on Escape or overlay
  click and restores focus to the trigger; desktop collapse keeps `aria-expanded`
  in sync.
- Every sampled page has one `h1`, no heading-level skips, labelled form controls,
  named icon-only controls, labelled navigation landmarks and visible focus.

## 9. Module presentation rules

- Dashboard values and distributions come only from controller aggregates; do not
  invent trends, targets or cross-unit stock totals.
- Vessel pages show only persisted fields (code, name, description) and derived
  asset counts; do not invent technical particulars, photographs or certificates.
- Maintenance status and progress must reuse `DueStatusCalculator` / `DueStatus`.
  Progress bars are a visual derivation of remaining days/hours and plan intervals,
  guarded for zero or missing data. Do not introduce a second due-soon threshold.
- Meter readings stay on the existing per-asset route. The readings chart plots only
  the real accepted readings on the current page and is labelled accordingly.
- Dense tables keep core operational values visible on phones; lower-priority
  columns may be hidden and repeated in compact form.
- Work-order lifecycle presentation derives from the existing `WorkOrderState`.
  `Open → In progress → Submitted → Closed` is shown only as a visual indicator;
  return-for-correction must reset the Submitted stage and never imply that a
  returned submission remains complete. Event history uses existing
  `WorkOrderEvent` rows only.
- Work-order actions stay behind existing policies and state rules. Do not invent
  priorities, deadlines, states or transitions; do not imply that closing a work
  order consumes more stock or changes a maintenance baseline outside the existing
  closure service.
- Spare stock status is the strict comparison `quantity_on_hand < reorder_level`.
  Equality is not below reorder; zero stock with zero reorder is not below reorder.
  Zero-stock messaging is supplementary. Never sum incompatible units or
  reconstruct the authoritative balance from movement history.
- Stock-position bars use a shared derived scale (the larger of on-hand and
  reorder level) and are labelled as not a storage capacity. Receipts, adjustments
  and issues retain their existing field names, idempotency keys and authorization.
- Stock movement forms must keep distinct per-form idempotency keys, fresh UUIDs
  per new operation intent, old-input retry behaviour and submit-button disabling.
- The stock-status badge exposes `data-stock-status="below|ok"` for semantic tests;
  this attribute is derived from the same strict comparison and must not replace
  the visible label.
- The account directory is a read-only Chief Engineer surface. It uses the shared
  page header, card, table and status badges, and must not add account creation,
  editing or deletion controls that do not exist as routes. On small screens email
  and role move beneath the account name rather than forcing a squeezed table.
- The custom 403 page is a standalone theme-aware surface: it includes the pre-paint
  theme bootstrap, skip link, labelled main landmark, semantic tokens, accessible
  return action and the server-supplied 403 status. It must not reveal protected
  content or imply that the denied action succeeded.
- Reports present only the controller's existing rows, filters, ordering and
  definitions. Do not add metrics, derived totals, alternative due thresholds or
  non-functional filter controls. Missing schedule or reading values are shown as
  not recorded rather than inferred.
- CSV export controls must link to the existing server-side export route with the
  current query parameters. They export all authorised matching records, not only
  the current page, and must never be replaced by client-side CSV generation.
- Audit labels may translate known action identifiers into friendly wording, but
  must retain the original identifier. Unknown actions fall back to readable
  headline text without inventing meaning.
- Audit before/after panels may decode only the already-redacted strings supplied
  by `AuditController`. Never read raw audit model payloads in Blade or
  JavaScript. Present absent fields, explicit nulls, booleans, numbers, lists,
  nested objects and long strings truthfully; do not infer a diff that the stored
  payload does not support.
- Audit screens remain read-only. Chief Engineer and Viewer access is read-only;
  Technician access stays denied. Do not add edit, delete or unsupported filter
  actions.

## 10. Legacy compatibility layer

All primary application screens now use semantic tokens and the `x-ui.*`
components, including the account directory and custom 403 page. A scoped dark
compatibility layer remains defensively for the unused `welcome` view and
intentional slate tones on the dark sidebar; it must not be used for new work and
no rebuilt module depends on it.

## 11. Responsive rules

- Desktop ≥ 1024 px: sticky sidebar, optional 80 px icon rail.
- Tablet 768–1023 px: drawer navigation, single-column content where legacy grids
  require it.
- Mobile < 768 px: drawer navigation, stacked cards, scrollable table containers.
- No page-level horizontal overflow; wide tables scroll inside their own container.

## 12. Build and assets

- Install with `npm ci`.
- Production build with `npm run build`.
- In this Docker setup `public/build` is a Compose asset volume, so the verified build
  is synchronised into that volume. Fonts are emitted locally into the build.
- No new UI framework or CDN dependency is used.

Exact development commands:

```bash
cd /home/zensworth/laravel/dev/CMMS_S79244
npm ci
npm run build

cd /home/zensworth/laravel/dev-CMMS_S79244
docker compose -p cmms_s79244-dev cp ../dev/CMMS_S79244/public/build/. app:/var/www/html/public/build/
```

The Vite manifest and assets are generated entirely from tracked source files. Compiled
output is intentionally not committed. A clean clone must create `public/build` during
`npm run build`; if a host directory has been created by Docker as another user, that
directory ownership must be corrected or the build output copied in from a temporary
Vite `--outDir` before synchronising. Clean-install asset ownership is carried to
Phase 10 as an environment concern.
