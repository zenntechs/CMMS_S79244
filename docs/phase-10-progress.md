# Phase 10 — Progress

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10 — Environment security and release readiness
**Approved parent checkpoint:** `bfce812c2ff2dc0c3f651bfeb498cf7a28a81b65`
**Status:** Phase 10A is functionally complete through 10A.2D, pending the final
10A.2D Git checkpoint. Encrypted-backup execution is deferred to Phase 10B.

## Milestones

- 10A.1 — Read-only environment security preflight and remediation planning — **complete**.
- 10A.2A — Dependency security remediation in development — **complete and accepted** (commit `3a0fdd6`).
- 10A.2B — Secure backups, file permissions and credential rotation — **complete**.
  - 10A.2B.1 — Secure recovery preparation and file permissions — **complete and accepted** (commit `6d2f86a`).
  - 10A.2B.2 — Credential rotation, account rehashing and snapshot redaction — **complete and accepted**.
- 10A.2C — PostgreSQL least-privilege and configuration reconciliation — **complete**.
  - 10A.2C.2 — Least-privilege roles and authentication — **complete**.
  - 10A.2C.3 — Reproducible provisioning and deployment reconciliation — **complete and accepted** (commit `27ff789`).
- 10A.2D — Session isolation, APP_KEY rotation, security closeout — **complete, pending checkpoint**.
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

## Phase 10A.2C.2 result

Development and deployment now connect as the unprivileged `cmms_app` role.
Object ownership moved to `cmms_owner`; `cmms_migrator` is the only owner member;
`cmms_app` has no memberships and cannot create, own, truncate or delegate
objects. `pg_hba`/`pg_ident` use peer-mapped break-glass `cmms` for the `postgres`
OS identity and SCRAM for everything else, with zero `trust` rules and zero parse
errors in both environments. The deployment cutover used an approved, untracked
`compose.override.yaml` and protected secret file, preserving tracked Compose,
`HEAD`, the status hash and all ten working-tree entries. Only application
containers were recreated.

All four accepted fingerprints are exact, operational counts and triggers are
preserved, the suite passes **306 tests / 1425 assertions** against `cmms_test`
only, `composer audit --locked` and `npm audit` are clean, and both `/up`
endpoints return 200. Two sensitive-output incidents exposed currently valid
development demo passwords and five protected database runtime/migrator/test
secrets. The authorised targeted rotation of exactly those ten credentials is
complete: all previous values are rejected, all replacements verified, sessions
and remember tokens for the five development demonstration accounts cleared, and
the suite still passes **306 tests / 1425 assertions**. The development complete
fingerprint is now
`0b69ea03712fc521ac054b85559069dafd6f99b6900a6a5d2744c66bfbbcabcb`; both
authentication-excluded fingerprints are unchanged. See
`docs/phase-10a-2c-2-completion-report.md`.

## Phase 10A.2C.3 result

The PostgreSQL least-privilege architecture is now persistent and reproducible.
Canonical `docker/postgres` scripts and `pg_hba`/`pg_ident` templates in the
development source create the owner, migrator, runtime and test roles, ownership,
approved grants and authentication rules on an empty volume; existing-volume
startup performs no password reset, ownership change, grant change, migration or
seeding. Development Compose now declares `name: cmms_s79244-dev`, separates
administrator/init credentials from `.env.app`, mounts only the canonical init
script, and passes app/migrator/test secrets to the database only. Deployment
`compose.yaml` was permanently updated with `name: cmms_s79244`, `.env.app`
runtime separation, `POSTGRES_ADMIN_USER`/`POSTGRES_PASSWORD_FILE`, the correct
deployment init mount and no test provisioning; the temporary
`compose.override.yaml` and its `.git/info/exclude` line were removed after
verification. Deployment `HEAD` remains
`639af0647b3430c3c606f6941f37d3cbcba85600`; its status hash moved from
`7003c1de…98a3` to
`1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18`, with
the original ten working-tree entries preserved and four authorised additions.

The deployment database container was recreated (`ab0f0b455a2f` →
`7bbf69a56310`) against the exact existing volume `cmms_s79244_pgdata`; the
development volume and container are unchanged. Fresh initialisation in
disposable resources reproduced both development fingerprints exactly; the
deployment dump restored in isolation with exact fingerprints and 24/24 owned
objects. Both environments use `cmms_app`, deny root peer access, have zero
`trust` rules and zero parse errors, and preserve role, membership, ownership
and ACL state. All four accepted fingerprints match, operational counts,
`SP-001`, triggers and constraints are preserved, all four containers are
healthy, both `/up` endpoints return 200, and the full suite passes **306 tests /
1425 assertions** against `cmms_test` only. See
`docs/phase-10a-2c-3-completion-report.md`.

## Phase 10A.2D result

APP_KEY dependency confirmation found no encrypted casts, `Crypt` usage, signed
URLs or encrypted queued/session payloads, so independent `base64:` keys were
generated for both environments and written only to protected runtime env files.
`APP_PREVIOUS_KEYS` remains unset, previous keys are inactive, and only
application containers were recreated. Session cookies are now
`cmms_s79244_dev_session` and `cmms_s79244_session`, with `HttpOnly`,
`SameSite=Lax`, host-only scope and `Secure` disabled for local HTTP.
Session regeneration, logout invalidation, CSRF rejection, inactive-account
denial, role restrictions and cross-environment isolation all passed.

A second credential-exposure incident occurred during demonstration-password
verification because Tinker echoed prepared source containing the ten demo
passwords. Exactly those ten passwords were rotated with a reviewed file-fed
script; old values are rejected 5/5 per environment, replacements match 5/5,
sessions and remember tokens were invalidated, and account metadata and
privileges were preserved. The protected demo-login files were updated in place.
The complete fingerprints are now
`6cec5f8dcd6e32c78ce73affb4651d3bbacdfa46fd85b5406c7b530f35d33e5c`
(development) and
`4256a40dc27d1f5683e9160f38edc69a85b39cc50c783771a34de9d150f0678c`
(deployment); both authentication-excluded fingerprints remain exact. The suite
passes **306 tests / 1425 assertions**, `composer audit --locked` and
`npm audit --omit=dev` are clean, and all four containers and both `/up`
endpoints are healthy. Encrypted-backup execution remains pending for Phase 10B.
See `docs/phase-10a-2d-completion-report.md` and
`docs/phase-10a-completion-report.md`.

## Carried-forward blockers

- Execute and verify the user-assisted GPG encrypted-backup workflow, then accept
  removal of plaintext copies (Phase 10B).
- Final clean-install and acceptance tasks (Phase 10C/10D).
- Production HTTPS, Secure cookies, trusted proxies, HSTS and CSP tightening
  (Phase 11).
- Replace the older deployment source with the accepted development release and
  remediate its dependency advisories (Phase 11).
- Decide the future of the pre-existing deployment `cmms_test` database under a
  separately approved operational change.

Phase 10A.2D is complete and awaits Git checkpoint approval. No commit or push
was made in either repository.
