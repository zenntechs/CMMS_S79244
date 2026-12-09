# Phase 10C.2B — Complete Portable Installation Packaging

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10C.2B — Independent demo credentials, credential isolation,
reproducible frontend build, safe test invocation and installation documentation
**Date:** 9 December 2026

**Verdict:** **PASS for packaging and static verification.** Fresh-clone
installation, PostgreSQL initialisation and database-dependent focused tests
remain pending 10C.2C. No operational environment was modified, and no commit or
push was made.

## 1. Objective

Complete the installable workflow started in 10C.2A: least-privilege credential
isolation, safe APP_KEY initialisation, independent per-account demo credentials,
a reproducible frontend build, a safe test command, and project documentation.
Actual fresh-clone execution stays in 10C.2C.

## 2. Exact changed files

Modified:

- `compose.yaml` — scoped one-off `ops` services and runtime-only app secret.
- `.env.example` — demo credential contract and explicit legacy opt-in.
- `.dockerignore` — excludes `secrets/` from the build context so credentials
  are never baked into an image.
- `.gitignore` / `secrets/.gitignore` — secret exclusion (unchanged from 10C.2A).
- `Dockerfile` — `npm ci` without `--ignore-scripts`.
- `README.md` — replaced with project-specific documentation.
- `config/cmms.php` — `demo_passwords_file` and `allow_legacy_seed_password`.
- `database/seeders/UserSeeder.php` — per-account credential resolution.
- `docker/entrypoint.sh` — `DB_PASSWORD_FILE` resolution (from 10C.2A).
- `tests/Feature/UserSeederTest.php` — focused seeder coverage.
- `tests/TestCase.php` — isolated per-test demo credential fixture.
- `docs/decision-log.md` — ADR-158…ADR-170.
- `docs/phase-10c-progress.md` — updated status.

New:

- `scripts/install/generate-credentials.sh`
- `scripts/install/README.md`
- `docs/phase-10c-2a-completion-report.md`
- `docs/phase-10c-2b-completion-report.md` (this file)
- `docs/phase-10c-readiness-report.md` (preserved, untracked)

No migration, business-logic, stock, audit, SP-001 or operational file changed.

## 3. Runtime credential isolation

| Service | Class | Secrets mounted | Identity |
|---|---|---|---|
| `app` | long-running | `cmms_app_password` only | `cmms_app` |
| `migrate` | one-off (`ops`) | `cmms_migrator_password` | `cmms_migrator` |
| `seed` | one-off (`ops`) | `cmms_migrator_password`, `cmms_demo_credentials` | `cmms_migrator` |
| `test` | one-off (`ops`) | `cmms_test_password` | `cmms_test` |
| `db` | init/service | administrator + role passwords | `cmms` (init only) |

The normal application cannot read migration, test, administrator or demo-password
files. `seed` also sets `CMMS_ALLOW_LEGACY_SEED_PASSWORD=false`. No long-running
privileged container exists. Secret scoping was verified from parsed Compose
configuration; container-level readability is deferred to 10C.2C.

## 4. APP_KEY and credential-generator safety

`scripts/install/generate-credentials.sh` uses `postgres:18-alpine`
(`/dev/urandom`) so the host needs only Docker. Results from synthetic fixtures:

| Behaviour | Result |
|---|---|
| New install generates one valid `base64:` key | PASS |
| Repeat run preserves the existing key | PASS |
| Existing malformed/undersized key refused | PASS |
| Existing empty key refused without opt-in | PASS |
| Empty key generated with `CMMS_ALLOW_APP_KEY_INIT=1` | PASS |
| Existing valid raw key preserved | PASS |
| Existing non-empty secret files preserved | PASS |
| Secret values in script output | PASS (none) |

The generator never silently rotates the APP_KEY, never overwrites a non-empty
credential, refuses empty/partial files, writes atomically and prints no values.

## 5. Independent demo-account seeding

`UserSeeder` resolves the five accounts from `CMMS_DEMO_PASSWORDS_FILE`, a
plaintext `email<TAB>password` file. Before writing any record it validates:

- every required account is present, once (no duplicates);
- no unexpected account is present;
- each value is at least 12 characters and is not a placeholder;
- values are not already password hashes (no double hashing);
- the five passwords are distinct.

It then hashes each with `Hash::make` and writes the password only when the user
does not already exist, preserving existing identifiers, roles, active states and
password hashes on repeat runs. Credentials are generated independently per
installation by the installer; no reusable default exists.

## 6. Legacy compatibility

The shared `CMMS_SEED_PASSWORD` path is used only when
`CMMS_ALLOW_LEGACY_SEED_PASSWORD=true`. Without it, a fresh installation fails
closed instead of silently using a shared password. The legacy value must still
be non-placeholder. Existing operational containers and runtime behaviour are
unchanged, but any re-seeding of an existing installation must now set
`CMMS_ALLOW_LEGACY_SEED_PASSWORD=true`; compatibility is limited to that
explicitly documented opt-in and is not proven by container health alone.

## 7. Focused tests

Added to `tests/Feature/UserSeederTest.php`:

- every role and one inactive account, with independent password verification;
- missing credentials file rejection (no users written);
- incomplete credential set rejection;
- duplicate account rejection;
- shared-password rejection for new installations;
- malformed and pre-hashed value rejection;
- repeated seeding does not overwrite existing hashes;
- legacy fallback requires explicit opt-in;
- explicit legacy opt-in still works;
- legacy placeholder still rejected.

`tests/TestCase.php` supplies an isolated per-test credential fixture so existing
tests that seed `DatabaseSeeder` keep working without enabling the legacy
fallback.

Execution status: these are database-dependent (`RefreshDatabase`) and were
**prepared but not executed**, because no approved isolated database environment
exists yet. The accepted 306-test / 1425-assertion baseline was reused and not
rerun.

## 8. Frontend build architecture

The `Dockerfile` `assets` stage uses `node:22`, copies `package.json`,
`package-lock.json`, `vite.config.js` and `resources/`, runs `npm ci` and
`vite build`, and the application stages copy `public/build` from that stage.
`npm ci` runs lifecycle scripts (required by the build toolchain). `.dockerignore`
excludes `public/build`, `node_modules`, `vendor`, `.env*` and `secrets`, so a
later `COPY . .` cannot restore stale host artifacts or bake credentials into the
image. The `app` service has no source
bind mount and no `public/build` volume; only `storage` and `bootstrap/cache` are
persistent. Rebuilding the image therefore refreshes code and assets together.

Isolated validation: a temporary copy of the source built successfully under
`node:22` and produced a manifest with 9 entries. No host Node.js is required and
no `chmod 777` is used.

## 9. Safe test invocation

```sh
docker compose -p "<project>" --profile ops run --rm test
```

The service sets `APP_ENV=testing`, `DB_DATABASE=cmms_test`,
`DB_USERNAME=cmms_test` and `DB_PASSWORD_FILE=/run/secrets/cmms_test_password`,
using the isolated `cmms_test` database/role. `tests/bootstrap.php` and
`tests/TestCase.php` retain their existing guards against a cached config, a
non-test database name, the application database, or a non-testing environment.
No test credential appears in argv or logs.

## 10. Installation workflow

Documented identically in `README.md` and `scripts/install/README.md`:

1. Clone the repository.
2. Set a unique `COMPOSE_PROJECT_NAME`/`-p` and a free loopback `APP_PORT`.
3. Run `scripts/install/generate-credentials.sh`.
4. Build images (`docker compose build`).
5. Start and wait for `db`.
6. Run migrations as `cmms_migrator` (`--profile ops run migrate`).
7. Apply runtime grants as `postgres` before serving traffic.
8. Seed as `cmms_migrator` with demo credentials.
9. Assets are already baked by the image build.
10. Start `app`.
11. Verify `/up`.
12. Retrieve demo credentials privately.
13. Run the isolated test service.

Order is explicit (migrate → grants → seed → app); the app is not started before
initialisation, and repeated commands are non-destructive or refuse safely.

## 11. README and documentation readiness

`README.md` now covers the project overview, student ID, stack, real
prerequisites, WSL/Linux guidance, fresh-clone commands, unique project
configuration, local URL, credential retrieval, database initialisation, frontend
build/rebuild, demo accounts without passwords, safe tests, start/stop/restart,
troubleshooting, backup references and a non-destructive uninstall distinction.
It does not claim TC19 or a successful fresh installation and does not invent a
public hostname.

## 12. Operational preservation

- Development complete `6cec5f8d…d33e5c` and auth-excluded `a3f0ca8e…8e3c453` —
  exact.
- Deployment complete `4256a40d…f0678c` and auth-excluded `9b6fbe4d…aa9917ebb` —
  exact.
- Dev 17 migrations, stock 0, 6 audits, synthetic 6 once, SP-001 10.00, 5
  triggers, 0 invalid constraints. Deploy 16 migrations, 5 audits, 0 synthetic,
  stock absent, SP-001 10.00, 5 triggers, 0 invalid constraints.
- DB IDs `acc9da5575d2` / `7bbf69a56310`; volumes unchanged; both apps
  `cmms_app`; four containers healthy; both `/up` 200.
- Deployment HEAD `639af064…`, status hash `1c43370c…`, 14 entries unchanged.
- Dev HEAD and `origin/main` `507044ed…`, unchanged.

## 13. Secret containment

A file-fed scan across all accumulated Phase 10C changes (including synthetic
generator fixtures) reports a fixed **PASS** with zero matches; no values are
printed.

## 14. Remaining limitations and unexecuted verification

- PostgreSQL initialisation, role creation, container secret readability and the
  focused seeder tests are unexecuted (pending 10C.2C).
- The full regression suite and TC19 are not claimed.
- Frontend visual acceptance is pending 10C.3.
- A successful fresh-clone installation is not claimed.

## 15. Candidate Git checkpoint

Candidate checkpoint: the current working tree (modified tracked files plus new
installation/docs files), to be committed and pushed only after approval and
before 10C.2C. No commit or push has been made.

## 16. Phase 10C.2C readiness

Ready to create the approved isolated fresh-clone installation from committed
source, execute PostgreSQL initialisation, run migrations/grants/seeding, start
the app, verify `/up`, execute the focused and full test suites, and confirm
runtime secret readability. 10C.2C must not begin until this report is approved.
