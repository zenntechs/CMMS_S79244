# Phase 10A.2B.2 — Credential Rotation and Authentication Security

**Project:** Shipyard CMMS — MNA4003
**Student ID:** S79244
**Phase:** 10A.2B.2 — credential rotation, session invalidation and historical redaction
**Parent checkpoint:** `6d2f86aef321c0461e53d2f14bcb77f1cc00424a`
**Status:** COMPLETE — pending review; not committed or pushed
**Date:** 5 December 2026

## 1. Verdict

**PASS.** Both database role passwords were rotated and synchronised with the
environment files, all ten demonstration-account passwords were rehashed, all
sessions and remember-me tokens were invalidated, and the confirmed historical
literal credentials were redacted. Operational records outside the authorised
authentication fields are unchanged. APP_KEY was not changed.

## 2. Recovery readiness

`recovery-snapshots/phase-10a-2b-20261205-143029/` was verified before rotation:
checksum manifest passed, both dumps readable, role/env/Compose copies present,
files `0600`, directories `0700`, and 920 GB free. Prior scratch restores matched
the operational fingerprints. Additional pre-rotation copies of the three live env
files were made under the private credentials directory. No historical backup was
overwritten.

## 3. Credential generation and handling

- Generated locally with `openssl rand` (cryptographically secure): independent
  development and deployment DB/seed secrets (48 hex characters) and independent
  32-character demo-account secrets.
- No secret was passed in a tool argument, printed, or written to tracked source.
  Values were generated into `0600` files inside `0700` directories.
- Private credential directory: `/home/zensworth/.config/cmms-secrets/` (`0700`).
- Environment files were updated by a local script that reads the secret files,
  preserves ownership/mode, and never echoes values.
- These are permission-restricted plaintext files, not encrypted and not a
  password manager.

## 4. Development database rotation

- Role `cmms` in `cmms_s79244-dev-db-1`, database `cmms`.
- Updated `DB_PASSWORD` in the development source `.env` and Compose `.env`
  (kept byte-identical); `CMMS_SEED_PASSWORD` rotated in both.
- Applied `ALTER ROLE cmms PASSWORD` over the local admin socket without recreating
  the database container or volume.
- Recreated only the development `app` service so the new container environment
  took effect; PostgreSQL was not recreated.
- Result: container env matches the new secret; Laravel connects; `/up` and
  `/login` return 200; `cmms_test` remains the forced test database and the full
  suite passed.

## 5. Deployment database rotation

- Role `cmms` in `cmms_s79244-db-1`, database `cmms`.
- Updated the deployment `.env` (`0640`, group `www-data`); applied
  `ALTER ROLE cmms PASSWORD`; recreated only the deployment `app` service with the
  canonical Compose file.
- Result: container env matches the new secret; Laravel connects; `/up` and
  `/login` return 200. Deployment HEAD and 10 working-tree entries preserved.
- The running DB container still carries the old init-time environment. That is
  existing Compose/init drift for Phase 10A.2C; changing `POSTGRES_PASSWORD`
  interpolation does not alter an existing role password.

## 6. Demonstration-account rotation

All five expected accounts existed in both databases with unchanged UUIDs, emails,
names, roles and active flags. Only the intended authentication fields changed:

| Environment | Accounts rehashed | Inactive preserved |
|---|---|---|
| Development | 5 | `inactive@cmms.test` remains inactive |
| Deployment | 5 | `inactive@cmms.test` remains inactive |

Passwords were hashed with Laravel's `Hash` service through a one-time local
script. No user was created, deleted or reseeded.

## 7. Credential acceptance and rejection

- Database role password rotation succeeded: the stored SCRAM verifier matches the
  new development/deployment secret and does not match the previous secret in both
  environments.
- Laravel login with the new demo passwords succeeds for Chief Engineer,
  Technician One and Viewer in both environments.
- The inactive account is denied.
- The previous shared seed password is rejected for every account in both
  environments.
- Important distinction: the SCRAM verifier comparison confirms only that the
  stored verifier corresponds to the new secret. It does **not** prove that a real
  PostgreSQL connection using an incorrect or previous password is rejected.
  Applicable `pg_hba` rules currently use `trust` for local and host connections,
  so the password is not challenged on the wire at all. Actual password-
  authenticated connection acceptance/rejection is therefore **pending Phase
  10A.2C**, and the trust rules are an explicit production security blocker.

## 8. Session and remember-token invalidation

- Session driver: database; intended store confirmed as the `sessions` table.
- At invalidation time: 74 development sessions / 3 deployment sessions; 1 remember
  token each.
- After truncation: 0 sessions and 0 remember tokens in both. Subsequent authorised
  browser verification may create new legitimate sessions; the zero count is a
  point-in-time invalidation result, not a permanent invariant.
- A browser session that authenticated before truncation was replayed afterwards:
  `/dashboard` redirected to `/login`, proving the old session no longer
  authenticates.
- No cache or unrelated table was cleared.

## 9. Secure local credential delivery

User-only retrieval commands (execute locally; output is not routed to OpenCode):

```
less /home/zensworth/.config/cmms-secrets/dev-demo-logins.txt
less /home/zensworth/.config/cmms-secrets/deploy-demo-logins.txt
less /home/zensworth/.config/cmms-secrets/dev-database-credentials.txt
less /home/zensworth/.config/cmms-secrets/deploy-database-credentials.txt
```

Transfer these into a trusted password manager and verify recovery **before**
removing any redundant plaintext copies. Do not delete the only usable copies.

## 10. Future seed-password handling

`UserSeeder` still uses one shared `CMMS_SEED_PASSWORD` for all five accounts, and
only writes credentials when creating a missing account. The active seed value was
rotated in both environments but no seeder was run. The historical shared seed
value is no longer valid. For Phase 10C, replace the shared seed secret with
per-account or generated-on-install credentials; rotating live passwords does not
change future seeded values.

## 11. APP_KEY assessment

No application `Crypt`/`encrypt`/`decrypt` usage, encrypted Eloquent casts,
signed URLs, queued encrypted payloads (`QUEUE_CONNECTION=sync`), or encrypted
session storage (`SESSION_ENCRYPT=false`) were found. Framework key-rotation
support **is** present: `config/app.php` defines `previous_keys` from
`APP_PREVIOUS_KEYS`, and `Illuminate\Encryption\Encrypter::getPreviousKeys()` plus
`EncryptionServiceProvider` consume it. This is a distinction between an absent
application *configuration/usage* and absent framework *capability* — the
capability exists; the environment variable is simply unset. Cookies are still
signed/encrypted by the framework and depend on APP_KEY.

Because the keys appeared in `0644` historical copies, rotation remains an open
security blocker. Proposed plan: snapshot and back up, stop writes, rotate APP_KEY
in each environment, clear sessions and remember tokens, restart apps, verify
login and every operational flow, and confirm no persisted payload requires the
old key. Although `APP_PREVIOUS_KEYS` support exists, retaining a previously
exposed key would keep it valid for decryption/forgery and would undermine the
intended revocation, so it should not be retained after verification. APP_KEY and
`APP_PREVIOUS_KEYS` remain unchanged in this phase.

## 12. Historical credential redaction

The Phase 5A report contained three literal occurrences of one previous credential
value. Local verification showed it matches no current user password
(`Hash::check` matches: 0) and is not equal to any current or previous DB/seed
secret used in this phase. The three values were replaced with
`[REDACTED — historical credential]`, preserving the surrounding evidence. No
other document was changed. Redaction applies only to the current file; the value
remains in earlier Git commits, so history retention/rewrite decisions stay
explicit.

## 13. Backup encryption status

Backups remain permission-restricted plaintext (`0600` in `0700`); encryption is
outstanding. User-assisted workflow: enter a strong passphrase locally, run
`gpg --symmetric --cipher-algo AES256` over each dump, record a SHA-256 checksum,
decrypt to a temporary location, verify the checksum and a scratch restore, then
store the passphrase in a password manager/offline recovery key before removing
plaintext. No plaintext backup was deleted or encrypted here.

## 14. Regression and security verification

- Full regression against `cmms_test`: **306 passed / 1425 assertions**.
- `composer validate`: valid; `composer audit --locked`: clean; platform
  requirements: pass (PHP 8.4.28).
- `npm audit --omit=dev`: 0 vulnerabilities.
- Development and deployment `/up`: HTTP 200; live DB connectivity OK.
- Minimal role smoke: Chief Engineer 200 on admin users/audit/work orders;
  Technician 403 on admin users and audit, 200 on work orders; Viewer 403 on admin
  users, 200 on audit (per existing policy) and work orders.
- Pint/frontend build reused; no PHP or frontend source changed.

## 15. Complete fingerprints

| Fingerprint | Before | After |
|---|---|---|
| Development complete | `e75a5211b6bbc0b85fcbde17b55f66f39880593c42666d08af58654e89ae00bf` | `d455b2f6e1bd1d8b86a6b9e29fb772f9b67c3dcf079bac0b7ff4f5c34fc3acea` |
| Deployment complete | `0843aec3816e600173a93ab18db5d08bce98b0145f2dde847721f4db27b7821c` | `d0bf85e3948bb6323dce244c458208ce313d32811c94a29520acd16b778ecef1` |
| Development auth-excluded | `a3f0ca8e59c5e988822dfbdf4c4c5a61f7938b1b8a4be81ccc15041a78e3c453` | identical |
| Deployment auth-excluded | `9b6fbe4d50ab7f30fbebf3535736b23b048a3e9dde44c72379fc4e7aa9917ebb` | identical |

Auth-excluded excludes `users.password`, `users.remember_token`,
`users.updated_at` and the `sessions` table only; all other user and operational
fields are included.

## 16. Authorised authentication-field changes

- `users.password` rehashed for the five demo accounts in each environment.
- `users.remember_token` cleared.
- `users.updated_at` advanced by the password save (authorised metadata).
- `sessions` truncated.
No other column, row, role, grant, ownership or schema was changed.

## 17. Operational data preservation

Development migrations 17; `stock_movement_requests` 0; one synthetic audit record;
record 6 `test.variants|test` intact; audit total 6; `SP-001` 10.00. Deployment
synthetic records 0; `SP-001` 10.00; `stock_movement_requests` still absent.
Append-only triggers active (`O`) in both.

## 18. Deployment preservation

HEAD `639af0647b3430c3c606f6941f37d3cbcba85600`; status hash
`7003c1dec26f058109330b327f0aa73b6889d2a9a98eac4a0a69c8811c7e98a3`;
10 working-tree entries preserved; tracked source and `composer.lock` unchanged.

## 19. Repository changed files

Four files, all documentation; no commit or push.

- `docs/phase-10a-2b-2-completion-report.md` (added)
- `docs/phase-10-progress.md` (modified)
- `docs/decision-log.md` (modified)
- `docs/phase-5a-environment-report.md` (three credential values redacted)

No application, dependency, frontend, migration, configuration, environment value
in Git, protected planning document or deployment source was modified.

## 20. Rollback readiness

Pre-rotation env copies and old secrets are in
`/home/zensworth/.config/cmms-secrets/work/` (`0600`). Administrative recovery uses
the local trusted socket (`docker exec -u postgres ... psql -U cmms`), which does
not depend on the role password. If a rotation fails: stop, correct config or issue
a fresh replacement secret, and only restore an old secret for emergency local
recovery. Do not restore operational databases to undo a password change, do not
recreate volumes, and do not reintroduce insecure permissions.

## 21. Remaining security blockers

- APP_KEY rotation and verification (keys exposed historically); `APP_PREVIOUS_KEYS`
  support exists but is unset.
- PostgreSQL `pg_hba` `trust` rules are an explicit production security blocker:
  rotation is complete but enforced password authentication and
  password-authenticated rejection are unverified until 10A.2C, alongside
  least-privilege role, ownership and init/live reconciliation.
- Distinct session cookie names and final session configuration (10A.2D).
- Backup encryption and historical snapshot retention/redaction policy; the
  redacted value remains in Git history.
- Older deployment source and its six dependency advisories (release process).
- HTTPS, Secure cookies, HSTS, trusted proxies and final APP_URL; CSP hardening;
  clean-install ownership; final DR/clean-install verification.

## 22. Phase 10A.2C readiness

Ready for approval only. Database credentials, demo accounts, sessions and the
confirmed historical literal values are rotated/redacted; PostgreSQL privileges,
`pg_hba`, init-mount drift and APP_KEY remain untouched. No commit or push has
been performed.
