# TRAVELGUARD — Authentication & Authorization Audit

## Implemented source behaviour

- Registration validates email/name and enforces a 12-character password minimum (maximum 200 bytes), hashes with `password_hash(PASSWORD_DEFAULT)`, creates a `user` role and profile row in a transaction, then regenerates the session ID.
- Login normalizes email, verifies the password hash and active account status, optionally rehashes an older password hash, regenerates the session ID and stores user ID, email, role and display name in the session.
- Session cookie is named `TRAVELGUARDSESSID`, HttpOnly and SameSite=Lax; Secure is enabled when HTTPS is detected. Session idle timeout is 30 minutes.
- `tg_require_user()` reloads account state and role from the database on protected requests, checks `session_version`, and rejects suspended/deleted or stale sessions.
- `tg_require_admin()` enforces the `admin` role server-side.
- CSRF tokens are random 32-byte values checked with `hash_equals`; mutating JSON APIs expect `X-CSRF-Token` or form `_csrf`.
- Login, registration, forgot and reset actions have session/IP-based rate limits.
- Logout destroys the session and clears its cookie.
- Password change/reset increments `session_version` to invalidate other sessions.
- Password reset tokens are stored as SHA-256 hashes with a 30-minute expiry and marked used after reset.
- Admin status changes are reflected because account status is reloaded for every protected request; role changes are also reloaded from the database.

## Defect fixed

The password-rehash branch on login previously incremented `session_version`, but the session then stored the pre-update value from the fetched row. That made the next protected request fail the session-version comparison. The rehash now updates only `password_hash`; explicit password changes and reset continue to increment `session_version`.

## Feature status

| Flow | Source status | End-to-end status in this audit |
|---|---|---|
| Register | Implemented in `api/auth.php` | Not tested against target DB |
| User login | Implemented | Not tested against target DB |
| Administrator login | Same login flow, role loaded from DB | Owner reports it works locally; not independently verified |
| Logout | Implemented in `api/auth.php` and `logout.php` | Not tested with live session |
| Session persistence / 30-minute idle timeout | Implemented | Not browser-tested |
| Protected page access | `dashboard.php`, `app.php`, `admin.php` call guards | Static inspection only |
| User/admin role separation | Admin pages and admin APIs call `tg_require_admin()` | Static inspection only |
| Password hashing | `password_hash` / `password_verify` | Static inspection only |
| Session invalidation | `session_version` checked; change/reset increments it | Static inspection; rehash bug fixed |
| Input validation | Shared validation helpers plus endpoint-specific checks | Static inspection |
| Forgot password delivery | Token logic exists, SMTP delivery absent | Not operational end-to-end |

## Required live tests

Use a normal test account and a separate admin account. Do not share passwords or hashes. Verify user registration, login, refresh/session persistence, logout, protected-page redirect, direct admin URL/API 403 for a normal user, admin access, account suspension invalidation, password change invalidating other sessions, and reset-token expiry/use. Exact steps are in `PHASE-0-LARAGON-TESTING.md`.
