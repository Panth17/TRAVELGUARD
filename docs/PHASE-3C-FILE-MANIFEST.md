# Phase 3C file manifest

## New
- `api/admin-security.php`
- `assets/js/security-admin.js`
- `database/migrations/011_phase3c_security_advisories.sql`
- `includes/security-risk.php`
- `tests/phase3c-security-engine-test.php`
- `docs/PHASE-3C-IMPLEMENTATION-REPORT.md`
- `docs/PHASE-3C-INSTALLATION-GUIDE.md`
- `docs/PHASE-3C-ROLLBACK-GUIDE.md`
- `docs/PHASE-3C-FILE-MANIFEST.md`

## Modified
- `admin.php`
- `destination.php`

## Preserved
- `.env` is not included in the delivery archive.
- Migrations 001–010, Phase 2 risk weights, Phase 3A weather and Phase 3B health implementation are retained.
- No existing database data is modified by packaging.
