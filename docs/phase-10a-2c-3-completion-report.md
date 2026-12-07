# Phase 10A.2C.3 Completion Report

**Date:** 7 December 2026

**Verdict:** Complete except the final Git checkpoint, which is withheld pending
approval. Fresh-volume initialisation now reproduces the approved PostgreSQL
least-privilege architecture in both environments; the deployment Compose drift
was reconciled permanently without deleting or reinitialising the operational
volume; recovery and regression verification passed. Neither repository was
committed or pushed.

## 1. Scope and authorisation

This phase made the approved PostgreSQL architecture persistent and reproducible,
removed the temporary deployment override, reconciled the deployment database
container drift and verified recovery. The user approved the narrowly scoped
deployment changes: editing tracked `compose.yaml`, adding
`docker/postgres/init/02-provision-roles.sh` and
`docker/postgres/provision-runtime-grants.sh`, creating a protected runtime-only
`.env.app`, separating initialisation from runtime credentials, recreating the
deployment database and application containers against the exact existing
volume, and establishing a new working-tree status hash. No commit or push was
performed.

## 2. Protected recovery artefacts

Before any configuration edit, a protected snapshot was created at:

`/home/zensworth/laravel/recovery-snapshots/phase-10a-2c-3-20261207-213843`

It contains, per environment: custom-format `pg_dump`, `pg_dumpall --roles-only`,
role/membership/settings tables, database/schema/object ACLs, `pg_hba.conf`,
`pg_ident.conf`, container and volume inspection, and the deployment Compose,
override, runtime env and the original ten working-tree entries with their
tracked diff. The four untracked source entries and the `work-orders` views were
not modified; their content hashes were recorded in the after-state capture.
`SHA256SUMS` covers every artefact; `sha256sum -c --quiet`
returned `ok` (44 files after adding the after-state capture). The directory is
`0700`, files are `0600`, and no secret value is printed by these artefacts.

Isolated restoration was verified in a disposable `postgres:18-alpine` container
with no network or operational volume. The deployment dump restored with its
roles and 24/24 public objects owned by `cmms_owner`, and reproduced the accepted
fingerprints exactly: complete
`d0bf85e3948bb6323dce244c458208ce313d32811c94a29520acd16b778ecef1`,
auth-excluded
`9b6fbe4d50ab7f30fbebf3535736b23b048a3e9dde44c72379fc4e7aa9917ebb`.
The only adjustment was dropping the `GRANTED BY cmms` clause in the temporary
role-restore copy so a scratch superuser could replay it; the stored artefact
was not modified. Recovery verification passed before any container recreation.

## 3. Canonical provisioning implementation

The canonical configuration lives in the development source repository and was
copied byte-for-byte to deployment; `cmp` confirms all four files are identical:

- `docker/postgres/init/02-provision-roles.sh`
- `docker/postgres/provision-runtime-grants.sh`
- `docker/postgres/config/pg_hba.conf`
- `docker/postgres/config/pg_ident.conf`

`02-provision-roles.sh` runs only on an empty data directory. It creates
`cmms_owner` (NOLOGIN), `cmms_migrator` (member of owner, `SET ROLE` default),
`cmms_app` (login, no memberships), and, only when
`CMMS_PROVISION_TEST_DB=true`, `cmms_test_owner` and `cmms_test`. It grants
`cmms_owner` to the migrator with `SET` option, assigns database/schema
ownership, revokes `PUBLIC`, installs the hardened `pg_hba`/`pg_ident`, and
reloads through SCRAM. Credentials arrive only as Docker secret files; no
password is present in container environment variables.

`provision-runtime-grants.sh` is explicit and idempotent. It reassigns public
table/sequence/view ownership to `cmms_owner`, revokes prior runtime and
`PUBLIC` grants, then applies the approved per-table matrix, the `users`
column-only `UPDATE` on `remember_token`/`updated_at`, and sequence `USAGE` for
`audit_events_id_seq` and `plan_baseline_history_id_seq`. It never runs at
startup and is not referenced by the Compose entrypoint.

## 4. Development configuration

The dev Compose file (outside the Git repository) now declares
`name: cmms_s79244-dev`, uses `.env.app` for the application, uses
`POSTGRES_ADMIN_USER`/`POSTGRES_PASSWORD_FILE` for initialisation, mounts only
the canonical provisioning script plus the `docker/postgres` config directory,
and passes app, migrator and test secrets to the database service only. The
application container has no PostgreSQL secrets and no administrator or
migrator variables. The `.env` file holds only project/init settings and
`CMMS_SECRETS_DIR`; the admin password was moved to a protected file. Secret
files are `0640` owned by the host user with group `70` (the container
`postgres` group), so only the host user and the database container can read
them.

Fresh initialisation was exercised in a disposable project
`cmms_s79244-freshverify` with no published ports, then removed. It produced the
expected roles, ownership, grants, memberships, `SET ROLE` settings, zero
`trust` rules, zero parse errors, admin peer access, denied root peer access,
accepted correct SCRAM credentials and rejected wrong/missing credentials. After
restoring the verified development dump into the disposable database and
running the runtime-grant script, both accepted development fingerprints matched
exactly: complete
`0b69ea03712fc521ac054b85559069dafd6f99b6900a6a5d2744c66bfbbcabcb`,
auth-excluded
`a3f0ca8e59c5e988822dfbdf4c4c5a61f7938b1b8a4be81ccc15041a78e3c453`.
All disposable containers, networks and volumes were removed.

The deployment Compose was also initialised on a disposable empty volume with no
published ports. It created only `cmms`, `cmms_owner`, `cmms_migrator` and
`cmms_app`, assigned the database to `cmms_owner`, created no test database or
test role, and produced zero `trust` rules and zero parse errors. Those
disposable resources were then removed.

## 5. Authorised deployment changes

The tracked deployment `compose.yaml` changed in exactly these ways:

1. Added `name: cmms_s79244`.
2. Changed the application from `env_file: .env` to `env_file: .env.app`.
3. Split database initialisation to `POSTGRES_ADMIN_USER` and
   `POSTGRES_PASSWORD_FILE`; removed plaintext `POSTGRES_PASSWORD` and the use of
   `DB_USERNAME`/`DB_PASSWORD` for initialisation.
4. Added the three database secret mounts (`postgres_admin_password`,
   `cmms_app_password`, `cmms_migrator_password`) to the database service only.
5. Set `CMMS_PROVISION_TEST_DB: "false"` so deployment never creates test roles
   or a test database on a fresh volume.
6. Mounted only `docker/postgres/init/02-provision-roles.sh` into
   `docker-entrypoint-initdb.d` and `docker/postgres` into
   `/opt/cmms-postgres`, correcting the previous init mount.
7. Updated the healthcheck to the explicit admin user. No host port is exposed
   for PostgreSQL.

The new files added to deployment are the two canonical scripts and the two
configuration templates. The protected `.env.app` contains runtime credentials
only; the deployment `.env` now contains only `CMMS_SECRETS_DIR`,
`POSTGRES_ADMIN_USER`, `DB_DATABASE`, `DB_TEST_DATABASE` and
`CMMS_PROVISION_TEST_DB=false`. The briefly used `.env.app` creation copied the
previous runtime `.env`; no value was changed.

The existing tracked `01-create-test-database.sh` was inspected but not
modified. Because deployment no longer mounts the whole init directory, that
legacy script cannot run; this avoids both a redundant test database and a
change to existing tracked content. No tracking exclusion was used to hide any
tracked change.

## 6. Preservation of existing deployment work

The original ten working-tree entries are unchanged:

```
 M resources/views/assets/show.blade.php
 M resources/views/layouts/app.blade.php
 M resources/views/plans/show.blade.php
 M routes/web.php
?? app/Http/Controllers/WorkOrderController.php
?? app/Http/Requests/StoreWorkOrderRequest.php
?? app/Policies/WorkOrderPolicy.php
?? app/Services/WorkOrderService.php
?? docs/phase-6-progress.md
?? resources/views/work-orders/
```

The diff of the four modified tracked files is byte-identical to the
pre-change capture (`cmp` returned equal). Only `compose.yaml` was edited among
tracked files; the four new postgres paths were added. Deployment `HEAD`
remains `639af0647b3430c3c606f6941f37d3cbcba85600`. The prior status hash
`7003c1dec26f058109330b327f0aa73b6889d2a9a98eac4a0a69c8811c7e98a3`
was reproduced from the captured ten entries using the accepted definition
(SHA-256 of the sorted `git status --porcelain=v1` lines). The new status hash
after verification is
`1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18`
with all fourteen entries (ten original plus four authorised additions/changes).

## 7. Deployment container reconciliation

The database container was recreated only after recovery verification and after
confirming the exact volume `cmms_s79244_pgdata` (created
`2026-11-20T14:12:03+08:00`, driver `local`). Compose was invoked with explicit
`-f compose.yaml -p cmms_s79244`; no `down -v`, volume removal or prune was
used.

| Item | Before | After |
|---|---|---|
| DB container ID | `ab0f0b455a2f` | `7bbf69a56310` |
| Project label | `cmms_s79244` | `cmms_s79244` |
| Working directory | `/home/zensworth/laravel/dev-CMMS_S79244` | `/home/zensworth/laravel/CMMS_S79244` |
| Compose config | dev tree `compose.yaml` | `/home/zensworth/laravel/CMMS_S79244/compose.yaml` |
| Init mount | dev tree `docker/postgres/init` | deployment `02-provision-roles.sh` |
| Legacy `POSTGRES_PASSWORD` | present | absent (`POSTGRES_PASSWORD_FILE`) |
| Persistent volume | `cmms_s79244_pgdata` | same volume, same creation timestamp |

The application was recreated only to load the separated `.env.app`; it reports
`DB_USERNAME=cmms_app` and has no `POSTGRES_*` or migrator variables. The
temporary `compose.override.yaml` was removed, and its specific
`.git/info/exclude` line was removed, only after the permanent configuration was
verified. The final Compose configuration resolves with no override and exposes
no PostgreSQL host port.

## 8. Authentication and privilege verification

Both environments report runtime identity `cmms_app`, admin peer access working
through the `postgres` → `cmms` map, root peer access denied, zero `trust` rules,
zero `pg_hba` parse errors, and accepted correct / rejected wrong / rejected
missing SCRAM credentials. The development test role connects only to
`cmms_test`; it is denied on `cmms`, and `cmms_app` is denied on `cmms_test`.
Deployment exposes no test role.

Role attributes, memberships, `SET ROLE` settings, database/schema ownership and
object ACLs are unchanged from the pre-change capture outside the pre-existing
`cmms_test` database. The `cmms` admin remains the only superuser; `cmms_owner`
and `cmms_test_owner` remain NOLOGIN; the migrator remains the only member of
`cmms_owner` with `SET` option. Object ownership is 25/25 in development and
24/24 in deployment. The deployment already contained a `cmms_test` database
owned by `cmms` from the legacy init path; it was neither created nor modified by
this phase and is documented as pre-existing drift for a future decision. No
test role or test credential exists in deployment.

## 9. Operational integrity and fingerprints

All four accepted fingerprints are exact:

| Environment | Complete | Auth-excluded |
|---|---|---|
| Development | `0b69ea03…bbcabcb` | `a3f0ca8e…8e3c453` |
| Deployment | `d0bf85e3…b778ecef1` | `9b6fbe4d…aa9917ebb` |

Development retains 17 migrations, 6 audit events, 6 work orders including
`WO-0006` once, `stock_movement_requests` present with 0 rows, `SP-001`
`10.00`, five enabled triggers (ten event bindings) and constraints
`c23 f22 n107 p20 u8`. Deployment retains 16 migrations, 5 audit events, 6 work
orders including `WO-0006` once, no `stock_movement_requests` table, `SP-001`
`10.00`, five enabled triggers (ten event bindings) and constraints
`c22 f18 n100 p19 u7`. Both have zero invalid constraints. No migration, seeder,
ownership change or password reset ran against an operational database.

## 10. Volume and resource preservation

Development volume `cmms_s79244-dev_pgdata` (`2026-11-26T16:04:26+08:00`) and
deployment volume `cmms_s79244_pgdata` (`2026-11-20T14:12:03+08:00`) are the
same `local` volumes with unchanged identities. The development database
container ID `acc9da5575d2` is unchanged; deployment's database container was
recreated as authorised, and its application container was recreated only as
required. All four operational containers (`cmms_s79244-dev-app-1`,
`cmms_s79244-dev-db-1`, `cmms_s79244-app-1`, `cmms_s79244-db-1`) are running
and healthy. No disposable resource remains. Both `/up` endpoints return HTTP
200 (`http://localhost:8081/up`, `http://localhost:8080/up`).

## 11. Regression

The full suite ran against `cmms_test` only, using per-process `cmms_test`
credentials supplied through a temporary protected `docker exec --env-file`
that was deleted immediately afterwards:

**306 tests, 1425 assertions, all passing.**

No test touched an operational database. The previous privilege-matrix evidence
was reused because the effective role, membership and ACL state is unchanged.

## 12. Secret containment

No credential, verifier, resolved secret-bearing Compose configuration or
protected file sample was printed. A scan of every changed and new file in both
repositories for the current protected database and application secret values
returned zero matches; results are reported as counts only. The only permission
change was making the protected secret files group-readable by the container
`postgres` group (`0640`, group `70`); they remain unreadable to other host
users. No credential was rotated, no `APP_KEY` changed, and no secret was added
to a tracked file.

## 13. Repository state

- Development `HEAD` remains `3a9e983f07126012209a509c98675a762a030f67`.
  New untracked canonical files: `docker/postgres/config/pg_hba.conf`,
  `docker/postgres/config/pg_ident.conf`,
  `docker/postgres/init/02-provision-roles.sh`,
  `docker/postgres/provision-runtime-grants.sh`; the three documentation files
  are new/modified as expected. The dev Compose file and env files live outside
  the Git repository.
- Deployment `HEAD` remains `639af0647b3430c3c606f6941f37d3cbcba85600`.
  Authorised working-tree changes: modified `compose.yaml`; new
  `docker/postgres/config/pg_hba.conf`, `docker/postgres/config/pg_ident.conf`,
  `docker/postgres/init/02-provision-roles.sh`,
  `docker/postgres/provision-runtime-grants.sh`. New status hash
  `1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18`.
- `compose.override.yaml` and its `.git/info/exclude` entry no longer exist.
- No commit or push was made in either repository.

## 14. Remaining blockers and follow-ups

- The pre-existing deployment `cmms_test` database owned by `cmms` remains; it
  should be removed or adopted only under a separately approved operational
  change. Fresh deployment initialisation no longer creates it.
- APP_KEY rotation, session-cookie separation, HTTPS/HSTS/secure cookies,
  CSP hardening and backup encryption remain carried forward.
- The older deployment source and its dependency advisories remain.
- Final Git checkpoint approval for both repositories is still outstanding.

## 15. Conclusion

Phase 10A.2C.3 is functionally complete: initialisation is reproducible from an
empty volume, existing-volume startup performs no mutation, authentication and
privileges are preserved, recovery artefacts are verified, the deployment drift
is permanently corrected with the exact volume reused, and the regression suite
passes. The phase stops here without a commit or push, awaiting Git checkpoint
approval.
