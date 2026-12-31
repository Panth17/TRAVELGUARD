# TRAVELGUARD Phase 4 — Rollback Guide

Phase 4 adds no database migration and does not require a schema rollback.

1. Back up the current modified project before rollback.
2. Restore only the changed files listed in `PHASE-4-FILE-MANIFEST.txt` from your pre-Phase-4 backup if you need to revert.
3. Remove the new files `profile.php`, `notifications.php`, `assets/css/profile.css`, `assets/js/profile.js`, `assets/js/notifications.js`, and `tests/phase4-workspace-static-test.php` if reverting completely.
4. Restore the pre-Phase-4 versions of `api/workspace.php`, `api/notifications.php`, `dashboard.php`, `includes/app-sidebar.php`, and `includes/nav-config.php`.
5. No database tables or records need to be dropped. User profile/preference/trip/saved-destination changes made by users remain in the existing tables.
6. Keep `.env` and all database credentials untouched.
