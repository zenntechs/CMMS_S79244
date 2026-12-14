# Phase 11 — Progress

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Release candidate:** `33952fa4ae6fba842b5be6e3bf5721092e9e082e`
(application `6d05b7485ed81e80ae18f1059f437295e223fcdd`)

---

## Status

| Subphase | State | Notes |
|---|---|---|
| 11A — Readiness and release planning | **Complete and accepted** | Read-only assessment; checkpoint committed |
| 11B.1 — Release preparation and pre-release backup | Not started | Separate approval required |
| 11B.2 — Isolated migration and grant rehearsal | Not started | Separate approval required |
| 11B.3 — Deployment application alignment | Not started | Separate approval required |
| 11B.4 — Development runtime alignment | Not started | Separate approval required |
| 11C — Domain, DNS and Cloudflare Tunnel | Not started | Awaiting hostname/domain and Cloudflare approval |
| 11D — HTTPS, production security, second device | Not started | Small trusted-proxy code change requires approval |
| 11E — TC20 acceptance and checkpoint | Not started | TC20 pending |

---

## Phase 11A result

- **Verdict: PASS for the readiness assessment; public deployment readiness
  PARTIAL as expected. The assessment is accepted. No application blocker.**
- Deployment database is one additive migration behind the release
  (`stock_movement_requests`); all other columns, constraints, indexes and
  triggers match. Existing data preserved; SP-001 `10.00` in dev and deployment.
- The operational deployment app is **not** the verified release: it runs a
  development-target image with dev dependencies from HEAD `639af064…` plus 14
  working-tree entries (partial Phase 6 features and deployment-specific
  Compose/PostgreSQL hardening).
- Recommended alignment: immutable production image from a clean
  `33952fa…` checkout + staged release directory, preserving project
  `cmms_s79244`, the `pgdata` volume, the database service and existing secrets.
  Do not merge or clean the deployment repository.
- Production gaps identified: `APP_URL` still HTTP/localhost, secure cookies
  disabled, no trusted-proxy configuration, log level debug, no HSTS, and a
  development build target. APP_ENV=production and APP_DEBUG=false already set
  on the deployment app.
- `cloudflared` is not installed; no tunnel, token or DNS route exists. Random
  `trycloudflare.com` hostnames do not satisfy the assignment. A
  lecturer-managed subdomain is the recommended zero-cost option; RM20/year is
  unlikely to cover a `.com`/`.net` registration and renewal.
- Preservation exact: dev `6cec5f8d…d33e5c` / `a3f0ca8e…78e3c453`; deploy
  `4256a40d…50678c` / `9b6fbe4d…9917ebb`; retry `060c612c…a756b5` /
  `8d589f7f…5eb989`; acceptance `7186ed3a…580270` / `6c8c5e27…c525175`;
  deployment HEAD `639af064…` and 14-entry hash `1c43370c…`; failed
  `cmms10c2-db-1` stopped; 8080–8083 `/up` 200.
- No install, regression, browser workflow, migration, seed, build, credential
  rotation, deletion, commit or push was performed.

Details: `docs/phase-11a-readiness-report.md`;
plan: `docs/phase-11-deployment-plan.md`.

---

## Approved decisions (Phase 11A checkpoint)

- Phase 11A readiness accepted; no application blocker; public deployment
  pending.
- Use an immutable production image from a clean approved checkout with a staged
  release directory.
- Preserve the older deployment repository and its 14 status entries as rollback
  evidence; do not merge the obsolete partial Phase 6 changes.
- Preserve the original deployment database and volume.
- Exactly one pending additive migration, subject to isolated rehearsal.
- Historical snapshot protection is required before public exposure.
- Domain purchase and Cloudflare authorisation remain pending; prefer an
  authorised lecturer-provided subdomain if available.
- Trusted-proxy implementation and focused verification must precede public
  tunnel routing.
- TC20 remains pending.
- Phase 11B is split into four separately approved subphases: 11B.1 release
  preparation and protected pre-release backup; 11B.2 isolated migration,
  ownership and runtime-grant rehearsal; 11B.3 deployment application alignment;
  11B.4 development runtime alignment.

## Carried-forward blockers (not application defects)

- Hostname/domain decision and cost approval.
- Cloudflare account/zone authorisation and named-tunnel creation.
- Release window and permission to stop/recreate the deployment app, migrate and
  re-grant.
- Approval for the restricted trusted-proxy code change.
- Marking-availability plan and private credential delivery.
- Optional: encrypt/move offline the nine historical unencrypted snapshots
  before public exposure; review `.env.rot.tmp`, `.npmrc`, `database.sqlite`
  and in-repo backup dumps.

Phase 11B has not started. Each 11B.1–11B.4 subphase requires separate approval.
The Phase 11A documentation checkpoint was committed and pushed after this
result; no deployment action occurred during Phase 11A.
