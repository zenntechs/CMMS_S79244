#!/bin/sh
#
# Generate per-installation credentials for the portable CMMS installation.
#
# This script is safe to run repeatedly. It preserves any existing non-empty
# credential, generates only what is missing, and never prints a secret value.
# Randomness comes from the already-required `postgres:18-alpine` image, so the
# host needs only Docker (no PHP, Node.js or OpenSSL).
#
# Usage:
#   scripts/install/generate-credentials.sh
#
# Optional environment:
#   CMMS_SECRETS_DIR  Directory for generated secrets (default: <repo>/secrets)
#   CMMS_ENV_FILE     Environment file to prepare (default: <repo>/.env)
#   CMMS_RANDOM_IMAGE Docker image used for randomness (default: postgres:18-alpine)

set -eu

umask 077

SCRIPT_DIR="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"
ROOT_DIR="$(CDPATH= cd -- "$SCRIPT_DIR/../.." && pwd)"
SECRETS_DIR="${CMMS_SECRETS_DIR:-$ROOT_DIR/secrets}"
ENV_FILE="${CMMS_ENV_FILE:-$ROOT_DIR/.env}"
ENV_EXAMPLE="$ROOT_DIR/.env.example"
RANDOM_IMAGE="${CMMS_RANDOM_IMAGE:-postgres:18-alpine}"

fail() {
    printf 'credential-generation: FAIL: %s\n' "$1" >&2
    exit 1
}

command -v docker >/dev/null 2>&1 || fail "docker is required but was not found on PATH"
[ -f "$ENV_EXAMPLE" ] || fail ".env.example is missing at $ENV_EXAMPLE"

# --- Random helpers (run inside Docker; nothing is printed to the terminal) ---
random_hex() {
    docker run --rm --network none --user 0 "$RANDOM_IMAGE" \
        sh -c 'od -An -tx1 -N32 /dev/urandom | tr -d " \n"'
}

random_app_key() {
    docker run --rm --network none --user 0 "$RANDOM_IMAGE" \
        sh -c 'printf "base64:%s" "$(head -c 32 /dev/urandom | base64 | tr -d "\n")"'
}

valid_secret() {
    # Length floor and no whitespace; generated values are hex or base64.
    case "$1" in
        *[!A-Za-z0-9+/=:_.-]*) return 1 ;;
    esac
    [ "${#1}" -ge 32 ]
}

valid_app_key() {
    case "$1" in
        base64:*)
            # 32 random bytes encode to 44 base64 chars (43 without padding).
            [ "${#1}" -ge 50 ]
            ;;
        *)
            # A raw Laravel key must be at least 32 characters.
            [ "${#1}" -ge 32 ]
            ;;
    esac
}

# --- Prepare the protected secrets directory ---
mkdir -p "$SECRETS_DIR"
chmod 700 "$SECRETS_DIR"

write_secret_file() {
    name="$1"
    shift
    target="$SECRETS_DIR/$name"
    if [ -e "$target" ]; then
        if [ ! -s "$target" ]; then
            fail "existing secret file '$name' is empty; refusing to overwrite or guess"
        fi
        printf 'credential-generation: kept %s\n' "$name"
        return 0
    fi

    value="$("$@")"
    if [ -z "$value" ] || ! valid_secret "$value"; then
        fail "generated value for '$name' failed validation"
    fi

    tmp="$target.tmp.$$"
    printf '%s\n' "$value" >"$tmp"
    chmod 600 "$tmp"
    mv "$tmp" "$target"
    printf 'credential-generation: generated %s\n' "$name"
}

write_secret_file postgres_admin_password random_hex
write_secret_file cmms_app_password random_hex
write_secret_file cmms_migrator_password random_hex
write_secret_file cmms_test_password random_hex

# --- Per-account demo credentials (contract only; consumed in Phase 10C.2B) ---
DEMO_FILE="$SECRETS_DIR/demo-credentials.txt"
if [ -e "$DEMO_FILE" ]; then
    if [ ! -s "$DEMO_FILE" ]; then
        fail "existing demo-credentials.txt is empty; refusing to overwrite"
    fi
    printf 'credential-generation: kept demo-credentials.txt\n'
else
    accounts='chief@cmms.test
tech1@cmms.test
tech2@cmms.test
viewer@cmms.test
inactive@cmms.test'
    tmp="$DEMO_FILE.tmp.$$"
    : >"$tmp"
    printf '%s\n' "$accounts" | while IFS= read -r email; do
        [ -n "$email" ] || continue
        password="$(random_hex)"
        if ! valid_secret "$password"; then
            rm -f "$tmp"
            fail "generated demo password failed validation"
        fi
        # One email<TAB>password line per account. Values are never printed.
        printf '%s\t%s\n' "$email" "$password" >>"$tmp"
    done
    chmod 600 "$tmp"
    mv "$tmp" "$DEMO_FILE"
    printf 'credential-generation: generated demo-credentials.txt\n'
fi

# --- Prepare .env (non-secret configuration + APP_KEY) ---
env_created=no
if [ ! -e "$ENV_FILE" ]; then
    cp "$ENV_EXAMPLE" "$ENV_FILE"
    env_created=yes
    printf 'credential-generation: created .env from .env.example\n'
fi
chmod 600 "$ENV_FILE"

app_key_line="$(grep -E '^APP_KEY=' "$ENV_FILE" 2>/dev/null || true)"
app_key_value="${app_key_line#APP_KEY=}"

generate_app_key() {
    new_key="$(random_app_key)"
    if [ -z "$new_key" ] || [ "${#new_key}" -lt 40 ]; then
        fail "generated APP_KEY failed validation"
    fi
    tmp="$ENV_FILE.tmp.$$"
    # Replace only the APP_KEY line; keep every other line untouched.
    NEW_KEY="$new_key" awk '
        BEGIN { done = 0 }
        /^APP_KEY=/ { print "APP_KEY=" ENVIRON["NEW_KEY"]; done = 1; next }
        { print }
        END { if (!done) print "APP_KEY=" ENVIRON["NEW_KEY"] }
    ' "$ENV_FILE" >"$tmp"
    chmod 600 "$tmp"
    mv "$tmp" "$ENV_FILE"
    printf 'credential-generation: generated APP_KEY in .env\n'
}

if valid_app_key "$app_key_value"; then
    printf 'credential-generation: kept existing APP_KEY in .env\n'
elif [ -z "$app_key_value" ] || [ "$app_key_value" = "base64:" ]; then
    # Empty/placeholder initialisation is only allowed for a clearly new
    # install (no previous .env) or an explicit opt-in. Never rotate silently.
    if [ "$env_created" = yes ] || [ "${CMMS_ALLOW_APP_KEY_INIT:-0}" = "1" ]; then
        generate_app_key
    else
        fail "APP_KEY is empty in an existing .env; set CMMS_ALLOW_APP_KEY_INIT=1 to initialise a new key"
    fi
else
    fail "existing APP_KEY is malformed, undersized or inconsistent; refusing to rotate it automatically"
fi

# --- Fixed-format summary (no secret values) ---
printf 'credential-generation: secrets_dir=%s mode=%s\n' "$SECRETS_DIR" "$(stat -c '%a' "$SECRETS_DIR" 2>/dev/null || stat -f '%Lp' "$SECRETS_DIR")"
printf 'credential-generation: PASS\n'
