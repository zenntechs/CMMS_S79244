# Phase 11A — Deployment Readiness and Safe Release Planning

**Student ID:** S79244
**Assessment date:** 14 December 2026
**Development repository:** `/home/zensworth/laravel/dev/CMMS_S79244`
**Reviewed development revision:** `33952fa4ae6fba842b5be6e3bf5721092e9e082e`
**Verified application revision:** `6d05b7485ed81e80ae18f1059f437295e223fcdd`
**Scope:** read-only readiness assessment and release planning. No deployment,
build, migration, credential, DNS, tunnel or public-exposure action was taken.

---

## 1. Executive summary

**Verdict: PASS for the Phase 11A readiness assessment; public deployment
readiness is PARTIAL as expected. Accepted at the Phase 11A checkpoint.**

The release is technically ready to align: the deployment database is only one
additive migration behind, all other schema objects, constraints and triggers
match the verified release, business data is intact, databases remain private
and least-privilege grants are in place. The operational deployment application
is **not** the verified release: it runs an older development-target image from
a dirty Phase 6 working tree with dev dependencies present.

No application blocker prevents release alignment. Public deployment is blocked
only on the planned approvals: a release window, a hostname/domain decision, a
Cloudflare account/tunnel authorisation, and one small trusted-proxy code change
for correct HTTPS URL generation behind the tunnel. TC20 remains pending.

---

## 2. Exact lecturer deployment requirements

Sources: Student Manual pp. 15–16 and 18 (TC19/TC20); Rubric C5. These are
mandatory and unchanged.

| ID | Requirement | Evidence expected |
|---|---|---|
| DEP-01 | Publish the application over **HTTPS** on an **authorised hostname containing the student ID (`s79244`)** | Public URL, HTTPS response |
| DEP-02 | Use **Cloudflare Tunnel** (or a documented approved alternative) from the origin host | Tunnel/DNS configuration evidence |
| DEP-03 | Use a **named tunnel and authorised DNS zone or lecturer-managed subdomain**; do not request broad institutional access | Tunnel name, DNS route |
| DEP-04 | Keep the host online during marking; verify the origin locally as well as the tunnel | Health checks, availability note |
| DEP-05 | **TC20:** from a second device or network, HTTPS reaches the intended release; login works; authorised role behaviour remains correct | Second-device evidence with permitted and rejected actions |
| DEP-06 | Test a **rejected action** and confirm no database change | Redacted response + DB check |
| DEP-07 | Record the **public URL, final commit and deployment date** | Deployment record in documentation |
| DEP-08 | Provide marking credentials through the **approved private channel**, never the repository or public screenshots | Lecturer delivery confirmation |
| DEP-09 | Keep a **tested local submission and deployment instructions** as recovery evidence; report provider outages | README, recovery procedure |
| DEP-10 | Record expected registration, renewal, hosting, database and AI costs; stay within the approved budget | Cost note with the domain decision |
| DEP-11 | Reproduce the release from a **clean checkout using documented Docker and PostgreSQL configuration**; explain dependencies, persistence and recovery (Rubric C5) | Phase 10C evidence + Phase 11 release record |

**Not mandated** (optional hardening unless stated otherwise): HSTS, formal
accessibility certification, Cloudflare Access/WAF, multi-region hosting,
zero-downtime deployment, paid monitoring. `trycloudflare.com` random hostnames
do **not** satisfy DEP-01/DEP-03.

---

## 3. Current environment and running release inventory

Only the deployment application may eventually be exposed. Development, retry
and acceptance environments must remain private.

| Environment | Source / config | Port | Running state | Actual release position |
|---|---|---|---|---|
| Development | `dev/CMMS_S79244` + `dev-CMMS_S79244/docker-compose.yaml` | 8081 | healthy | Source bind-mounted at `33952fa…`; vendor volume from 12 Dec 07 (Laravel 13.44.1 vs lock 13.46.0); image built 26 Nov; APP_ENV local, debug true |
| Deployment | `CMMS_S79244` + its `compose.yaml` | 8080 | healthy | HEAD `639af064…` **plus 14 working-tree entries**; Laravel 13.43.0; **development build target** (phpunit present); APP_ENV production, debug false, log debug; not release-aligned |
| Retry (preserved) | `clean-install/CMMS_S79244-10c2-retry` | 8082 | healthy | Image 11 Dec at `f2ea20b…`; preserved evidence; must remain private |
| Acceptance (preserved) | `clean-install/CMMS_S79244-10c3-accept` | 8083 | healthy | Image 12 Dec at `6d05b74…`; APP_ENV local, debug false; preserved accepted evidence; must remain private |

- All four application containers publish only on `127.0.0.1`.
- All databases are PostgreSQL 18 with no host port.
- `cloudflared` is **not installed**, no config directory, no process, no systemd unit.
- No Cloudflare tunnel, DNS record or public route exists.
- The failed `cmms10c2-db-1` remains stopped.

---

## 4. Deployment repository reconciliation

The deployment repository is an operational snapshot, not the release:

- HEAD `639af0647b3430c3c606f6941f37d3cbcba85600` (26 Nov, Phase 5).
- 14 status entries; the running app bind-mounts this working tree.
- The working tree adds a **partial Phase 6 work-order implementation** and
  deployment-specific Compose/PostgreSQL hardening. It is behind the verified
  release by Phases 6C–9A and 10A–10C application changes.

| Entry (14 status entries) | Class | Conflict / handling |
|---|---|---|
| `compose.yaml` (M) | Deployment-specific config + security hardening | Conflicts architecturally with release Compose (bind mounts, external secrets, dev target). Do not merge; replace runtime with release image and adapted Compose. |
| `resources/views/assets/show.blade.php` (M) | Older app change | Superseded by release; discard for release, preserve snapshot. |
| `resources/views/layouts/app.blade.php` (M) | Older app change | Superseded. |
| `resources/views/plans/show.blade.php` (M) | Older app change | Superseded; release differs materially. |
| `routes/web.php` (M) | Older Phase 6 routes | Superseded by release routes. |
| `WorkOrderController.php` (untracked) | Older app code | Superseded; release includes lifecycle. |
| `StoreWorkOrderRequest.php` (untracked) | Older app code | Superseded. |
| `WorkOrderPolicy.php` (untracked) | Older app code | Superseded. |
| `WorkOrderService.php` (untracked) | Older app code | Superseded. |
| `docker/postgres/config/` (2 files) | Security/PG auth configuration | Deployment-specific; release has its own equivalents. Preserve. |
| `docker/postgres/init/02-provision-roles.sh` (untracked) | Security/role provisioning | Release equivalent exists; do not merge blindly. |
| `docker/postgres/provision-runtime-grants.sh` (untracked) | Security/grants | Byte-identical to release; safe reference. |
| `docs/phase-6-progress.md` (untracked) | Historical documentation | Preserve; release has the final version. |
| `resources/views/work-orders/` (3 files) | Older app views | Superseded. |

Ignored operational artifacts: `.env`, `.env.app` (mode 600), `.env.rot.tmp`
(mode 640), `.npmrc` (mode 644), `database/database.sqlite` (mode 644),
`.phpunit.result.cache`, `backups/` (two mode-600 dumps), `storage/`, `vendor/`.
These are outside the release artefact. `.env.rot.tmp`, `.npmrc` and the SQLite
file should be reviewed before any public exposure; they must not be copied into
the release directory.

**Recommended alignment method: immutable release image + staged release
directory.** Build from a clean checkpoint of `33952fa…` (never the dirty
deployment tree), tag the image immutably, and run it with an adapted Compose
file that preserves the project name `cmms_s79244`, the existing `pgdata`
volume and the database service. Do not `git reset --hard`, `git clean`, force
checkout, destructive merge or auto-resolve conflicts. Leave the deployment
repository untouched as a rollback artefact.

---

## 5. Database migration readiness

| Item | Finding |
|---|---|
| Applied migrations | Development 17; deployment 16 (batches 3/5/8); acceptance 17 |
| Pending migration | Exactly one: `2026_12_02_222429_create_stock_movement_requests_table` |
| Schema columns | Identical on every existing table; only the missing `stock_movement_requests` table differs |
| Constraints / indexes / triggers | No differences detected |
| Business data | Assets 10, plans 8, work orders 6, spares 6, users 5, readings 16, movements 11, audits 5; SP-001 `10.00` |
| Migration character | Additive only: new table with FKs to existing `users`, `spare_items`, `work_orders`; no backfill, no destructive change |
| Ownership | Existing public tables owned by `cmms_owner`; `cmms_migrator` is a member of `cmms_owner` but has no `SET ROLE` automation, so the new table would default to `cmms_migrator` |
| Runtime grants | `cmms_app` has DML only (`SELECT/INSERT/UPDATE/DELETE` by table), no DDL; sequence `USAGE` on two sequences; no default ACL, so **new tables are not auto-granted** |
| Ledger behaviour | `stock_movement_requests` records `(actor_id, operation_type, idempotency_key)` unique, `request_fingerprint` char(64), optional movement/work-order, `operation_type` check; supports exactly-once stock operations. Phase 7+ application code expects it. |
| Compatibility | Existing rows remain valid; FKs reference existing populated tables; no UUID/sequence change for the new table (UUID default) |

**Required post-migration steps:** run the migration as `cmms_migrator`, normalise
the new table/sequence owner to `cmms_owner`, re-run
`provision-runtime-grants.sh` (it already includes
`stock_movement_requests` with `SELECT, INSERT, UPDATE`), then verify grants,
constraints, counts and SP-001. All of this must be rehearsed on a restored copy
first.

---

## 6. Recommended release alignment procedure

Performed in Phase 11B after approval; **not executed here**.

1. **Pre-release backup:** `pg_dump` (custom format) of `cmms`, `roles.sql`,
   migration-state dump, `pg_dump` of `cmms_test`, a tar of the deployment
   working tree including untracked files, `.env.app`/secret metadata, and the
   current application image (`docker image save`). Encrypt the backup set and
   record SHA-256 checksums.
2. **Build:** from a clean checkout of `33952fa…`, build target `production`,
   tag `cmms_s79244:release-33952fa-20261214`; run Composer/npm audits at that
   revision; confirm no dev dependencies and built Vite assets.
3. **Isolated rehearsal:** restore the deployment backup into a throwaway
   PostgreSQL container and run migrate → ownership normalisation → grants.
   Verify schema/constraint/trigger equality with the verified release, business
   counts, SP-001 `10.00`, and a local login/workflow smoke test.
4. **Stage runtime:** copy the release tree to a new staged directory; write an
   adapted Compose file with project name `cmms_s79244`, app port
   `127.0.0.1:8080`, immutable image tag, existing `pgdata` volume, existing
   database service and secrets supplied from the current protected store
   (reuse, do not rotate). Keep the old Compose/image untouched.
5. **Release window:** stop the app (database stays running), take the final
   pre-change backup, run migrate + ownership + grants against the real database,
   then start the release app.
6. **Verify:** health `/up`, login for each role, RBAC rejection, stock/WO smoke,
   schema/grants, counts and fingerprints; keep the tunnel disabled until 11C.
7. **Rollback:** application rollback = stop release app, restore previous
   Compose/image tag (database untouched). Database rollback = restore the
   pre-release dump into a fresh database/volume and repoint, only if a migration
   caused corruption. Never rely on a down-migration as the primary rollback.

**Why not merge the deployment repository:** its working tree is a partial older
feature branch with conflicting Compose architecture. An immutable image built
from the verified revision is reproducible, auditable and instantly reversible.

---

## 7. Production security gaps

| Item | Current state | Required action | Type | Priority |
|---|---|---|---|---|
| `APP_ENV=production` | Deployment yes; release `.env.example` local; dev local | Set in release env | Environment | Mandatory |
| `APP_DEBUG=false` | Deployment and acceptance false; dev true | Set false; never expose dev | Environment | Mandatory |
| `APP_URL` | Deployment `http://localhost` | Set the final `https://…s79244…` URL | Environment | Mandatory |
| Secure cookies | `SESSION_SECURE_COOKIE=false` | Enable after HTTPS | Environment | Mandatory |
| HttpOnly | Framework default true | Confirm and keep | Environment | Mandatory |
| SameSite | `lax` | Keep `lax` (same-site tunnel traffic) | Environment | Recommended |
| Trusted proxies | No trusted-proxy middleware/configuration | Add a restricted trusted-proxy list for the local tunnel/Docker boundary; never trust all public proxies | Small code change + env | Mandatory for correct HTTPS URLs |
| HTTPS URL/redirect | HTTP `APP_URL`; scheme depends on proxy headers | Trusted proxies + `APP_URL`; verify generated URLs and login redirects | Config/code | Mandatory |
| CSRF | Framework CSRF active | Keep enabled; verify token POST behind tunnel; never disable | None (verify) | Mandatory |
| Session isolation | Database sessions per environment; separate DBs | Keep separate; clear sessions on release if needed | Config/ops | Mandatory |
| Security headers | `nosniff`, `DENY`, referrer, permissions, CSP present | Keep; add HSTS only after HTTPS is verified | Code/edge | Recommended |
| CSP compatibility | Self-hosted assets; `unsafe-inline` for style/script | Keep; no third-party origins added | None | Recommended |
| HSTS | Absent | Add after HTTPS verification; avoid pre-HTTPS enablement | Code/edge | Optional hardening |
| Least privilege | `cmms_app` DML only; no DDL; no host DB port | Grant only the new table; keep no DDL | DB ops | Mandatory |
| DB network | Private Compose network, no published DB port | Keep private | None | Mandatory |
| Credentials / `APP_KEY` | Outside repo, modes 600/640 | Reuse in release; no rotation for alignment; protect tunnel token | Ops | Mandatory |
| Frontend assets | Dev target mounts assets volume | Production image builds assets with `npm ci` + `npm run build` | Build | Mandatory |
| Dependency audits | Accepted audits at `6d05b74…` only | Re-run Composer/npm audits at release build | Release gate | Mandatory |
| Log level | Deployment `debug` in production env | Set `info`/`error` | Environment | Mandatory |
| Plan validation display gap | Plan page does not render `$errors` (documented) | Not a release blocker; optional small UI fix with separate approval | Code (optional) | Optional |

No protocol downgrade, CSRF disablement or blanket `TRUSTED_PROXIES=*` is
acceptable to make the tunnel work.

---

## 8. Cloudflare and hostname readiness

- `cloudflared`: **not installed**; no tunnel/config/token present.
- Required hostname: authorised hostname containing `s79244`; lower-case.
  Acceptable: `s79244-cmms.<domain>` or a lecturer-managed
  `s79244.cmms.<institution-domain>`.
- Recommended architecture: one **named tunnel**, one published hostname routed
  to the deployment app only, origin `http://app:80` (or
  `http://127.0.0.1:8080` if cloudflared runs on the host). No other service is
  routed; dev/retry/acceptance remain unrouted.
- DNS: a CNAME for the chosen hostname to `<tunnel-id>.cfargotunnel.com`,
  created by `cloudflared tunnel route dns`; nameserver control by the domain
  owner.
- Installation: Pin the official Cloudflare `cloudflared` package/binary for
  Linux (WSL) or use the `cloudflare/cloudflared` container. Prefer a Docker
  Compose service on the project network for `restart: unless-stopped`, or a
  systemd service for a host binary.
- Start/stop: container `docker compose up -d cloudflared` / `stop`; host binary
  `systemctl --user start|stop cloudflared` (or foreground
  `cloudflared tunnel run <name>` for a supervised session).
- After Windows/WSL restart: Docker Desktop must start and the WSL distro must
  run; the tunnel container restarts with the engine. A host-binary service
  needs systemd enabled in WSL. Availability during marking must be checked, as
  the manual explicitly does not assume an always-on laptop.
- Lecturer authentication: existing Chief Engineer and Viewer demo accounts,
  credentials delivered through the approved private channel; no shared
  credentials in the repository or screenshots.
- Safe disable: stop the tunnel service/container, remove the DNS route, and
  later delete the tunnel in Cloudflare. This immediately removes public access
  while leaving the local app and data intact.
- Budget: RM20/year is unlikely to cover a `.com`/`.net` registration plus
  renewal. A **lecturer-managed subdomain is acceptable under the brief and
  costs nothing**; domain purchase and Cloudflare account actions require
  separate user approval. Availability and total renewal cost must be confirmed
  before any purchase. A random `trycloudflare.com` hostname is not acceptable.

---

## 9. Public exposure risks and minimum controls

| Risk | Assessment | Minimum control |
|---|---|---|
| Public login endpoint | Internet-facing credential endpoint | Login rate limit already 5 attempts/60 s per key; keep demo-only accounts; debug off |
| Demo credential distribution | Credentials could leak through repo/screenshots | Deliver privately; redact evidence; rotate demo passwords only if exposed |
| Inactive account | Seeded inactive user must stay blocked | Verified rejection; keep `is_active` check |
| Debug/error disclosure | Dev env leaks stack traces; deployment debug false | Never expose dev; release `APP_DEBUG=false`, log level info/error |
| Direct origin access | Ports bound to `127.0.0.1` only | Keep loopback binding; only tunnel reaches origin |
| Other environments | Dev/retry/acceptance on 8081–8083 | Never tunnel or publish them; keep private |
| PostgreSQL exposure | No host port published | Keep private network; no port mapping |
| Tunnel token | A leaked token can hijack the tunnel | Secret file mode 600 outside repo; rotate only if exposed |
| Host availability | WSL/laptop sleep stops the service | Keep host awake during marking; document restart; provide local fallback evidence per manual |
| Synthetic data | No real vessel/crew data | Continue synthetic-only rule; no real credentials in evidence |
| Abuse / cost | Public traffic and provider quota | Rate limiting, Cloudflare free tier, usage note |

Enterprise WAF, SSO or multi-region infrastructure is unnecessary for this
assignment.

---

## 10. Backup and rollback plan

Pre-release backup set (new, encrypted, outside the repository):

1. Deployment database: `pg_dump -Fc cmms`.
2. Roles/grants: `pg_dumpall --roles-only` or reviewed role SQL.
3. Migration state: copy of `migrations` rows and current schema signature.
4. Deployment source: `git bundle` or tar of HEAD **plus** all 14 working-tree
   entries and ignored operational config metadata (excluding secret values from
   plaintext).
5. Runtime config: `.env.app` and secret **metadata**, stored encrypted.
6. Current image: `docker image save` of `cmms_s79244-app`.
7. Compose file and staged directory.
8. Tunnel configuration/token after 11C (encrypted, mode 600).

Verification: restore the dump into an isolated empty PostgreSQL container,
compare counts/selected values and the 12-table operational fingerprint, then
destroy only the temporary container. Record checksums and restore result.

Rollback: application rollback restores the previous image/Compose and leaves
the database untouched; database rollback restores the pre-release dump into a
fresh database/volume and repoints the app. Both are rehearsed before the real
release. Historical unencrypted snapshots (nine, mode 600) should be encrypted
or moved offline **before public exposure**; this requires separate approval and
is not done here.

---

## 11. Operational preservation results

Read-only verification; all expected values matched.

| Item | Expected | Observed |
|---|---|---|
| Development complete / auth-excluded | `6cec5f8d…d33e5c` / `a3f0ca8e…78e3c453` | Match |
| Deployment complete / auth-excluded | `4256a40d…50678c` / `9b6fbe4d…9917ebb` | Match |
| Retry complete / auth-excluded | `060c612c…a756b5` / `8d589f7f…5eb989` | Match |
| Acceptance complete / auth-excluded | `7186ed3a…580270` / `6c8c5e27…c525175` | Match |
| DB IDs | `acc9da5575d2`, `7bbf69a56310`, `caa8c8a725e4`, `3bdedd2eafd6` | Match |
| Volumes | dev/deploy/retry/accept pgdata | Preserved |
| Runtime role | `cmms_app`, no superuser/DDL | Present on all four |
| SP-001 | `10.00` dev and deployment | Match |
| Deployment HEAD | `639af064…` | Match |
| 14-entry status hash | `1c43370c…` | Match |
| Failed installation | `cmms10c2-db-1` stopped | Exited (0) |
| Health | 8080–8083 `/up` 200 | Match |

Acceptance counts remain 24 audits, SP-001 `10.00`, SP10C3C2 `2.00`. No
browser workflow, mutation, rebuild or credential rotation was performed.

---

## 12. Credential containment

- No password, hash, `APP_KEY`, cookie, session, CSRF token, tunnel token or
  secret value was printed.
- Inspections used allowlisted metadata: key names, file modes, role/privilege
  names, counts and hashes.
- A secret scan of the new Phase 11A documentation is reported in the Phase 11A
  final report.
- Limitation: rotated/historical values are unavailable; containment is not
  forensic erasure. `.env.rot.tmp`, `.npmrc`, the SQLite file and the two
  in-repo dumps are ignored operational artifacts that should be reviewed before
  public exposure.

---

## 13. Genuine blockers and approved decisions

**Application blockers: none.** The Phase 11A readiness assessment is accepted;
public deployment remains pending.

Approved decisions recorded at the Phase 11A checkpoint:

1. Align the deployment with an **immutable production image built from a clean
   approved checkout**; use a staged release directory.
2. Preserve the older deployment repository and its **14 existing status
   entries** as rollback evidence; do **not** merge the obsolete partial Phase 6
   changes.
3. Preserve the original deployment database and volume; no reset, reseed or
   restore.
4. Treat the **one pending migration** as additive and subject it to an isolated
   rehearsal before any production application.
5. Protect the historical snapshots (encryption/offline storage) **before public
   exposure**, under separate approval.
6. Domain purchase and Cloudflare authorisation remain pending; **prefer an
   authorised lecturer-provided subdomain** if available.
7. Implement and verify the restricted **trusted-proxy configuration before any
   public tunnel routing**.
8. TC20 remains pending.
9. Phase 11B is split into four separately approved subphases: 11B.1 release
   preparation and protected pre-release backup; 11B.2 isolated migration,
   ownership and runtime-grant rehearsal; 11B.3 deployment application
   alignment; 11B.4 development runtime alignment.

Remaining user decisions: the Phase 11B.1 release/backup window; 11B.2 rehearsal
scope; 11B.3 production window; 11B.4 development rebuild window; hostname and
domain choice; Cloudflare account/tunnel/DNS authorisation; marking availability
and private credential delivery; separate historical-snapshot protection.

---

## 14. Recommendation

Proceed to **Phase 11B.1 only, after separate approval**: build the immutable
release image from `33952fa…` and create/verify the protected pre-release backup.
11B.2 rehearsal, 11B.3 deployment alignment and 11B.4 development alignment each
require their own approval and must not be bundled. Keep the tunnel off until
11C. TC20 remains pending 11E.

The Phase 11A documentation checkpoint was committed and pushed after this
assessment; no deployment action, commit or push occurred during Phase 11A
itself.
