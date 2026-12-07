# Phase 10A.2C.1 — PostgreSQL Authentication and Least-Privilege Preflight

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10A.2C.1 — read-only PostgreSQL authentication and privilege preflight
**Approved parent checkpoint:** `8018f66c266047fd7f818654de85473ac3757e03`
**Status:** COMPLETE — read-only investigation and design only
**Date:** 5 December 2026

## 1. Verdict

**PASS (preflight).** The investigation and implementation design are complete.
This does **not** mean PostgreSQL is secure: the application still connects as a
superuser/object owner, and default `trust` rules remain on the local socket and
loopback.

## 2. Authentication findings

Both environments run **PostgreSQL 18.7** (`postgres:18-alpine`). Effective files
are inside the data volume:

| Setting | Development | Deployment |
|---|---|---|
| `config_file` / data dir | `/var/lib/postgresql/18/docker/` | same |
| `hba_file` | `/var/lib/postgresql/18/docker/pg_hba.conf` | same |
| `ident_file` | `/var/lib/postgresql/18/docker/pg_ident.conf` | same |
| `password_encryption` | `scram-sha-256` | `scram-sha-256` |
| `listen_addresses` | `*` | `*` |
| Published host port | none (internal `5432/tcp`) | none (internal `5432/tcp`) |
| `pg_ident` mappings | none | none |
| `pg_hba_file_rules` errors | none | none |

Active rules, in order (identical in both):

1. `local all all trust`
2. `host all all 127.0.0.1/32 trust`
3. `host all all ::1/128 trust`
4. `local replication all trust`
5. `host replication all 127.0.0.1/32 trust`
6. `host replication all ::1/128 trust`
7. `host all all all scram-sha-256`

### Which rule matches which path

- **Laravel application:** `DB_HOST=db`; inside the Docker network `db` resolves to
  a private container address (`172.19.0.2` dev, `172.18.0.2` deployment). It is
  neither `127.0.0.1` nor `::1`, so it matches **rule 7, enforced SCRAM**.
- **Administrative psql via `docker exec`:** Unix socket, matches **rule 1,
  trust**.
- **Loopback (`127.0.0.1` / `::1`) inside the DB container:** rules 2–3, trust.
- **Automated tests:** connect over TCP to `db` (rule 7, SCRAM).
- **Replication rules:** trust on local/loopback only; no replication role exists.

### Empirical proof (read-only connection tests)

Over TCP to `db` in both environments:

- correct current password → authenticated as `cmms` from the private container IP;
- incorrect password → `password authentication failed`;
- missing password → `no password supplied`.

So the prior qualification is now resolved precisely: **application and test TCP
connections already enforce SCRAM**; the trust exposure is limited to the local
socket and loopback. Those remain a production risk because any process able to
reach the DB container's socket/loopback can connect without a password. A stored
SCRAM verifier exists and is active; it is not printed.

## 3. Role and ownership inventory

Both environments are identical:

| Role | LOGIN | SUPERUSER | CREATEDB | CREATEROLE | REPLICATION | BYPASSRLS |
|---|---|---|---|---|---|---|
| `cmms` | yes | **yes** | **yes** | **yes** | **yes** | **yes** |

- No application-defined roles or memberships exist; only built-in
  `pg_*` roles (`pg_monitor` etc.).
- `cmms` owns `cmms`, `cmms_test`, `postgres` and `template1` databases.
- `public` schema owner is `pg_database_owner`; PUBLIC has `USAGE`, not `CREATE`.
- Every application table, sequence and function is owned by `cmms`.
- Extensions: `plpgsql` only, owned by `cmms`.
- Trigger functions `prevent_mutation()` and `meter_readings_no_decrease()` are
  `SECURITY INVOKER`, owned by `cmms`, in `public`.
- No row-level security is enabled.
- No non-owner table grants exist on `public`.
- PUBLIC has `CONNECT` and `TEMP` on `cmms`, `cmms_test` and `postgres`;
  PUBLIC `CONNECT` on `template1` is absent but `TEMP` is allowed.

### Effective capability of `cmms`

As a superuser and object owner, `cmms` can create/drop objects, change ownership,
disable triggers, truncate append-only tables, manage roles, bypass RLS and connect
to every database. This is far beyond runtime needs.

## 4. Append-only and integrity protections

Active `O` triggers in both environments:

- `audit_events`, `plan_baseline_history`, `work_order_events`,
  `spare_movements` → `prevent_mutation()` on UPDATE/DELETE.
- `meter_readings` → `meter_readings_no_decrease()` on INSERT/UPDATE.

Key constraints include: unique `stock_movement_requests`
`(actor_id, operation_type, idempotency_key)`, operation check; stock sign/quantity
checks; work-order state timestamp checks; plan activation completeness; unique
asset/plan/spare/vessel codes and work-order reference.

`prevent_mutation` is `SECURITY INVOKER`, so the invoking role must itself lack
UPDATE/DELETE/TRUNCATE on append-only tables for the protection to be meaningful.
Table owners and superusers can disable triggers; the runtime role must be neither.
The only code that disables a trigger is the console command
`CorrectLegacyMeterTimestamps`, which must run under owner/migration authority, not
the runtime role, and is not scheduled.

## 5. Table-level privilege matrix (runtime role)

Legend: **S** SELECT, **I** INSERT, **U** UPDATE, **D** DELETE.

| Table | Runtime privileges | Reason |
|---|---|---|
| `users` | S, U | Login reads credentials; remember-token/profile metadata writes |
| `sessions` | S, I, U, D | Database session read/write/destroy/GC |
| `vessels` | S | Read-only vessel view |
| `assets` | S, I, U | Create/edit assets; `SELECT … FOR UPDATE` |
| `meter_readings` | S, I | Record readings; no runtime update (correction command is privileged) |
| `maintenance_plans` | S, I, U | Create/edit/activate/deactivate; baseline advancement |
| `work_orders` | S, I, U | Create/assign/lifecycle transitions; row locking |
| `work_order_events` | S, I | Append-only event history |
| `spare_items` | S, I, U | Master data; stock balance `SELECT … FOR UPDATE` |
| `spare_movements` | S, I | Append-only movement history |
| `stock_movement_requests` | S, I, U | `insertOrIgnore` claim, replay lookup, `spare_movement_id` update |
| `plan_baseline_history` | S, I | Append-only baseline history |
| `audit_events` | S, I | Append-only audit creation and viewing |
| `migrations` | — | Migration authority only |
| `cache`, `cache_locks` | — | `CACHE_STORE=file`; unused |
| `jobs`, `job_batches`, `failed_jobs` | — | `QUEUE_CONNECTION=sync`; unused |
| `password_reset_tokens` | — | No password-reset feature |

Sequence privileges: `USAGE` on `audit_events_id_seq` and
`plan_baseline_history_id_seq` only (bigserial inserts). Other sequences belong to
the migration/test authority. Schema `public`: `USAGE` only. Database: `CONNECT`
only. No `ALL PRIVILEGES`, no `TRUNCATE`, no `REFERENCES`, no `CREATE`.

Rationale details: `SELECT … FOR UPDATE` needs SELECT plus UPDATE on the locked
table (granted); `INSERT … RETURNING` needs SELECT on returned columns (covered by
table SELECT); `INSERT … ON CONFLICT DO NOTHING` needs INSERT (and
SELECT/UPDATE only where the query does so); idempotency relies on the unique
constraint and `stock_movement_requests` UPDATE; FK checks need no extra grants but
all referenced tables are readable. Laravel Chief Engineer/Technician/Viewer roles
remain enforced only by policies/middleware, never by PostgreSQL roles.

Deployment runs an older source with **no** `stock_movement_requests` table/feature;
its runtime matrix is the same minus that table until the next release.

## 6. Proposed role separation (per environment)

| Role | Attributes | Purpose |
|---|---|---|
| `cmms` (retain) | LOGIN, SUPERUSER | Break-glass administration/recovery only; never used by Laravel |
| `cmms_owner` | NOLOGIN | Owns schema objects; not a login identity |
| `cmms_migrator` | LOGIN, NOSUPERUSER, NOCREATEDB, NOCREATEROLE, NOBYPASSRLS, NOREPLICATION | Deploy-time migrations; member of `cmms_owner` with `SET` |
| `cmms_app` | LOGIN, NOSUPERUSER, NOCREATEDB, NOCREATEROLE, NOBYPASSRLS, NOREPLICATION | Laravel runtime; matrix above; no memberships |
| `cmms_test_owner` | NOLOGIN | Owns `cmms_test` and its objects |
| `cmms_test` | LOGIN, NOSUPERUSER, NOCREATEDB, NOCREATEROLE, NOBYPASSRLS, NOREPLICATION | PHPUnit authority; member of `cmms_test_owner` only |

Rules:

- No role inherits from `cmms` or `cmms_owner` except the migrator, and the
  migrator never runs in the application container.
- `cmms_app` is not an object owner and cannot `SET ROLE` to owner/admin.
- Migration credentials are supplied to a one-off deploy step, not the app `env`.
- `PUBLIC` loses `CONNECT` on `cmms`/`postgres`; `cmms_test` gets no CONNECT on
  `cmms`. Keep only the roles that need each database.
- Do not rename, drop or revoke `cmms` in this phase; reassignment happens in
  10A.2C.2 after approval.
- A `postgres` OS-level peer path may be introduced for break-glass; it must be
  restricted to the container's `postgres` OS user via `pg_ident`, not blanket
  trust.

## 7. Test database isolation design

`phpunit.xml` forces `DB_DATABASE=cmms_test` and `tests/bootstrap.php` plus
`TestCase::setUp()` refuse non-`_test` databases, cached config, or a test DB equal
to the app DB. Tests currently connect as superuser `cmms` and run migrations.

Design:

- `cmms_test_owner` owns `cmms_test`; `cmms_test` logs in and is a member only of
  that owner, so it can create/drop types, tables, triggers and functions there.
- Revoke `CONNECT` on `cmms` from `cmms_test` and from PUBLIC, so tests cannot
  touch operational data even if misconfigured.
- Point the test connection at `cmms_test` credentials via the test bootstrap or a
  dedicated `pgsql_test` connection; the runtime `.env` is not reused for tests.
- Keep all existing bootstrap/TestCase safeguards unchanged and add a negative
  test asserting the test role cannot connect to `cmms`.
- Do not run migrations/resets during this preflight.

## 8. Ordered implementation plan (10A.2C.2)

1. Take fresh verified dumps of both operational DBs, role/ACL/ownership metadata,
   `pg_hba.conf`, `pg_ident.conf`, effective config and env/Compose copies; validate
   checksums and scratch-restore before changing anything.
2. Confirm a working break-glass admin path (local socket) and test it.
3. Create `cmms_owner`, `cmms_migrator`, `cmms_app`, `cmms_test_owner`, `cmms_test`
   with secure generated, independent credentials; store them privately.
4. Reassign object/schema ownership to `cmms_owner`, `cmms_test` objects to
   `cmms_test_owner`; do not alter `cmms` role privileges yet.
5. Apply the table/sequence/schema/database grants above; revoke PUBLIC
   `CONNECT`/`TEMP` where not required.
6. Update app/test env files to `cmms_app`/`cmms_test`; keep migrator credentials
   out of the app container; recreate app service only.
7. Rewrite `pg_hba.conf` in this order: explicit peer rule for `cmms` from the
   `postgres` OS user (via `pg_ident`), SCRAM for `cmms_app`/`cmms_migrator`/
   `cmms_test`, SCRAM for remaining `all`, remove trust on loopback/auxiliary
   rules; replication rules SCRAM or removed if unused.
8. Validate with `pg_hba_file_rules` (no errors), then reload configuration.
9. Test from fresh connections: correct/wrong/missing passwords, matched rule,
   `current_user`, cross-database denial, DDL/role/trigger/append-only denials.
10. Remove remaining trust rules only after the admin path passes; keep a tested
    rollback.

## 9. Docker configuration drift findings

| Item | Development | Deployment |
|---|---|---|
| Compose project | `cmms_s79244-dev` | `cmms_s79244` |
| Container config label | `.../dev-CMMS_S79244/docker-compose.yaml` | app: `.../CMMS_S79244/compose.yaml`; **db: `.../dev-CMMS_S79244/compose.yaml`** |
| Work dir label | `.../dev-CMMS_S79244` | app: `.../CMMS_S79244`; **db: `.../dev-CMMS_S79244`** |
| Init bind mount | none | **`/home/zensworth/laravel/dev/CMMS_S79244/docker/postgres/init`** |
| Data volume | `cmms_s79244-dev_pgdata` | `cmms_s79244_pgdata` |
| Published ports | app only `127.0.0.1:8081` | app only `127.0.0.1:8080` |

Confirmed: the deployment **db** container was created from a development config
path and mounts the **development** init script; its `POSTGRES_PASSWORD` env differs
from the current live role password (init-time value). This is metadata/init drift,
not live data corruption. The persistent `cmms_s79244_pgdata` volume and the app
container are correct.

Important distinction: `POSTGRES_PASSWORD`/`POSTGRES_USER`/`POSTGRES_DB` are used
only when initializing an **empty** data directory. On restart or recreation with
the existing volume they do **not** change role passwords or re-run init scripts.
`pg_hba.conf`, `postgresql.conf` and role/privilege state live in the volume and
therefore survive restart/recreation, but a **fresh** volume re-initializes the
default trust rules.

## 10. Persistent configuration reconciliation plan (10A.2C.3)

1. Verify the deployment volume name and take a fresh dump + ACL snapshot.
2. Recreate only the deployment `db` container from the canonical
   `/home/zensworth/laravel/CMMS_S79244/compose.yaml` with
   `-p cmms_s79244`, no volume removal, so the label/init mount corrects itself.
3. Align `POSTGRES_*` env with the current secret (init-only; do not expect it to
   change the existing role).
4. Make hardening durable for fresh installs: ship a reviewed `pg_hba.conf`
   template plus idempotent role/privilege init SQL, or run a controlled hardening
   step on every deploy. Do not rely on runtime `ALTER ROLE` alone.
5. Verify restart and recreation preserve `pg_hba`, roles, grants and health.
6. Never recreate/delete the `pgdata` volume to fix drift.

## 11. Recovery and rollback requirements

Existing `recovery-snapshots/phase-10a-2b-20261205-143029/` passes its manifest,
files are `0600`, dirs `0700`, 920 GB free — but these dumps **predate** the
approved credential rotation. Before 10A.2C.2, create fresh artifacts: both current
dumps, current role/ACL/ownership metadata, `pg_hba.conf`, `pg_ident.conf`,
effective postgresql settings, env/Compose copies and protected admin credentials.
Plan an isolated scratch restore and a role-recovery verification; do not restore
operational DBs. Rollback: stop, restore config/grants from the captured metadata,
issue a fresh secret if needed, keep the environments private, never restore
insecure permissions or recreate volumes. Backup encryption remains outstanding.

## 12. Verification matrix (for implementation)

**Positive:** both `/up` 200; DB connectivity; Chief/Technician/Viewer login and
boundaries; sessions and remember-me; assets/plans/readings; work-order lifecycle;
baseline advancement; stock receipt/adjustment/issue; idempotent replay; audit
creation/view; reports/CSV; full regression; runtime role identity and matched rule.

**Negative:** wrong password, missing password, unauthorised database connection,
`CREATE ROLE`/`ALTER ROLE`, `CREATE`/`DROP` schema objects, `ALTER TABLE … DISABLE
TRIGGER`, ownership change, append-only `UPDATE`/`DELETE`/`TRUNCATE`, test role
connecting to `cmms`, `SET ROLE` to owner/admin, `BYPASSRLS`/superuser checks.
Destructive denials run only in scratch/test databases, never operational tables.

## 13. Application health and data preservation

Both `/up` endpoints return **HTTP 200** and both apps keep database connectivity.
Inspection was read-only; no role, grant, ownership, `pg_hba`, env or container
change was made.

Fingerprints before/after this preflight (unchanged):

| Fingerprint | Development | Deployment |
|---|---|---|
| Complete | `d455b2f6e1bd1d8b86a6b9e29fb772f9b67c3dcf079bac0b7ff4f5c34fc3acea` | `d0bf85e3948bb6323dce244c458208ce313d32811c94a29520acd16b778ecef1` |
| Auth-excluded | `a3f0ca8e59c5e988822dfbdf4c4c5a61f7938b1b8a4be81ccc15041a78e3c453` | `9b6fbe4d50ab7f30fbebf3535736b23b048a3e9dde44c72379fc4e7aa9917ebb` |

Development: migrations 17; `stock_movement_requests` 0; synthetic audit record 6
intact; exactly one synthetic audit; audit total 6; `SP-001` 10.00. Deployment:
synthetic audit 0; `SP-001` 10.00; `stock_movement_requests` absent. Append-only
triggers `O` in both.

## 14. Deployment preservation

HEAD `639af0647b3430c3c606f6941f37d3cbcba85600`; status hash
`7003c1dec26f058109330b327f0aa73b6889d2a9a98eac4a0a69c8811c7e98a3`; all 10
working-tree entries preserved; tracked source/lock/dependencies untouched.

## 15. Changed files

One documentation file only:

- `docs/phase-10a-2c-1-preflight-report.md` (added)

No source, migration, environment, Compose or database change. No commit or push.

## 16. Remaining security blockers

- Application runtime is superuser/owner; least-privilege roles not yet applied.
- `trust` on local socket/loopback (and replication rules) remains.
- PUBLIC `CONNECT`/`TEMP` defaults; `cmms` owns `postgres` and `template1`.
- Deployment db container config/init-mount drift.
- Backup encryption outstanding; recovery snapshots predate rotation.
- APP_KEY rotation; distinct cookies/session config (10A.2D); HTTPS/HSTS/proxies/CSP;
  older deployment source/advisories; final DR/clean-install verification.

## 17. Phase 10A.2C.2 readiness

Ready for approval only. The implementation plan, role architecture, privilege
matrix, test isolation design, pg_hba ordering, Docker reconciliation plan and
verification matrix are complete. No authentication, role, ownership, privilege,
environment, Compose or container change has been made.
