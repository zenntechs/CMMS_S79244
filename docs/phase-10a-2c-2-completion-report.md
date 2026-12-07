# Phase 10A.2C.2 — PostgreSQL Authentication Hardening and Least-Privilege Roles

Date: 6 December 2026
Checkpoint: `8018f66c266047fd7f818654de85473ac3757e03`
Status: **Implementation and targeted remediation complete; ready for final acceptance and Git checkpoint approval** (see section 21).

## 1. Verdict

Development and deployment now both run the Laravel application as the
unprivileged `cmms_app` role. PostgreSQL authentication no longer relies on
`trust`, object ownership is separated from runtime access, the application
cannot create objects or roles, and the append-only and meter triggers remain
active. Operational data and deployment tracked source are unchanged.

Two sensitive-output incidents occurred during this phase: development demo
passwords and then the protected database runtime/migrator/test secrets were
printed into tool output. Both sets are currently valid. Final acceptance is
therefore withheld until the narrowly targeted rotation described in section 21
is approved and completed. No rotation was performed silently.

## 2. Scope and authorisation

Approved scope covered development then deployment, preserving operational data,
recovery artefacts, the accepted preflight report and deployment source. The
approved deployment cutover option was a narrowly scoped, untracked Compose
override plus protected runtime configuration, preserving deployment `HEAD`, the
status hash and all ten existing working-tree entries.

No business logic, migrations, seeders, `APP_KEY`, demo passwords or tracked
deployment source were changed. No commit or push was performed.

## 3. Recovery artefacts and rollback readiness

Recovery material is under
`recovery-snapshots/phase-10a-2c-2-20261205-075659/` in `0700` directories with
`0600` files and checksums. It includes fresh dumps, role/ACL/ownership, `pg_hba`,
`pg_ident`, settings and environment/Compose copies for both environments.

Additional pre-change copies were taken before the development Compose/env
cutover and before the deployment `pg_hba` and runtime cutover. Both dumps were
restored independently with zero errors before any live change. Rollback is
possible by restoring the copied configuration, recreating only the application
service, and restoring database roles/grants from the saved artefacts; the `cmms`
administrator retains the authority to reverse ownership and grants.

## 4. Target role model

| Role | Attributes | Purpose |
|---|---|---|
| `cmms` | Login, superuser, break-glass administrator | Administrative recovery only |
| `cmms_owner` | NOLOGIN, no special attributes | Owns database, schema and objects |
| `cmms_migrator` | Login, member of `cmms_owner` | Deployment-time migrations |
| `cmms_app` | Login, no memberships, no special attributes | Application runtime |
| `cmms_test_owner` | NOLOGIN | Owns test database objects |
| `cmms_test` | Login, member of `cmms_test_owner` | Isolated test suite |

`cmms_app` has no `SUPERUSER`, `CREATEDB`, `CREATEROLE`, `REPLICATION` or
`BYPASSRLS`. It owns no public object and has no role memberships on either
environment. `PUBLIC` connect/temporary privileges were revoked on the
operational and test databases.

## 5. Development ownership and grants

The `cmms` database, `public` schema and all public objects are owned by
`cmms_owner`; zero objects remain owned by the runtime role or the administrator.
`cmms_app` received 31 table grants and `USAGE` on the two bigserial sequences
(`audit_events_id_seq`, `plan_baseline_history_id_seq`), plus schema `USAGE` and
database `CONNECT` only.

`users` is read-only for application management, so runtime `UPDATE` is limited
to `remember_token` and `updated_at`. `sessions` has full row DML. Operational
tables have only the `SELECT`/`INSERT`/`UPDATE` combinations the application
uses. No runtime privileges exist on `migrations`, `cache`, `cache_locks`,
`jobs`, `job_batches`, `failed_jobs` or `password_reset_tokens`.

## 6. Development authentication rules

Effective development `pg_hba` has eight rules, zero parse errors and no `trust`:

- Local socket for role `cmms` uses `peer` through `admin_map`.
- All other local connections use `scram-sha-256`.
- Loopback IPv4/IPv6, replication and all remaining TCP connections use
  `scram-sha-256`.

`pg_ident` maps the `postgres` OS identity to role `cmms` only. Administrative
recovery through `docker exec -u postgres psql -U cmms` works; a root OS peer
connection is rejected.

## 7. Development `pg_hba` incidents and repair

While writing the development `pg_hba`, a heredoc piped through `docker exec`
without `-i` truncated the file to zero bytes. The file was restored from the
prepared content through `docker cp`, then `chown postgres:postgres` and
`chmod 600` were applied before reload. The corrected configuration reports zero
parse errors and the application remained healthy.

A second correction widened the peer rule from database `cmms` to all databases
for role `cmms`, still restricted to the `postgres` OS identity, so that
administrative maintenance on `postgres` and isolated scratch databases does not
fall through to password authentication. Root peer access remains denied.

## 8. Development configuration separation

The development Compose project is `/home/zensworth/laravel/dev-CMMS_S79244`.
Its `.env` holds only database-initialisation administrator variables and
database names, while `.env.app` holds the full application environment with
`DB_USERNAME=cmms_app`. The mounted source `.env` also contains only the runtime
credentials.

The application service uses `env_file: .env.app`; the database service uses
`POSTGRES_ADMIN_USER`/`POSTGRES_ADMIN_PASSWORD` and its healthcheck uses the
administrator identity. Only the application container was recreated. The
database container ID stayed `acc9da5575d2`; the application changed from
`2c90cf3b0830` to `2232af3bf6d0`. Effective Laravel identity is
`cmms_app|cmms_app|cmms`, and `cmms_app` is not a superuser.

One recreation during the later credential remediation briefly used the wrong
Compose project name. It created an empty `dev-cmms_s79244` project with a
network and five volumes but no running container (the image name did not
exist). Those resources belonged to no existing environment and contained no
data. They were removed immediately, before the real app was recreated with the
correct `cmms_s79244-dev` project. The operational dev volumes, dev containers
and database were untouched throughout.

## 9. Development runtime privilege verification

An isolated scratch database `cmms_runtime_verify` was created from the verified
dump, assigned to `cmms_owner`, and given the same 31 table grants, two sequence
grants and five triggers. It restored with zero errors and representative rows
`migrations=17`, `audit_events=6`, `SP-001=10.00`.

A secret-free PDO harness exercised the runtime role: identity, user reads and
narrow user updates, session CRUD, asset/plan/work-order creation and updates,
meter readings with the no-decrease trigger, spare item/movement operations,
stock-request idempotency, baseline history and audit inserts, plus reporting
joins. All 22 positive checks passed.

Twenty-three prohibited operations and three `SET ROLE` escalations were denied:
role/table/schema creation, trigger disabling, ownership changes, truncation and
mutation of append-only tables, meter/work-order/spare-movement writes outside
the grant set, reading infrastructure tables, foreign sequence use, temporary
tables and broad user updates. A twenty-fourth attempt, privilege delegation via
`GRANT`, is the PostgreSQL no-op analysed in section 10. The scratch database was
dropped and no database or container residue remains.

## 10. GRANT no-op verification

`GRANT SELECT ON public.users TO ...` executed by `cmms_app` returns `GRANT` with
`WARNING: no privileges were granted`. This is PostgreSQL no-op behaviour, not a
privilege escalation. Effective inspection showed:

- The `users` ACL hash was unchanged before and after.
- The target role received no `SELECT` privilege.
- `cmms_app` has no `SELECT ... WITH GRANT OPTION` on `users`.
- The runtime role therefore cannot delegate privileges or escalate authority.

The same result was reproduced on deployment against the existing
`cmms_migrator` role, which still has no `SELECT` afterwards.

## 11. Test database isolation and regression

The test process receives `cmms_test`/`cmms_test_owner` credentials only through
a per-process `docker exec --env-file`; no test password is stored in tracked
files or in the application container environment. `cmms_test` can connect to
`cmms_test` and is denied on `cmms`. `cmms_app` is denied on `cmms_test` in both
environments.

The full suite was rerun after the deployment cutover against `cmms_test` only:
**306 tests, 1425 assertions, all passing**. No test touched the operational
databases.

## 12. Deployment ownership and grants

Deployment mirrors the development model within its older schema: the `cmms`
database, `public` schema and all 24 public objects are owned by `cmms_owner`.
`cmms_app` has 28 table grants and two sequence grants, because deployment
predates `stock_movement_requests`. `users` again has only `SELECT` plus column
`UPDATE` on `remember_token` and `updated_at`. Append-only objects remain
protected by their five enabled triggers.

## 13. Deployment authentication hardening

Deployment `pg_hba` and `pg_ident` now match the development policy: peer-mapped
`cmms` on the local socket for the `postgres` OS identity, SCRAM for all other
local, loopback, replication and TCP connections, and zero parse errors. The
prior six `trust` rules were removed. Administrative peer recovery works and root
peer access is denied. The deployment application continues to connect over TCP
using password authentication.

## 14. Deployment runtime cutover

The tracked deployment `compose.yaml` was **not** edited. An untracked
`compose.override.yaml` now:

- Replaces the database service environment so `POSTGRES_USER` remains `cmms` and
  the password is supplied through `POSTGRES_PASSWORD_FILE` from a protected
  `0600` host secret.
- Keeps the database healthcheck unchanged.

`compose.override.yaml` is excluded only through `.git/info/exclude`; the
deployment status hash remains
`7003c1dec26f058109330b327f0aa73b6889d2a9a98eac4a0a69c8811c7e98a3` with all
ten entries. `compose.yaml` is byte-identical to its pre-change copy.

The deployment `.env` was updated to the restricted runtime credentials
(`DB_USERNAME=cmms_app`) and now contains no administrator password. A separate
`.env.app` was not needed: the deployment `.env` is already the application env
file and now holds runtime credentials only. The protected administrator password
remains outside the application tree (`0600`) and is mounted only into the
database service. The merged Compose configuration was
validated without printing values: the application environment contains
`cmms_app`, the runtime password, 54 keys, zero administrator-password
occurrences and no administrator-prefixed keys; the database service has
`POSTGRES_USER=cmms`, no `POSTGRES_PASSWORD`, and the password-file secret.

Canonical future application recreation:

```bash
cd /home/zensworth/laravel/CMMS_S79244
docker compose up -d --no-deps --no-build app
```

Only the application container was recreated. Its ID changed from
`4f0ad94c5955` to `3ddddf714340`; the database container ID stayed
`ab0f0b455a2f` and no volume was removed.

## 15. Deployment merged-configuration proof

The canonical deployment Compose invocation loads the override automatically.
The merged configuration was inspected structurally, not dumped: the application
`DB_USERNAME` is `cmms_app`, its `DB_PASSWORD` matches the runtime secret, no
administrator value or administrator-prefixed key appears anywhere in the
application environment, the database service has no plaintext
`POSTGRES_PASSWORD`, and the secret resolves to the protected host file. The
mounted source `.env` inside the application contains `DB_USERNAME=cmms_app` and
does not contain the administrator password. No configuration cache exists.

## 16. Deployment runtime verification

Effective Laravel identity is `cmms_app|cmms_app|cmms` with `rolsuper=false`.
The correct runtime password is accepted; an incorrect password and a missing
password are rejected; the runtime role cannot connect to `cmms_test`.
Administrative peer recovery as `cmms` still works.

A transactional harness confirmed runtime positive operations (session CRUD,
narrow user update and reporting reads) and denied 18 prohibited operations
including role/table/schema creation, trigger disabling, ownership changes,
append-only mutation, infrastructure-table reads, foreign sequence use and
`SET ROLE` escalation. The transaction was rolled back; no operational row
changed.

Residual note: because the database container was deliberately not recreated, its
original container environment still contains the pre-cutover initialisation
password. It is not mounted into or reachable from the application container and
is scheduled for reconciliation with the permanent Compose change in Phase
10A.2C.3.

## 17. Demonstration login/logout and session handling

Deployment `chief@cmms.test` logged in successfully (302 to the dashboard, HTTP
200 dashboard), and logout returned 302 to `/login`. The authenticated session
was removed. Three unauthenticated guest sessions with null `user_id` remain;
session rows are outside every fingerprint definition. Credentials were read
from the protected file and never printed. Deployment demo passwords were not
changed; the development demonstration passwords were rotated only under the
authorised remediation in section 21.

## 18. Operational data fingerprints and integrity

Deployment is byte-identical to its pre-change state. Development's complete
fingerprint changed only because the intentionally rotated demonstration
passwords also advanced those five rows' `updated_at`; both are included in the
complete definition and excluded from the authentication-excluded definition.

| Fingerprint | Value |
|---|---|
| Development complete (after rotation) | `0b69ea03712fc521ac054b85559069dafd6f99b6900a6a5d2744c66bfbbcabcb` |
| Development complete (previous) | `d455b2f6e1bd1d8b86a6b9e29fb772f9b67c3dcf079bac0b7ff4f5c34fc3acea` |
| Development auth-excluded | `a3f0ca8e59c5e988822dfbdf4c4c5a61f7938b1b8a4be81ccc15041a78e3c453` |
| Deployment complete | `d0bf85e3948bb6323dce244c458208ce313d32811c94a29520acd16b778ecef1` |
| Deployment auth-excluded | `9b6fbe4d50ab7f30fbebf3535736b23b048a3e9dde44c72379fc4e7aa9917ebb` |

Development: 17 migrations, zero `stock_movement_requests`, six audit rows, audit
record 6 present exactly once, `SP-001` 10.00. Deployment: 16 migrations, five
audit rows, zero synthetic audits, `SP-001` 10.00. Append-only and meter triggers
are 5/5 enabled in both databases. All constraints are valid (development
23 check / 22 foreign-key / 107 not-null / 20 primary-key / 8 unique; deployment
22 / 18 / 100 / 19 / 7; invalid constraints zero in both).

## 19. Deployment source preservation

Deployment `HEAD` remains `639af0647b3430c3c606f6941f37d3cbcba85600`. The status
hash remains
`7003c1dec26f058109330b327f0aa73b6889d2a9a98eac4a0a69c8811c7e98a3` with the
same ten entries. No tracked deployment file changed. `compose.yaml` is unchanged
(`957f18d27fde4d6235ce31cd9913d0cc577200d185674b5167e8a93a11dc4173`).
Development remains at `8018f66c266047fd7f818654de85473ac3757e03` with only the
accepted preflight report untracked.

## 20. Dependency and health audits

`composer audit --locked` reports no security vulnerability advisories. `npm
audit` reports zero vulnerabilities at every severity. Both `/up` endpoints return
HTTP 200 and all four development/deployment application and database containers
are healthy. No dependency was changed.

## 21. Sensitive-output incidents and credential validity

Two distinct exposures occurred in this phase's tool output. Neither was silently
dismissed, neither is reproduced here, and both were remediated by the targeted
rotation authorised afterwards.

| Incident | Category and environment | Remediation completed |
|---|---|---|
| A | Development demonstration-account passwords (five accounts) | All five rotated; protected login file updated; sessions and remember tokens cleared; login/logout and inactive-account behaviour re-verified |
| B | Protected PostgreSQL runtime/migrator/test secrets: development app, development migrator, development test, deployment app, deployment migrator | All five rotated; protected files and runtime/test env updated; only application containers recreated; migrator and test access re-verified |

Rotation order was development first, then deployment. Each replacement was an
independent cryptographically secure random value. Pre-rotation copies were
written to the protected recovery area (`0700` directory, `0600` files), and both
administrative peer-recovery paths were confirmed before any change.

Verification after rotation:

- All five new development demonstration passwords match their intended
  accounts; all five previous passwords fail both hash verification and HTTP
  login. Four active accounts log in and log out successfully; the inactive
  account remains unable to log in.
- New `cmms_app`, `cmms_migrator` and `cmms_test` passwords authenticate on their
  intended databases; every previous exposed database password is rejected.
- `cmms_test` authenticates only against `cmms_test` and remains denied on `cmms`;
  `cmms_app` remains unable to reach `cmms_test`. Deployment has no test role.
- Development sessions and remember tokens for the five rotated accounts are
  zero, and no unrelated session or operational row was cleared.
- Role attributes, memberships, ownership, ACLs and `pg_hba`/`pg_ident` are
  byte-identical to the pre-rotation hashes; `trust` rule count is zero and there
  is no `WITH GRANT OPTION` on `users`. The full scratch privilege matrix was not
  repeated because those inputs are provably unchanged.
- The regression suite passes **306 tests / 1425 assertions** against `cmms_test`
  only, and both `/up` endpoints return HTTP 200.

The database administrator passwords, deployment demonstration passwords, seed
passwords and `APP_KEY` were **not** rotated or exposed. Rotation invalidates the
exposed passwords but cannot erase their earlier appearance in shell output,
session history or retained tool logs; continued protection relies on the new
values. Artifact hygiene: all protected secret files are `0600` inside a `0700`
directory, the deployment `.env` remains `0640` with group `www-data`, the
Compose override is `0644` and contains no secret, and a scan of this report and
the two updated logs against every protected value found no match.

## 22. Remaining blockers and Phase 10A.2C.3 reconciliation

- Replace the interim `compose.override.yaml` and `.git/info/exclude` entry with
  the permanent deployment Compose credential separation in Phase 10A.2C.3, then
  remove the interim artefacts.
- Reconcile the deployment database container's legacy environment and
  initialisation-mount/label drift by an approved recreation, without deleting
  volumes; this will also remove the residual administrator value from the
  container environment.
- Carried forward: backup encryption, `APP_KEY` rotation, HTTPS/Secure
  cookies/HSTS/trusted proxies, CSP hardening, final backup/restore and clean
  installation verification.

The targeted remediation removed the only acceptance blocker. Phase 10A.2C.2 is
ready for final acceptance and awaits Git checkpoint approval. Phase 10A.2C.3 has
**not** been started. No commit or push was performed.
