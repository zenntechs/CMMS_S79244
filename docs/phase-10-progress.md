# Phase 10 — Progress

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10 — Environment security and release readiness
**Approved parent checkpoint:** `bfce812c2ff2dc0c3f651bfeb498cf7a28a81b65`
**Status:** Phase 10A.1, 10A.2A and 10A.2B.1 complete. Phase 10A.2B.2 complete
pending review. Phases 10A.2C, 10A.2D, 10B, 10C, 10D and 11 have not started.

## Milestones

- 10A.1 — Read-only environment security preflight and remediation planning — **complete**.
- 10A.2A — Dependency security remediation in development — **complete and accepted** (commit `3a0fdd6`).
- 10A.2B — Secure backups, file permissions and credential rotation — **in progress**.
  - 10A.2B.1 — Secure recovery preparation and file permissions — **complete and accepted** (commit `6d2f86a`).
  - 10A.2B.2 — Credential rotation, account rehashing and snapshot redaction — **complete (pending checkpoint)**.
- 10A.2C — PostgreSQL least-privilege and configuration reconciliation — **not started**.
- 10A.2D — Session isolation, CSP assessment and security closeout — **not started**.
- 10B — Backup and restoration verification — **not started**.
- 10C — Clean-install verification — **not started**.
- 10D — Final acceptance and release preparation — **not started**.
- 11 — Public HTTPS deployment — **not started**.

## Phase 10A.1 sanitized findings

- Development and deployment are separate Compose projects, networks, volumes,
  databases and source mounts. PostgreSQL publishes no host port; both web ports
  bind to `127.0.0.1`.
- The development live database password equals the placeholder tracked in
  `.env.example`. Deployment live credentials differ, but the running deployment
  DB container was created from the development Compose file and its init variable
  differs from the live role.
- Current environment secrets are duplicated in recovery snapshots with `0644`
  permissions; several database dumps are also `0644`.
- The application PostgreSQL role is a superuser, database/table owner with
  `CREATEDB`, `CREATEROLE` and `BYPASSRLS`.
- Development and deployment share the session cookie name
  `shipyard-cmms-session`; cookies are not port-scoped.
- The deployment source is older, lacks the current security-header middleware and
  has more dependency advisories. It remains read-only until the approved release
  process.
- CSP uses `unsafe-inline` for scripts and styles in development; the deployment
  has no CSP header at all.
- No real secret was found in Git history; only `.env.example` has ever been
  tracked. The tracked DB placeholder nevertheless matches the development live
  credential.
- Operational fingerprints, migration count, synthetic audit record, `SP-001`
  ledger value, append-only triggers and deployment working-tree state matched the
  expected baseline.

No credential value is recorded in this document.

## Phase 10A.2A result

The Laravel numeric-validation advisory `CVE-2026-142610` / `PKSA-7567-ypy7-f3yn`
was confirmed against `laravel/framework` v13.43.0. A targeted update to v13.44.1
resolved it with no other package changes. `composer.json`, application source,
security middleware, configuration, sessions, CSP and operational data were not
changed. Full regression remains **306 passed / 1425 assertions**.

See `docs/phase-10a-2a-completion-report.md`.

## Phase 10A.2B.1 result

Dependencies were cleanly reinstalled from the unchanged lockfile using trusted
Ubuntu-packaged Composer 2.9.5; Laravel remained v13.44.1 and full regression stayed
at **306 passed / 1425 assertions**. Custom-format `pg_dump` backups of both
operational databases, role/ACL metadata and environment/Compose copies were stored
in `recovery-snapshots/phase-10a-2b-20261205-143029/` at `0600` inside `0700`
directories, checksummed, and independently restored into an isolated
`postgres:18-alpine` container with exact fingerprint matches and zero restore
errors. These restores prove database-level recovery, not cluster-level role recovery
or full disaster recovery. File-permission remediation is **complete**, with one
justified exception: live `.env` files are `0640` with group `www-data` because
Apache workers must read them; all other confirmed sensitive files are owner-only.
No credential, role, grant, APP_KEY or operational record changed.
See `docs/phase-10a-2b-1-completion-report.md`.

## Phase 10A.2B.2 result

Both database role passwords, both seed values and all ten demonstration-account
passwords were rotated; sessions and remember tokens were invalidated; the three
literal historical values in the Phase 5A report were redacted after confirming
they no longer authenticate. Only `users.password`, `users.remember_token`,
`users.updated_at` and `sessions` changed. Complete fingerprints changed as
expected while the authentication-excluded fingerprints stayed identical. APP_KEY
was not changed and remains a blocker. See
`docs/phase-10a-2b-2-completion-report.md`.

## Carried-forward blockers

- APP_KEY rotation, after inspecting all framework encryption/cookie/signed-URL
  dependencies; the exposed historical keys remain valid until then.
- Encryption of permission-restricted plaintext backups; the redacted historical
  value still exists in earlier Git commits.
- PostgreSQL `pg_hba` `trust` rules (explicit production blocker): rotation is done
  but enforced password authentication and password-authenticated rejection are
  unverified until 10A.2C; also application superuser and ownership risks.
- Deployment Compose initialization-mount drift and live-role/init reconciliation.
- Distinct session cookies and final session configuration (10A.2D).
- Older deployment source and its dependency advisories.
- HTTPS, Secure cookies, HSTS and trusted proxies.
- CSP hardening assessment.
- Clean-install `public/build` ownership.
- Final backup, restore and clean-install verification.

Phase 10A.2B.2 awaits review and explicit checkpoint approval.
