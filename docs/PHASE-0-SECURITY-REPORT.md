# TRAVELGUARD — Security Audit

## Controls found in the uploaded source

- PDO uses exception mode, associative fetch mode and `ATTR_EMULATE_PREPARES=false`.
- User-supplied values are generally bound as parameters; dynamic destination update columns come from a fixed allowlist.
- `e()` uses `htmlspecialchars` with quotes and UTF-8 for HTML output.
- Session cookies use HttpOnly and SameSite=Lax; Secure follows HTTPS.
- Login regenerates the session ID; idle timeout is 30 minutes.
- CSRF token validation uses `hash_equals`; write APIs call the CSRF guard.
- Authentication and admin authorization are checked server-side.
- User-owned data queries use the current user ID in predicates.
- Passwords use PHP's password hashing APIs; reset tokens are hashed at rest and expire.
- Login/register/forgot/reset have rate limits.
- API JSON uses `nosniff`, private/no-store caching and request IDs.
- Generic exception handling avoids returning raw stack traces; database exceptions now map to HTTP 503.
- Root `.htaccess` disables directory listing, blocks hidden files and sensitive extensions; config/database/includes/storage directories have deny rules.
- Report download validates the stored filename pattern and confirms report ownership before reading from private storage.
- No user file-upload endpoint was found.

## Findings / residual risks

1. **SMTP is absent.** Forgot-password requests do not deliver reset tokens by email. This is a functional/security support limitation, not a leak of tokens in the HTTP response.
2. **Apache rule enforcement depends on server configuration.** Confirm Laragon Apache permits `.htaccess` overrides and that the project is not served by a configuration that ignores these rules.
3. **Migration DDL retry resilience:** migration 004 and 007 `ADD COLUMN` statements are not guarded for an interrupted partial migration. The owner reports they were successfully applied; do not re-run against production without checking the ledger and columns.
4. **Provider configuration trust:** the political advisory endpoint is configured server-side in `.env` and accepts HTTPS. Keep it administrator-controlled and validate the official source before enabling it.
5. **Third-party map tiles:** OpenStreetMap requests are made by the browser; use the service in accordance with its tile policy.
6. **Browser runtime XSS review is incomplete.** First-party admin render paths escape dynamic values, but full interactive browser testing was unavailable.
7. **No file-upload path exists.** Upload validation cannot be assessed because there is no upload feature in the current API.

## Stabilization fixes made

- `check-db.php` and `create-db.php` now return 404 outside CLI and no longer echo raw PDO exception messages.
- Login password rehash no longer causes a stale `session_version` mismatch.
- Uncaught `DatabaseException` now yields HTTP 503 rather than a generic 500.

## Not tested

Live SQL injection probes, stored/reflected XSS payloads, CSRF replay, cross-account ownership, brute-force rate limits, session fixation, cookie flags under actual HTTPS, direct `.env`/storage URL denial and admin/user privilege escalation were not run against the target Laragon server. Static code review is not a penetration test.
