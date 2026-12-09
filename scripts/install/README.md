# Portable CMMS installation (foundation)

Tooling for a fresh clone of the Shipyard CMMS. It is independent of the
operational development/deployment Compose directories.

## Prerequisites (actual, not aspirational)

- Git
- Docker Engine
- Docker Compose v2 (`docker compose`)
- A POSIX shell (`sh`; on Windows use WSL or Git Bash)
- Network access for the first image pulls (PHP/Node/Composer/PostgreSQL) and
  for Composer/npm dependency downloads

The host does **not** need PHP, Node.js, Composer, OpenSSL or PostgreSQL.

## Architecture

The application image is built with the multi-stage `Dockerfile` (PHP 8.4,
Composer dependencies, `node:22` + `npm ci` + `vite build`). The running
container uses the built image directly — there is no source bind mount and no
`public/build` volume, so assets are always the freshly built ones from the
current source. Rebuilding the image refreshes both code and assets. `storage`
and `bootstrap/cache` are the only persistent application volumes.

## 1. Generate credentials

```sh
scripts/install/generate-credentials.sh
```

- Creates `secrets/` at `0700` and each secret file at `0600`.
- Generates independent values for the PostgreSQL administrator, runtime,
  migration and test identities, one password per demo account, and the Laravel
  `APP_KEY`.
- Never prints a secret value. Re-running keeps valid credentials and refuses
  empty/partial files. An existing malformed/undersized `APP_KEY` is rejected
  rather than rotated; empty initialisation is allowed only for a new `.env` (or
  with `CMMS_ALLOW_APP_KEY_INIT=1`).

Demo credentials are plaintext in `secrets/demo-credentials.txt`
(`email<TAB>password`, one line per account). Retrieve privately:

```sh
cat secrets/demo-credentials.txt
```

## 2. Configure a unique project and port

Edit `.env` (created from `.env.example`):

```sh
# .env
COMPOSE_PROJECT_NAME=cmms-example
APP_PORT=8082
APP_URL=http://localhost:8082
APP_DEBUG=false
SESSION_COOKIE=cmms_example_session
```

Use `APP_DEBUG=false` for a normal installation. Give each local installation a
unique `SESSION_COOKIE`: browsers share cookies across ports on the same host, so
reusing a name could reuse an operational session. Or pass `-p <name>` on every
command. No container names are fixed, so parallel installations do not collide.
PostgreSQL is never published.

## 3. Build and initialise

```sh
PROJECT=cmms-example

docker compose -p "$PROJECT" build
docker compose -p "$PROJECT" up -d --wait db
docker compose -p "$PROJECT" --profile ops run --rm migrate
docker compose -p "$PROJECT" exec -T -u postgres db \
  sh -s < docker/postgres/provision-runtime-grants.sh
docker compose -p "$PROJECT" --profile ops run --rm seed
docker compose -p "$PROJECT" up -d app
```

Order matters: migrate → runtime grants → seed → normal app. This sequence is
documented and operator-enforced. Compose automatically waits only for database
health, not for migration or grant completion, so do not start `app` until the
previous steps succeed. The `migrate`, `seed` and `test` services are one-off
(`profile: ops`) and receive only their own secrets.

Database health is provisioning-aware. The `db` service stages mounted secrets
into a postgres-owned tmpfs directory for the init scripts, then uses a readiness
check that verifies the completion marker, required roles/memberships,
non-superuser runtime and hardened HBA (no trust rules or parse errors). A failed
or interrupted initialisation therefore fails `up -d --wait db` instead of
looking healthy after a restart.

Recover by removing only the confirmed project's container and data volume:

```sh
docker compose -p "$PROJECT" down
docker volume ls | grep "${PROJECT}_pgdata"   # confirm exact name/project first
docker volume rm "${PROJECT}_pgdata"
docker compose -p "$PROJECT" up -d --wait db
```

Never target an operational project and never run `down -v` without confirming
the project identity.

## 4. Verify

```sh
curl -fsS "http://127.0.0.1:${APP_PORT:-8080}/up"
```

## 5. Rebuild after source changes

```sh
docker compose -p "$PROJECT" build app migrate seed test
docker compose -p "$PROJECT" up -d app
```

## 6. Tests (isolated)

```sh
docker compose -p "$PROJECT" --profile ops run --rm test
```

The `test` service runs as the `cmms_test` identity against the isolated
`cmms_test` database with `APP_ENV=testing`. The existing `tests/bootstrap.php`
and `TestCase` guards refuse a non-test environment or database.

## 7. Credential isolation

| Service | Secrets available |
|---|---|
| `app` (long-running) | runtime (`cmms_app`) only |
| `migrate` | migration (`cmms_migrator`) only |
| `seed` | migration + demo credentials |
| `test` | test (`cmms_test`) only |
| `db` (init) | administrator + role passwords |

The normal application cannot read migration, test, administrator or demo
files. Docker file-backed secrets are read-only mounts; the entry-point (root)
reads only the file the command needs and exports it to that process.

## 8. Stop and uninstall

```sh
docker compose -p "$PROJECT" down          # stop/remove containers; data kept
docker compose -p "$PROJECT" down -v        # DESTRUCTIVE: also delete volumes
rm -rf secrets                              # local credentials (irreversible)
```

Never run `down -v` against an operational project. Use `-p`/`COMPOSE_PROJECT_NAME`
explicitly so commands never target an ambiguous project.
