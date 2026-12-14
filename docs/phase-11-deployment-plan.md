# Phase 11 — Deployment Plan

**Student ID:** S79244
**Plan date:** 14 December 2026
**Release candidate:** `33952fa4ae6fba842b5be6e3bf5721092e9e082e`
(documentation checkpoint; application revision `6d05b7485ed81e80ae18f1059f437295e223fcdd`)
**Status:** planning only. Phase 11A is accepted; no Phase 11B.1–11E action has
started. Each 11B subphase requires separate approval.

Governing requirements: Student Manual pp. 15–16 and TC20; Rubric C5; Phase 10
accepted evidence. See `docs/phase-11a-readiness-report.md` for the assessment.

---

## 1. Subphase map

| Subphase | Objective | Public exposure |
|---|---|---|
| 11B.1 | Release preparation and protected pre-release backup | No |
| 11B.2 | Isolated migration, ownership and runtime-grant rehearsal | No |
| 11B.3 | Deployment application alignment | No |
| 11B.4 | Development runtime alignment | No |
| 11C | Approved domain/subdomain, DNS and named Cloudflare Tunnel | Configured, not yet accepted |
| 11D | HTTPS, production security and second-device verification | Yes (verification window) |
| 11E | TC20 acceptance, deployment record and checkpoint | Yes (marking availability) |

---

## 2. Phase 11B — Release alignment (four separately approved subphases)

Phase 11B is deliberately split. **Each subphase requires its own explicit
approval and stop/report before the next starts.** No subphase may be bundled
with another.

### 2.1 Phase 11B.1 — Release preparation and protected pre-release backup

**Objective:** create the immutable production release artefact and a verified,
encrypted pre-release backup without touching any running environment.

**Prerequisites:** Phase 11A accepted; clean `33952fa…` checkout; Docker engine
healthy; protected encrypted backup store outside the repositories; no tunnel.

**Authorised changes**
- Build and tag `cmms_s79244:release-33952fa-20261214` (production target) from
  the clean checkout.
- Run Composer (complete/production) and npm production audits at that revision.
- Create the encrypted pre-release backup set: deployment `cmms` dump,
  `cmms_test` dump, roles/grants, migration state, deployment worktree including
  the 14 entries and untracked files, runtime-config metadata, current
  `cmms_s79244-app` image, Compose file, and SHA-256 checksums.
- Create, but do not start, the staged release directory and adapted Compose.

**Not authorised:** stopping/restarting services, migrations, grants, seeders,
production app replacement, source changes, credential rotation, deletion.

**Verification:** image exists with the expected tag and production contents (no
phpunit, built assets); audits recorded; every backup member present and
checksummed; encrypted backup readability confirmed without printing secrets;
baseline fingerprints/HEAD/status hash recorded.

**Stop conditions:** build failure, audit regression, missing backup member,
checksum/encryption verification failure, or baseline drift.

**Rollback:** delete only the new image tag/staged directory after reporting;
existing backups, images and environments are untouched.

**User approval:** build and backup window; backup storage location.

### 2.2 Phase 11B.2 — Isolated migration, ownership and runtime-grant rehearsal

**Objective:** prove the single pending migration, ownership normalisation and
runtime grants on a restored copy of the deployment database, with no effect on
any operational database.

**Prerequisites:** 11B.1 accepted; backup restore verified; isolated Docker
project/network/volume available; no tunnel.

**Authorised changes**
- Start a throwaway PostgreSQL container and restore the deployment dump into it.
- Run `artisan migrate --force` as `cmms_migrator` against the copy.
- Normalise `stock_movement_requests` ownership to `cmms_owner`.
- Re-run `provision-runtime-grants.sh` against the copy.
- Run a local app smoke test against the copy.

**Not authorised:** any operational database, deploy app, dev/retry/acceptance
environment, or public exposure.

**Verification:** exactly one migration applied; schema/columns/constraints/
indexes/triggers match the release; new table owned by `cmms_owner`; `cmms_app`
has `SELECT/INSERT/UPDATE` on it and no DDL; business counts unchanged; SP-001
`10.00`; login and stock/work-order smoke pass.

**Stop conditions:** any migration/ownership/grant error, schema drift, count or
SP-001 change, or smoke failure.

**Rollback:** destroy the throwaway container/volume after evidence capture; no
operational rollback needed.

**User approval:** permission to run the isolated rehearsal and to create/destroy
its temporary resources.

### 2.3 Phase 11B.3 — Deployment application alignment

**Objective:** replace only the deployment app at port 8080 with the immutable
release image and apply the rehearsed migration to the real database, preserving
data, volume, secrets and rollback capability.

**Prerequisites:** 11B.1 and 11B.2 accepted; approved release window; final
pre-change backup; tunnel still absent.

**Authorised changes**
- Stop the deployment `app` service (database stays running).
- Take the final pre-change backup and record migration state.
- Run migrate → ownership → grants on the real deployment database.
- Start the release app from the staged directory/adapted Compose, reusing the
  existing `pgdata` volume, database service, project name and secrets.
- Keep the old image, Compose and 14-entry worktree intact.

**Not authorised:** merging the deployment repo, deleting the old runtime,
database reset/seed/restore, credential rotation, tunnel/DNS, source changes,
or any other environment.

**Verification:** migration batch advanced by exactly one; grants and ownership
correct; counts/SP-001 unchanged; `/up` 200; four role logins; RBAC rejection;
stock/work-order smoke; no 500s; debug off. Record the new post-release
fingerprint only after acceptance.

**Stop conditions:** migration/grant failure, data drift, health/login/RBAC
failure, missing rollback artefacts, or any secret exposure.

**Rollback:** stop release app → restore previous image tag and Compose
(application rollback). Only if the migration corrupts data, restore the
pre-release dump into a fresh database/volume and repoint. `migrate:rollback` is
not the primary rollback.

**User approval:** production release window; permission to stop/recreate the
deployment app and to run the real migration/grants.

### 2.4 Phase 11B.4 — Development runtime alignment

**Objective:** align the private development runtime at port 8081 with the
release dependencies and built assets, without changing its database or
exposing it.

**Prerequisites:** 11B.3 accepted (or explicit approval to run independently);
development fingerprints recorded; dev database backed up if any runtime action
could touch it.

**Authorised changes**
- Rebuild the development app image from `33952fa…` with the verified lockfile.
- Refresh only the development `vendor`/`assets` runtime volumes as required.
- Recreate only the development `app` service; keep the dev database, volume and
  port `127.0.0.1:8081`.

**Not authorised:** public routing, changes to the dev database, credential
rotation, source/test edits, dependency upgrades, or touching deploy/retry/
acceptance.

**Verification:** dev `/up` 200; Laravel/framework version matches the lockfile;
dev fingerprints unchanged; SP-001 `10.00`; stock request ledger count unchanged;
login and a local smoke workflow pass.

**Stop conditions:** dev fingerprint drift, dependency mismatch, health failure,
or accidental exposure.

**Rollback:** restore the previous dev image tag and volume state; the dev
database remains untouched.

**User approval:** development rebuild window; permission to recreate the dev app
service and refresh vendor/assets volumes.

---

## 3. Phase 11C — Domain, DNS and Cloudflare Tunnel

**Objective:** establish an approved hostname containing `s79244` and a named
Cloudflare Tunnel routing only to the deployment app.

**Prerequisites**
- 11B.1–11B.3 accepted and the deployment app healthy locally.
- Hostname decision: lecturer-managed subdomain (recommended, no cost) or
  user-approved domain purchase within RM20/year.
- Cloudflare account/zone access authorised by the zone owner.
- Host availability plan for marking.

**Authorised changes**
- Install pinned `cloudflared` (host package or container).
- Create one named tunnel; store its token in a mode-600 secret outside the repo.
- Create the DNS route for the approved hostname.
- Start the tunnel with `restart: unless-stopped` (container) or a systemd
  service.

**Not authorised:** purchasing without approval; requesting broad institutional
access; routing dev/retry/acceptance; publishing PostgreSQL; using a random
`trycloudflare.com` hostname; changing application code.

**Verification**
- `cloudflared tunnel list` shows the named tunnel; connector healthy.
- DNS CNAME resolves to the tunnel; origin check returns the app `/up`.
- Only one hostname is routed; other environments remain unreachable.
- Token file mode 600 and absent from Git and screenshots.

**Stop conditions**
- DNS/zone ownership unclear; token exposure; tunnel routes more than the
  deployment app; origin unreachable; cost exceeds approval.

**Rollback:** stop the tunnel, remove the DNS route, delete the tunnel if
required; the local app remains unaffected.

**User approvals:** hostname choice; domain purchase (if any); Cloudflare
authentication; tunnel creation and DNS route; availability commitment.

---

## 4. Phase 11D — HTTPS, production security and second-device verification

**Objective:** make HTTPS correct end-to-end and harden the release without
weakening controls.

**Prerequisites**
- 11C accepted; valid HTTPS hostname.
- Approval for the small trusted-proxy code change.
- Final production environment values agreed.

**Authorised changes**
- Add a restricted trusted-proxy configuration (the tunnel/Docker boundary only)
  in `bootstrap/app.php`; never trust all proxies.
- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<hostname>`,
  `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`,
  `SESSION_SAME_SITE=lax`, log level `info`/`error`.
- Rebuild the immutable image with the code change; restart only the deployment
  app.
- After HTTPS is confirmed, add HSTS (application middleware or Cloudflare edge).
- Keep CSRF enabled and CSP unchanged (self-hosted assets).

**Verification**
- HTTPS certificate valid; HTTP redirects to HTTPS where applicable.
- Login sets `Secure`, `HttpOnly`, `SameSite=Lax` cookies; no session leakage.
- Generated URLs and redirects use `https://<hostname>`.
- CSRF tokenless POST returns 419; valid POST succeeds.
- Headers present: `nosniff`, frame deny, referrer policy, permissions policy,
  CSP; HSTS after verification.
- Role checks: Viewer read-only, Technician assigned-only, Chief privileged;
  inactive account rejected.
- No debug output or stack traces; logs do not contain credentials.
- DB remains private; `cmms_app` least privilege; dependency audits recorded.
- Verify from a second device/network (may complete in 11E).

**Stop conditions**
- Insecure cookies, wrong scheme, CSRF bypass, proxy over-trust, header
  regression, 500s, auth/RBAC failure, certificate error, or any secret
  disclosure.

**Rollback:** revert environment values and image tag; recreate the previous app.
Tunnel can be stopped independently.

**User approvals:** trusted-proxy code change; production env values; HSTS
timing; second-device test window.

---

## 5. Phase 11E — TC20 acceptance and deployment checkpoint

**Objective:** demonstrate TC20 and record the public release without further
code changes.

**Prerequisites**
- 11D accepted; host online for the marking window.
- Lecturer credentials delivery channel agreed.

**Authorised changes**
- Documentation and deployment record only.
- Optional demo session cleanup (no data reset).

**TC20 verification (from a second device/network)**
1. Open `https://<hostname>` over HTTPS; certificate valid; intended release
   identified by final commit/date.
2. Log in as Chief Engineer; perform one permitted action.
3. Attempt one rejected action (e.g. Viewer mutation or Technician close);
   confirm denial and no database change.
4. Capture redacted screenshots showing URL, role and result.
5. Record public URL, commit `33952fa…`, deployment date and any provider
   outage; confirm the local origin health independently.

**Stop conditions**
- HTTPS/login/role failure; evidence would expose credentials; host unavailable
  for the agreed marking period; release revision mismatch.

**Rollback:** disable the tunnel and restore the previous image if required;
database restore only for confirmed data corruption.

**User approvals:** final marking availability; credential delivery; publication
of the deployment record.

---

## 6. Cross-phase controls

- Only the deployment app (8080) may be routed; dev (8081), retry (8082) and
  acceptance (8083) stay loopback-only.
- PostgreSQL stays on the private Compose network with no host port.
- Credentials and `APP_KEY` stay outside Git; tunnel token is separate, mode 600.
- No `git reset --hard`, `git clean`, force checkout or destructive merge in the
  deployment repository.
- Every subphase starts with a preservation check and stops on unexplained drift.
- No full regression/clean-install repetition; targeted smoke checks only.
- Backups are encrypted, checksummed and restore-verified before being relied on.
- Historical unencrypted snapshots are encrypted or moved offline before public
  exposure, under separate approval.
