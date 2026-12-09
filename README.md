# Shipyard CMMS

**Student ID:** S79244
**Project:** Shipyard Computerised Maintenance Management System (MNA4003)

A Laravel web application for planning and recording ship maintenance: vessels,
assets, maintenance plans (calendar, running-hour and dual triggers), work orders,
meter readings, spare-parts stock movements, audit history, dashboards and CSV
reports. Access is role-based (Chief Engineer, Technician, Viewer).

> This README documents installable source. It does not claim that TC19 or a
> fresh-clone acceptance run has already passed; that proof belongs to the
> clean-installation verification phase. The final public HTTPS hostname is
> decided in the deployment phase.

## Technology stack

- Laravel 13.x on PHP 8.4 (Apache)
- PostgreSQL 18 (SCRAM authentication, restricted runtime role)
- Docker Compose v2
- Blade + Tailwind CSS v4, Vite, Node.js 22 for the asset build
- PHPUnit feature/unit tests

## Prerequisites

- Git
- Docker Engine
- Docker Compose v2 (`docker compose`)
- A POSIX shell (`sh`)
- Network access for first image pulls and dependency downloads

No host PHP, Node.js, Composer or PostgreSQL is required.

### Windows

Install Docker Desktop with the WSL 2 backend and run the commands inside a WSL
(Ubuntu) shell. Git Bash can work for Git and most commands; WSL is recommended.

### Linux

Install Docker Engine and the Compose v2 plugin, ensure your user can run
`docker`, and clone the repository.

## 1. Clone

```sh
git clone https://github.com/zenntechs/CMMS_S79244.git
cd CMMS_S79244
```

## 2. Generate credentials, then configure the project and port

Run the credential generator first; it creates `.env` from `.env.example`:

```sh
scripts/install/generate-credentials.sh
```

Then edit the non-secret installation values in `.env`:

```sh
COMPOSE_PROJECT_NAME=cmms-yourname
APP_PORT=8082
APP_URL=http://localhost:8082
APP_DEBUG=false
SESSION_COOKIE=cmms_yourname_session
```

`APP_DEBUG=false` is required for a normal installation. A unique
`SESSION_COOKIE` prevents two local installations (which share a hostname but
differ by port) from reusing each other's browser session. Or pass
`-p cmms-yourname` on every Compose command. Choose a free loopback port;
PostgreSQL is never published to the host.

## 3. Credential details

The generator creates a Git-ignored `secrets/` directory (`0700`, files `0600`)
with independent values for the PostgreSQL administrator, runtime, migration and
test identities, one password per demo account, and the Laravel `APP_KEY`. It
never prints a secret, keeps valid existing values, and refuses malformed/partial
state. See `scripts/install/README.md`.

Retrieve demo logins privately (do not paste into logs or tickets):

```sh
cat secrets/demo-credentials.txt
```

## 4. Build and initialise

```sh
PROJECT=cmms-yourname   # must match COMPOSE_PROJECT_NAME if you set it

docker compose -p "$PROJECT" build
docker compose -p "$PROJECT" up -d --wait db
docker compose -p "$PROJECT" --profile ops run --rm migrate
docker compose -p "$PROJECT" exec -T -u postgres db \
  sh -s < docker/postgres/provision-runtime-grants.sh
docker compose -p "$PROJECT" --profile ops run --rm seed
docker compose -p "$PROJECT" up -d app
```

The order is deliberate: migrate → apply restricted runtime grants → seed →
start the normal app. This ordering is documented and operator-enforced: Compose
automatically waits only for database health, not for migrations or grants, so
do not run the final `up -d app` until the earlier steps succeed. Operations run
under separate least-privilege identities (`cmms_migrator` for
migrations/seeding, `cmms_app` for runtime, `cmms_test` for tests).

The database health check is provisioning-aware: it verifies the completion
marker, required roles/memberships, non-superuser runtime, and hardened HBA
(no trust rules or parse errors), not just `pg_isready`. If initialisation was
interrupted, `up -d --wait db` fails instead of reporting a false healthy state.

To recover from an interrupted initialisation safely, confirm the project name
first, then remove and recreate **only that project's** container and volume:

```sh
docker compose -p "$PROJECT" down
docker volume rm "${PROJECT}_pgdata"   # check the exact name with docker volume ls
docker compose -p "$PROJECT" up -d --wait db
```

Never run this against an operational project. Do not use `down -v` on a
project you have not explicitly confirmed.

## 5. Open the application

```sh
curl -fsS "http://127.0.0.1:${APP_PORT:-8080}/up"
```

Then browse to `http://localhost:<APP_PORT>` (for example
`http://localhost:8082`) and sign in with a demo account from
`secrets/demo-credentials.txt`.

## Demo accounts and roles

| Account | Role | State |
|---|---|---|
| `chief@cmms.test` | Chief Engineer | active |
| `tech1@cmms.test` | Technician | active |
| `tech2@cmms.test` | Technician | active |
| `viewer@cmms.test` | Viewer | active |
| `inactive@cmms.test` | Viewer | inactive (login must be rejected) |

Passwords are per-installation and unique per account; they are never stored in
this repository, printed by the installer, or shared between accounts.

## Seed dataset

One vessel; ten assets across at least three ship systems; eight maintenance
plans (three calendar, three running-hour, two dual); six work orders in useful
lifecycle states; six spare items; the three roles above and five demo accounts.
SP-001 remains at 10.00 with its recorded issue history.

## Frontend assets

Assets are compiled inside the `Dockerfile` multi-stage build (`node:22`,
`npm ci`, `vite build`) from the committed lockfile and current source, then
baked into the application image. There is no host Node.js requirement, no source
bind mount, and no `public/build` volume, so rebuilding always serves fresh
assets with no stale or root-owned host artifacts.

Rebuild after changing frontend source:

```sh
docker compose -p "$PROJECT" build app migrate seed test
docker compose -p "$PROJECT" up -d app
```

## Tests

```sh
docker compose -p "$PROJECT" --profile ops run --rm test
```

The `test` service uses the isolated `cmms_test` database and `cmms_test`
identity with `APP_ENV=testing`. Existing bootstrap and `TestCase` safeguards
refuse to run against the development database.

## Start, stop, restart

```sh
docker compose -p "$PROJECT" up -d app       # start
docker compose -p "$PROJECT" stop            # stop without removing
docker compose -p "$PROJECT" restart app      # restart
docker compose -p "$PROJECT" logs -f app      # logs
```

## Troubleshooting

- **`/up` not responding:** check `docker compose -p "$PROJECT" ps` and
  `docker compose -p "$PROJECT" logs app db`. Ensure DB is healthy and migrations
  ran.
- **Database reports unhealthy after `up -d --wait db`:** provisioning did not
  complete (for example a missing/unreadable secret). Inspect
  `docker compose -p "$PROJECT" logs db`, fix the cause, then remove only the
  confirmed project's `pgdata` volume as shown in section 4. A failed
  initialisation is intentionally never reported healthy.
- **`permission denied for database`:** the runtime identity must be `cmms_app`;
  tests use `cmms_test`. Do not point the runtime at the administrator.
- **Seeding fails about credentials:** confirm `secrets/demo-credentials.txt`
  exists (run the generator) and that `CMMS_ALLOW_LEGACY_SEED_PASSWORD` is not
  needed. A fresh install must never use a shared password.
- **Stale frontend:** rebuild the image (`docker compose -p "$PROJECT" build app`)
  and recreate the app container.
- **Port already in use:** change `APP_PORT` and `APP_URL`.
- **Ambiguous project:** always pass `-p` or set `COMPOSE_PROJECT_NAME`.

## Backup and restoration

Docker/PostgreSQL backup, encrypted-archive and verified-restore procedures are
documented in:

- `docs/phase-10b-completion-report.md`
- `docs/phase-10a-2d-completion-report.md`

A fresh installation starts from empty volumes; do not restore an operational
backup into it.

## Uninstall

```sh
docker compose -p "$PROJECT" down        # stop and remove containers; data kept
docker compose -p "$PROJECT" down -v      # DESTRUCTIVE: also deletes databases
rm -rf secrets                            # removes local credentials (irreversible)
```

`down` preserves the PostgreSQL volume; only `down -v` deletes persistent data.
Never run `down -v` against an operational project.
