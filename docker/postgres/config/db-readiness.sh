#!/bin/sh
#
# Provisioning-aware health check for the PostgreSQL container.
#
# pg_isready alone only proves the server accepts connections. A partially
# initialised cluster (for example after a failed role-provisioning step) can
# restart and look "ready" while still using initdb's trust rules and missing
# roles. This check fails closed unless the completion marker exists and the
# live cluster actually has the hardened roles and HBA configuration.
#
# It requires only provisioning state, not application tables, so the migrate
# service can still run once the database is healthy.

set -eu

ADMIN_USER="${POSTGRES_ADMIN_USER:-cmms}"
DB="${POSTGRES_DB:-cmms}"
TEST_DB="${POSTGRES_TEST_DB:-cmms_test}"
PROVISION_TEST_DB="${CMMS_PROVISION_TEST_DB:-false}"
PGDATA="${PGDATA:-/var/lib/postgresql/18/docker}"
MARKER="$PGDATA/.cmms-provisioned"

fail() {
    echo "provisioning not ready: $1" >&2
    exit 1
}

pg_isready -q -U "$ADMIN_USER" -d "$DB" || fail "server not accepting connections"

[ -f "$MARKER" ] || fail "completion marker missing"

run_psql() {
    gosu postgres psql -v ON_ERROR_STOP=1 -U "$ADMIN_USER" -d "$DB" -tAc "$1"
}

[ "$(run_psql "SELECT count(*) FROM pg_roles WHERE rolname IN ('cmms_owner','cmms_migrator','cmms_app')")" = "3" ] \
    || fail "required roles missing"

[ "$(run_psql "SELECT rolcanlogin FROM pg_roles WHERE rolname='cmms_owner'")" = "f" ] \
    || fail "cmms_owner must be NOLOGIN"

[ "$(run_psql "SELECT rolsuper FROM pg_roles WHERE rolname='cmms_app'")" = "f" ] \
    || fail "cmms_app must not be a superuser"

[ "$(run_psql "SELECT rolsuper FROM pg_roles WHERE rolname='cmms_migrator'")" = "f" ] \
    || fail "cmms_migrator must not be a superuser"

[ "$(run_psql "SELECT pg_has_role('cmms_migrator','cmms_owner','member')")" = "t" ] \
    || fail "cmms_migrator is not a member of cmms_owner"

[ "$(run_psql "SELECT count(*) FROM pg_hba_file_rules WHERE error IS NOT NULL OR auth_method = 'trust'")" = "0" ] \
    || fail "HBA has parse errors or trust rules"

[ "$(run_psql "SELECT count(*) FROM pg_hba_file_rules WHERE auth_method = 'scram-sha-256'")" -ge 1 ] \
    || fail "HBA has no SCRAM rules"

[ "$(run_psql "SHOW password_encryption")" = "scram-sha-256" ] \
    || fail "password encryption is not SCRAM"

if [ "$PROVISION_TEST_DB" = "true" ]; then
    [ "$(run_psql "SELECT count(*) FROM pg_roles WHERE rolname IN ('cmms_test_owner','cmms_test')")" = "2" ] \
        || fail "test roles missing"

    [ "$(run_psql "SELECT pg_has_role('cmms_test','cmms_test_owner','member')")" = "t" ] \
        || fail "cmms_test is not a member of cmms_test_owner"

    [ "$(run_psql "SELECT count(*) FROM pg_database WHERE datname='$TEST_DB'")" = "1" ] \
        || fail "test database missing"
fi

echo "provisioning ready"
