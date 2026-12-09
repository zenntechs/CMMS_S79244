#!/bin/sh

set -eu

: "${POSTGRES_DB:?POSTGRES_DB is required}"
CONFIG_DIR="${CMMS_POSTGRES_CONFIG_DIR:-/opt/cmms-postgres/config}"
SECRETS_DIR="${CMMS_INIT_SECRETS_DIR:-/run/secrets}"
PGDATA="${PGDATA:-/var/lib/postgresql/data}"
TEST_DB="${POSTGRES_TEST_DB:-cmms_test}"
PROVISION_TEST_DB="${CMMS_PROVISION_TEST_DB:-false}"

CMMS_APP_PASSWORD="$(cat "$SECRETS_DIR/cmms_app_password")"
CMMS_MIGRATOR_PASSWORD="$(cat "$SECRETS_DIR/cmms_migrator_password")"
export CMMS_APP_PASSWORD CMMS_MIGRATOR_PASSWORD

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<'EOSQL'
\getenv app_pw CMMS_APP_PASSWORD
\getenv migrator_pw CMMS_MIGRATOR_PASSWORD
\getenv dbname POSTGRES_DB

DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'cmms_owner') THEN
        CREATE ROLE cmms_owner NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'cmms_migrator') THEN
        CREATE ROLE cmms_migrator LOGIN;
    END IF;
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'cmms_app') THEN
        CREATE ROLE cmms_app LOGIN;
    END IF;
END
$$;

ALTER ROLE cmms_owner NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS;
ALTER ROLE cmms_migrator LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS PASSWORD :'migrator_pw';
ALTER ROLE cmms_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS PASSWORD :'app_pw';
GRANT cmms_owner TO cmms_migrator;
ALTER ROLE cmms_migrator SET role = cmms_owner;

ALTER DATABASE :"dbname" OWNER TO cmms_owner;
ALTER SCHEMA public OWNER TO cmms_owner;
REVOKE ALL ON DATABASE :"dbname" FROM PUBLIC;
GRANT CONNECT ON DATABASE :"dbname" TO cmms_app, cmms_migrator;
REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO cmms_app, cmms_migrator;
EOSQL

if [ "$PROVISION_TEST_DB" = "true" ]; then
    CMMS_TEST_PASSWORD="$(cat "$SECRETS_DIR/cmms_test_password")"
    export CMMS_TEST_PASSWORD
    psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<EOSQL
\getenv test_pw CMMS_TEST_PASSWORD

DO \$\$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'cmms_test_owner') THEN
        CREATE ROLE cmms_test_owner NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'cmms_test') THEN
        CREATE ROLE cmms_test LOGIN;
    END IF;
END
\$\$;

ALTER ROLE cmms_test_owner NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS;
ALTER ROLE cmms_test LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS PASSWORD :'test_pw';
GRANT cmms_test_owner TO cmms_test;
ALTER ROLE cmms_test SET role = cmms_test_owner;

SELECT format('CREATE DATABASE %I OWNER cmms_test_owner', '$TEST_DB')
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = '$TEST_DB')
\gexec
ALTER DATABASE "$TEST_DB" OWNER TO cmms_test_owner;
REVOKE ALL ON DATABASE "$TEST_DB" FROM PUBLIC;
GRANT CONNECT ON DATABASE "$TEST_DB" TO cmms_test;
EOSQL

    psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$TEST_DB" <<'EOSQL'
REVOKE ALL ON SCHEMA public FROM PUBLIC;
ALTER SCHEMA public OWNER TO cmms_test_owner;
GRANT USAGE ON SCHEMA public TO cmms_test_owner, cmms_test;
EOSQL
fi

install -m 0600 -o postgres -g postgres "$CONFIG_DIR/pg_hba.conf" "$PGDATA/pg_hba.conf"
install -m 0600 -o postgres -g postgres "$CONFIG_DIR/pg_ident.conf" "$PGDATA/pg_ident.conf"
# The temporary init server listens only on the Unix socket, so reload through
# the local socket (peer authentication via admin_map) rather than TCP.
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" -c 'SELECT pg_reload_conf();'

# Completion marker: written only after roles, test provisioning (when
# enabled), hardened HBA installation and reload all succeeded. The readiness
# check additionally inspects the live cluster, so the marker alone is never
# sufficient. It lives in PGDATA so it is scoped to this cluster.
printf 'cmms-provisioning-v1\n' > "$PGDATA/.cmms-provisioned"
chmod 0600 "$PGDATA/.cmms-provisioned"
