# Phase 3 Release File Manifest

## Added

- `database/migrations/012_phase3d_disaster_events.sql`
- `includes/disaster.php`
- `api/admin-disaster.php`
- `cli/disaster-sync.php`
- `cli/security-sync.php`
- `cli/risk-sync-all.php`
- `tests/phase3d-disaster-engine-test.php`
- `docs/PHASE-3-COMPLETE-IMPLEMENTATION-REPORT.md`
- `docs/PHASE-3-COMPLETE-SETUP.md`
- `docs/PHASE-3-PROVIDER-DOCUMENTATION.md`
- `docs/PHASE-3-SCHEDULER-SETUP.md`
- `docs/PHASE-3-ROLLBACK-GUIDE.md`
- `docs/PHASE-3-TEST-REPORT.md`
- `docs/PHASE-3-MANUAL-BROWSER-CHECKLIST.md`
- `docs/PHASE-3-KNOWN-LIMITATIONS.md`
- `docs/PHASE-3-FILE-MANIFEST.md`

## Modified

- `destination.php`
- `README.md`

## Preserved

- Existing migrations 002–011.
- Existing weather, health, and security modules and admin APIs.
- Existing Phase 2 risk weights and bands.
- Existing application pages, assets, authentication, and user data model.

## Excluded from delivery archive

- `.env` (secrets)
- Runtime log contents under `storage/logs/`
- `*.bak` backup file
- cache/runtime contents (except `.gitkeep` placeholders)
- OS metadata such as `__MACOSX`, `.DS_Store`, and `Thumbs.db`
