# Phase 3B File Manifest

## New files

- `api/admin-health.php`
- `assets/js/health-admin.js`
- `cli/health-sync.php`
- `database/migrations/010_phase3b_health_advisories.sql`
- `includes/health.php`
- `tests/phase3b-health-engine-test.php`
- `tests/phase3b-health-static-test.php`
- `docs/PHASE-3B-IMPLEMENTATION-REPORT.md`
- `docs/PHASE-3B-TEST-REPORT.md`
- `docs/PHASE-3B-FILE-MANIFEST.md`
- `docs/PHASE-3B-INSTALLATION-GUIDE.md`
- `docs/PHASE-3B-ROLLBACK-GUIDE.md`
- `docs/PHASE-3B-PROVIDER-DOCUMENTATION.md`
- `docs/PHASE-3B-MANUAL-TESTING-CHECKLIST.md`

## Modified existing files

- `README.md`
- `admin.php`
- `destination.php`
- `tests/phase1-destination-static-test.php`
- `tests/phase3a-schema-test.php`

## Preserved

- Migrations 001–009 (no edits).
- Existing `.env` is excluded from the ZIP; `.env.example` is retained.
- Phase 2 `config/risk.php` and `includes/risk-engine.php` are unchanged.
- Phase 3A weather implementation, weather CLI, cache and migration 009 are unchanged.
- Existing database data is not accessed or modified by the build process.
- No existing file was intentionally deleted.
