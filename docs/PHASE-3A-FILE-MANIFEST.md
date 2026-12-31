# TRAVELGUARD Phase 3A — File manifest

Baseline: uploaded `TRAVELGUARD-PHASE-2-RISK-ASSESSMENT-ENGINE(2).zip`.

## New files

- `api/admin-weather.php`
- `assets/js/weather-admin.js`
- `cli/weather-sync.php`
- `database/migrations/009_weather_observations.sql`
- `docs/PHASE-3A-DATABASE-REPORT.md`
- `docs/PHASE-3A-FILE-MANIFEST.md`
- `docs/PHASE-3A-IMPLEMENTATION-REPORT.md`
- `docs/PHASE-3A-MANUAL-API-TESTING.md`
- `docs/PHASE-3A-ROLLBACK.md`
- `docs/PHASE-3A-SCHEDULER-AND-SETUP.md`
- `docs/PHASE-3A-TEST-REPORT.md`
- `docs/PHASE-3A-WEATHER-SCORING.md`
- `includes/weather.php`
- `tests/phase3a-weather-engine-test.php`
- `tests/phase3a-weather-static-test.php`

## Modified existing files

- `README.md`
- `admin.php`
- `assets/css/risk-assessment.css`
- `assets/js/public-map.js`
- `destination.php`
- `docs/PHASE-3A-REPORT.md`
- `docs/PHASE-3A-SETUP.md`
- `risk-map.php`
- `tests/phase1-destination-static-test.php`
- `tests/phase3a-schema-test.php`

## Deleted files

None.

## Preservation checks

- All original archive files are present; no baseline file was removed.
- All migration files 002–008 are byte-for-byte unchanged (the source archive has no standalone 001 SQL file; its initial schema state is retained).
- `config/risk.php` is byte-for-byte unchanged.
- `.env` is not present in the package. `.env.example` is retained.
- No temporary diagnostic output, real credentials, provider tokens, or runtime log files are included.
- Existing Phase 1 destination and Phase 2 assessment implementations remain in the project.
