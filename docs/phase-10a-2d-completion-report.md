# Phase 10A.2D Completion Report

**Date:** 7 December 2026

**Verdict:** PASS, with the user-assisted encrypted-backup step explicitly pending
and deferred to Phase 10B acceptance. No commit or push was performed.

## 1. Scope and authorisation

This phase completed the remaining application-security configuration: independent
APP_KEY rotation, distinct session cookies, session invalidation, targeted
remediation of the demonstration-account credential exposure, backup-encryption
workflow documentation, a brief CSP/header assessment, dependency audits, final
regression and Phase 10A closeout. It did not change business logic, database
privileges, tracked deployment source, PostgreSQL containers or volumes, and did
not begin Phase 10B.

## 2. APP_KEY dependency assessment and rotation

The accepted dependency assessment was reused and targeted confirmation found no
persistent encryption dependency that blocks rotation:

- No encrypted database casts or custom encrypted columns.
- No application `Crypt`/`encrypt`/`decrypt` usage.
- No signed URLs or signed-route generation.
- No encrypted queued payloads or `ShouldBeEncrypted` jobs.
- `SESSION_ENCRYPT=false` in both environments.
- `APP_PREVIOUS_KEYS` unset/empty.

Protected pre-rotation artifacts were created before the change. Independent
cryptographically secure, Laravel-compatible `base64:` keys were generated for
development and deployment and written directly to the protected runtime env
files. No key was printed.

Verification: the two new keys are distinct; each running application’s active
key equals its new value and differs from its previous value; `APP_PREVIOUS_KEYS`
is unset in both; the previous keys are no longer accepted by the running
configuration. Only the application containers were recreated; PostgreSQL
containers were not touched. Demonstration-account passwords remained valid
throughout the APP_KEY rotation (the later targeted rotation was for the separate
exposure incident).

## 3. Credential-exposure incident and targeted remediation

**Cause:** during demonstration-password verification, a Tinker invocation echoed
the prepared PHP source, including the ten demonstration-account passwords, into
tool output. The values were not written to disk or Git, but they appeared in
retained tool output and session history.
**Affected category:** the five development and five deployment demonstration
accounts (`chief@`, `tech1@`, `tech2@`, `viewer@`, `inactive@cmms.test`).
No database role, administrator, migrator, test, seed or APP_KEY credential was
exposed.

**Remediation:** exactly those ten passwords were rotated with a reviewed,
standalone, file-fed script. It read protected credential files internally,
generated bcrypt hashes, wrote hash-only SQL, and never embedded credentials in
executable source, arguments or output. Temporary secret-bearing files were
`0600`, outside Git, and deleted afterwards.

Verified for both environments:

- Old passwords rejected: **5/5** each.
- Replacement passwords matched their intended account: **5/5** each.
- Four active accounts authenticate; the inactive account remains denied.
- Account IDs, names, emails, roles, active/inactive states and database
  privileges unchanged.
- Sessions and remember tokens invalidated after rotation.

The protected user-accessible files
`/home/zensworth/.config/cmms-secrets/dev-demo-logins.txt` and
`deploy-demo-logins.txt` were updated in place, `0600`, protected parents
unchanged. Rotation cannot erase the earlier appearance in retained tool output
or session history.

## 4. Session isolation and cookie security

Configured cookie names:

| Environment | Cookie |
|---|---|
| Development | `cmms_s79244_dev_session` |
| Deployment | `cmms_s79244_session` |

Verified with isolated programmatic HTTP client contexts (cookie jars) against
both environments; browser automation was not performed. This demonstrates
session-cookie isolation and authentication behaviour, not a full browser
compatibility test:

- Independent cookie names; login to one does not authenticate the other.
- `HttpOnly` enabled; `SameSite=Lax`; host-only (no `Domain`); `Path=/`.
- `Secure` remains disabled for local HTTP access.
- Session ID regenerates after successful login.
- Logout invalidates the session; the pre-logout cookie is rejected.
- CSRF rejection works (419 without a token).
- Chief-engineer-only route allows `chief`, denies `viewer` (403).
- Inactive account cannot authenticate.
- Simultaneous authenticated development and deployment contexts succeed
  independently; each environment’s cookie is rejected by the other.

Old pre-rotation session rows were deleted; both `sessions` tables are empty and
no remember tokens remain.

## 5. Backup-encryption workflow (PENDING user action)

Existing recovery artifacts remain at restrictive permissions (`0700`
directories, `0600` files) and were not deleted or modified. A user-controlled
GPG symmetric workflow is prepared; it is **not yet executed or verified**, so
backup encryption remains pending and must be accepted with Phase 10B.

User-assisted commands (run locally, enter the passphrase only at the GPG
pinentry prompt). `set -o pipefail` ensures a failed encryption or extraction
stage cannot be masked by a later successful stage:

```bash
set -euo pipefail
umask 077
SNAP=/home/zensworth/laravel/recovery-snapshots
OUT=/home/zensworth/laravel/recovery-snapshots-encrypted
mkdir -p "$OUT"
tar -C "$SNAP" -czf - phase-10a-2c-3-20261207-213843 phase-10a-2d-20261207-220210 \
  | gpg --symmetric --cipher-algo AES256 --output "$OUT/phase-10a-recovery.tar.gz.gpg"

# Decrypt to a protected temporary file, then verify it is a valid gzip stream.
# Listing alone is not proof of recoverability; extraction and checksum follow.
TMP_ARCHIVE="$(mktemp /tmp/opencode/cmms-restore.XXXXXX.tar.gz)"
TMP_DIR="$(mktemp -d /tmp/opencode/cmms-restore.XXXXXX)"
trap 'rm -f "$TMP_ARCHIVE"; rm -rf "$TMP_DIR"' EXIT
chmod 600 "$TMP_ARCHIVE"
gpg --decrypt "$OUT/phase-10a-recovery.tar.gz.gpg" > "$TMP_ARCHIVE"
tar -tzf "$TMP_ARCHIVE" >/dev/null
tar -C "$TMP_DIR" -xzf "$TMP_ARCHIVE"
( cd "$TMP_DIR/phase-10a-2c-3-20261207-213843" && sha256sum -c SHA256SUMS --quiet && echo "checksum=ok" )
```

The protected temporary extraction is `0600`/`0700` and removed on exit. The
encrypted archive must also be restored into an isolated disposable database
container to confirm recovery, not merely unpacked. The original plaintext
recovery artifacts must be preserved until the encrypted copy is decrypted,
checksum-verified, restored and explicitly approved for removal.

## 6. Remaining security assessment

- **Security headers:** `X-Content-Type-Options: nosniff`,
  `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`,
  and a restrictive `Permissions-Policy` are applied by existing middleware.
- **CSP:** a policy is present with `default-src 'self'`, `frame-ancestors
  'none'`, `base-uri 'self'` and `form-action 'self'`. It still allows
  `script-src 'self' 'unsafe-inline'` and `style-src 'self' 'unsafe-inline'`,
  which weakens XSS protection. This is an assessed improvement, not
  automatically a mandatory refactor: tightening requires a dedicated nonce/hash
  change without breaking working forms or scripts, and is deferred to Phase 11.
- **HTTPS:** HSTS, Secure cookies, HTTPS redirects and trusted-proxy handling are
  not enabled because both environments use local HTTP. Required production
  configuration is recorded in §13.
- **Dependencies:** current development release passes `composer audit --locked`
  and `npm audit --omit=dev` with zero advisories/vulnerabilities.
- **Deployment `cmms_test`:** pre-existing database remains owned by `cmms`. The
  restricted runtime role `cmms_app` is denied access. It was preserved, not
  deleted or modified.

## 7. Operational preservation

| Item | Development | Deployment |
|---|---|---|
| Complete fingerprint | `6cec5f8dcd6e32c78ce73affb4651d3bbacdfa46fd85b5406c7b530f35d33e5c` | `4256a40dc27d1f5683e9160f38edc69a85b39cc50c783771a34de9d150f0678c` |
| Auth-excluded fingerprint | `a3f0ca8e…8e3c453` (exact) | `9b6fbe4d…aa9917ebb` (exact) |
| Migrations | 17 | 16 |
| Audit total | 6 | 5 |
| Synthetic audit record 6 | exactly once | 0 |
| `stock_movement_requests` | 0 rows | absent |
| `SP-001` | 10.00 | 10.00 |
| Integrity triggers | 5 | 5 |
| Invalid constraints | 0 | 0 |

The complete fingerprints changed only because the authorised rotation replaced
the `users.password` hashes. `remember_token` was cleared but is excluded from
both definitions; `updated_at` and all other fields were untouched. The
authentication-excluded fingerprints are byte-identical to the accepted baseline.
Object ownership remains 25/25 and 24/24; roles, memberships and grants were not
changed. Administrative peer access still works; zero `trust` rules and zero
`pg_hba` parse errors.

## 8. Container and volume preservation

- Development PostgreSQL container: `acc9da5575d2` (unchanged).
- Deployment PostgreSQL container: `7bbf69a56310` (unchanged).
- Development volume `cmms_s79244-dev_pgdata`: `2026-11-26T16:04:26+08:00`.
- Deployment volume `cmms_s79244_pgdata`: `2026-11-20T14:12:03+08:00`.
- Only application containers were recreated. No database or volume was deleted,
  reinitialised or restored over. No disposable verification resources remain.

## 9. Repository preservation

- Development `HEAD`: `27ff78914fd99ec5a189f114aa2458d5845667aa`.
- Deployment `HEAD`: `639af0647b3430c3c606f6941f37d3cbcba85600`.
- Deployment status hash: `1c43370c8c49319ce47aeb70459888ef9fce52d82873f50a0b6a37ec226d5e18`,
  all 14 entries preserved.
- No tracked deployment source was modified. No commit or push was performed in
  either repository.

## 10. Regression and audits

- Full suite against `cmms_test` only: **306 tests / 1425 assertions, all passing**.
- `composer audit --locked`: no advisories.
- `npm audit --omit=dev`: 0 vulnerabilities.
- Both applications remain healthy; all four operational containers healthy;
  both `/up` endpoints return HTTP 200.

## 11. Secret containment

Changed repository files are limited to documentation. A safe value-comparison
scan against all current protected database, APP_KEY and demonstration secrets
found no matches in changed files. The only credential exposure was the
demonstration-password incident described in §3; it was remediated and reported
without reproducing values. No new secret was written to Git.

## 12. Deferred Phase 11 production requirements

- HTTPS termination and HTTP→HTTPS redirect.
- `SESSION_SECURE_COOKIE=true` and trusted-proxy configuration.
- HSTS after HTTPS is stable.
- CSP tightening to remove `unsafe-inline` with nonces/hashes.
- APP_KEY operational rotation procedure and key-history policy.
- Encrypted backup/restore acceptance and key management.
- Deployment source replacement with the accepted development release and
  dependency remediation.

## 13. Remaining Phase 10B, 10C and Phase 11 items

- Phase 10B: execute the user-assisted encrypted backup, verify decryption and
  isolated restore, then accept removal of plaintext copies.
- Phase 10C: final operational acceptance, documentation closeout and
  clean-install verification. External Compose reproducibility remains subject to
  that clean-install verification; the authoritative development Compose file is
  environment-specific and outside Git, with its required composition documented
  in the Phase 10A.2C.3 report.
- Phase 11: production HTTPS/proxy/cookie/HSTS configuration, CSP hardening,
  deployment release alignment and dependency remediation.

## 14. Phase 10A status

Phase 10A is functionally complete for the assignment scope: least-privilege
PostgreSQL roles, reproducible provisioning, separated credentials, hardened
authentication, independent APP_KEYs, isolated sessions, targeted credential
remediation, audits, regression and documented residual risks. Encrypted backup
completion is the only outstanding Phase 10A security item and is explicitly
deferred to Phase 10B.

## 15. Conclusion

All Phase 10A.2D implementation and verification steps passed, with the
user-assisted encrypted-backup step pending. The credential-exposure incident was
contained and remediated by rotating exactly the ten affected demonstration
passwords. This phase stops without a commit or push, awaiting Git checkpoint
approval.
