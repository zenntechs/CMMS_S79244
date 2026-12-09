#!/bin/sh
#
# Root-run wrapper for the PostgreSQL container.
#
# Docker Compose file-backed secrets keep the host owner (often uid 1000) and
# mode 0600. The official postgres entrypoint re-executes as the postgres user
# before running the init scripts, so those scripts cannot read the mounted
# files. This wrapper copies only the required credentials into a restricted
# container-local directory owned by the postgres user, then hands control to
# the official entrypoint (which still drops privileges before starting the
# server). Secrets are never printed and never written to PGDATA.
#
# Contract:
#   CMMS_SECRETS_SOURCE_DIR  mounted Docker secrets (default /run/secrets)
#   CMMS_INIT_SECRETS_DIR   staged, postgres-readable directory
#                           (default /run/cmms-secrets)
#
# The staged directory is tmpfs-mounted by Compose and disappears with the
# container; the original 0600/0700 host protections are unchanged.

set -eu

SOURCE_DIR="${CMMS_SECRETS_SOURCE_DIR:-/run/secrets}"
STAGE_DIR="${CMMS_INIT_SECRETS_DIR:-/run/cmms-secrets}"

pg_uid="$(id -u postgres)"
pg_gid="$(id -g postgres)"

mkdir -p "$STAGE_DIR"
chmod 0700 "$STAGE_DIR"
chown "$pg_uid:$pg_gid" "$STAGE_DIR"

for source in "$SOURCE_DIR"/*; do
    if [ ! -f "$source" ]; then
        continue
    fi

    name="$(basename "$source")"
    target="$STAGE_DIR/$name"
    temporary="$STAGE_DIR/.${name}.tmp"

    cp "$source" "$temporary"
    chown "$pg_uid:$pg_gid" "$temporary"
    chmod 0400 "$temporary"
    mv "$temporary" "$target"
done

export CMMS_INIT_SECRETS_DIR="$STAGE_DIR"

# Compose clears the image CMD when an entrypoint override is used, so fall back
# to the official default server command.
if [ "$#" -eq 0 ]; then
    set -- postgres
fi

exec /usr/local/bin/docker-entrypoint.sh "$@"
