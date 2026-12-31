# TRAVELGUARD — Phase 0 File Change Manifest

## Modified files

- `.env.example` — safe placeholder DB username/password.
- `README.md` — corrected project status and Laragon setup instructions.
- `api/auth.php` — password rehash no longer bumps the session version.
- `check-db.php` — CLI-only and generic error output.
- `create-db.php` — CLI-only and generic error output.
- `dashboard.php` — corrected stale comment describing the current authenticated/database-backed page.
- `includes/bootstrap.php` — database exceptions return HTTP 503.
- `includes/diagnostics.php` — verifies all 22 application tables and migration ledger entries 001–007; Laragon hint.
- `tests/phase3a-schema-test.php` — expects migrations 002–007 and all 22 application tables.

## New documentation files

- `docs/PHASE-0-AUDIT-REPORT.md`
- `docs/PHASE-0-ARCHITECTURE.md`
- `docs/PHASE-0-DATABASE-REPORT.md`
- `docs/PHASE-0-AUTH-REPORT.md`
- `docs/PHASE-0-API-INVENTORY.md`
- `docs/PHASE-0-FRONTEND-REPORT.md`
- `docs/PHASE-0-SECURITY-REPORT.md`
- `docs/PHASE-0-BUG-REGISTER.md`
- `docs/PHASE-0-TEST-REPORT.md`
- `docs/PHASE-0-LARAGON-TESTING.md`
- `docs/PHASE-0-FILE-MANIFEST.md`

## Deleted files

None.

## Preserved without modification

- `database/schema.sql`
- All migration SQL files 002–007, including the supplied Migration 004 and 007 statements.
- `config/risk.php`
- Existing local image assets and vendor libraries.
- Existing PHP/JS architecture and page design.
- Existing user/admin account and database data (no database was modified by this audit).

## Excluded from release ZIP

- `.env` — private local credentials.
- `storage/logs/app.log`
- `storage/logs/php-error.log`
- No other source file was removed from the uploaded baseline.
