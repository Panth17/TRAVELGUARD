# TRAVELGUARD Phase 4 — Installation Guide

1. Back up `C:\laragon\www\test` and the `travelguard` database.
2. Extract the ZIP. Copy the contents of its `test` directory into `C:\laragon\www\test`.
3. Keep your existing local `.env` unchanged. The ZIP intentionally excludes `.env`.
4. Start Laragon and ensure Apache/Nginx and MySQL are running.
5. No Phase 4 migration is required. Do not reset or recreate the database.
6. Sign in with an existing active user account.
7. Open and test:
   - `http://localhost/test/dashboard.php`
   - `http://localhost/test/profile.php`
   - `http://localhost/test/notifications.php`
8. Verify profile update with a unique email address, password change, preference save, save/remove destination, create/edit/delete trip, and notification read actions.
9. If the project is installed under a different base URL, update only the existing app base-path setting using the project's established configuration; do not replace database credentials.

## Manual checks
- Test with two separate user accounts and confirm neither can alter the other's trip, saved destination or notification.
- Test invalid dates and duplicate email addresses.
- Test password change in a second browser session and confirm that the other session is rejected.
- Confirm notification records appear only when the existing alert-notification workflow has created them.
