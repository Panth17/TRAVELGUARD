# TRAVELGUARD — Travel Safety Risk Prediction System

> **Know Before You Go. Travel Smarter. Travel Safer.**

TRAVELGUARD is an existing PHP/MySQL college project for exploring travel-safety information across weather, health, political/security and natural-disaster categories. This repository is maintained as a phased full-stack application. The Phase 0 audit preserves its current architecture and premium light-theme UI. Phase 3B adds a separate public-health advisory workflow; later phases remain out of scope.

## Technology stack

- HTML5, CSS3, vanilla JavaScript
- PHP 8.3+ (source currently has an 8.0+ runtime guard)
- MySQL 8.4 with PDO
- Existing Bootstrap 5-related UI assets, Chart.js, Leaflet/OpenStreetMap, GSAP and ScrollTrigger
- No React, Vue, Angular, Node.js, Express, Laravel, MongoDB or Python backend

## Current project state

The project includes public PHP pages, authentication APIs, a protected user workspace, a partial administrator console, 14 JSON API endpoints, 26 application database tables, and migrations 001–009 (Phase 3A weather migration 009 is additive and must be applied manually).

| Area | Current state |
|---|---|
| Public website | PHP-rendered published destinations; complete published overall assessments only, plus separately labelled weather observations |
| Registration/login/logout | Database-backed source implementation; live end-to-end checks require the target DB |
| Forgot password | Token logic exists; SMTP delivery is not configured, so no reset email is sent |
| User dashboard/workspace | Protected and database-backed in several views; some public/demo content remains illustrative |
| Destination catalogue | Database-backed public listing and admin create/publish endpoints |
| Risk assessment | Stored assessment read API; assessment writes deliberately disabled pending approved evidence/scoring rules |
| Weather integration | Open-Meteo current conditions and 3-day forecast; timestamped observations, deterministic weather-only score, 3-hour cache/scheduler and admin refresh |
| Trips/saved places | User-scoped database APIs and workspace UI exist |
| Alerts/notifications | Alert creation requires a complete stored assessment; in-app notifications are user-scoped |
| Reports | User-scoped text report generation and download endpoints exist |
| Admin console | Partial: statistics, user activate/suspend, destination draft/publish, provider summary and recent activity |
| External integrations | Government advisory requires a configured official HTTPS endpoint; SMTP is absent |

Do not use illustrative destination scores, demo map markers or sample content to make real travel decisions. Missing evidence must not be interpreted as zero risk.

## Phase 0 audit and stabilization

See:
- `docs/PHASE-0-AUDIT-REPORT.md` — findings, changes, test counts and limitations.
- `docs/PHASE-0-ARCHITECTURE.md` — current application architecture.
- `docs/PHASE-0-DATABASE-REPORT.md` — source-defined database tables, relationships and migration chain.
- `docs/PHASE-0-AUTH-REPORT.md` — authentication and authorization review.
- `docs/PHASE-0-API-INVENTORY.md` — all 13 API endpoints.
- `docs/PHASE-0-FRONTEND-REPORT.md` — frontend route, CSS/JS and UI status.
- `docs/PHASE-0-SECURITY-REPORT.md` — security controls and residual risks.
- `docs/PHASE-0-LARAGON-TESTING.md` — exact local verification checklist.

Phase 0 did not drop tables, delete records, reset the database, replace schema or recreate the administrator account. No migrations were run against the owner's database. Phase 1 destination management and Phase 2 risk assessment are included in this source. Phase 3A adds automatic weather collection only; later live provider integrations remain out of scope.

## Installation target: Laragon on Windows

Target path: `C:\laragon\www\test`  
Target URL: `http://localhost/test/`  
Database: `travelguard`

1. **Do not overwrite a current working project blindly.** The uploaded source ZIP may be older than the local folder. Back up the existing project and database before merging changes.
2. Extract the reviewed source to a separate staging folder first, e.g. `C:\laragon\www\test-phase0-review`.
3. Copy `.env.example` to `.env` in that staging folder:
   ```bat
   copy .env.example .env
   ```
4. Edit `.env` with the credentials for a disposable test database. Never share `.env` or include it in a ZIP. `APP_BASE_PATH=auto` detects `/test` (or the staging folder name) from the Apache document root.
5. Start Apache and MySQL in Laragon. Confirm PHP 8.3 and the required extensions: `pdo`, `pdo_mysql`, `mbstring`, `json`, `curl`, `openssl`, `fileinfo`.
6. If creating a separate disposable database, import `database/schema.sql` into that database and run migrations only against that disposable database. The existing `travelguard` database is reported to already have migrations 001–007 applied; do not rerun or reset it just for this audit.
7. From Laragon Terminal, run:
   ```bat
   cd /d C:\laragon\www\test-phase0-review
   php -v
   php database\migrate.php --dry-run
   php tests\phase3a-schema-test.php
   php tests\phase3-integration-test.php
   ```
8. Open the staging URL and follow `docs/PHASE-0-LARAGON-TESTING.md` for read-only database inspection, page smoke tests, authentication/authorization, API and responsive browser checks.

### Existing local configuration

Preserve the `.env` already in `C:\laragon\www\test`. Do not replace it with the example file. `.env.example` contains safe placeholders only. Keep credentials server-side.

## Database migrations

`database/schema.sql` creates the database and migration ledger. The ordered additive migrations are:

1. `002_phase3a_core_tables.sql`
2. `003_phase3a_reference_data.sql`
3. `004_phase3b_auth_and_activity.sql`
4. `005_phase3d_provider_registry.sql`
5. `006_phase3d_provider_cache.sql`
6. `007_phase3b_session_version.sql`

Use `php database/migrate.php --dry-run` to inspect statement parsing without connecting to MySQL. Use `--status` to read the applied ledger and no argument to apply pending migrations only when explicitly authorized and after a backup. The migration runner is CLI-only.

## Useful local URLs

- Homepage: `http://localhost/test/`
- Login: `http://localhost/test/login.php`
- Register: `http://localhost/test/register.php`
- Dashboard: `http://localhost/test/dashboard.php`
- Workspace: `http://localhost/test/app.php`
- Admin: `http://localhost/test/admin.php`
- Health: `http://localhost/test/api/health.php`
- Local DB diagnostics: `http://localhost/test/tests/db-test.php` (localhost and `APP_ENV=local` only)
- Image diagnostics: `http://localhost/test/tests/image-check.php` (localhost and `APP_ENV=local` only)

## Security and release notes

- `.env`, SQL, log, hidden and sensitive files are blocked by the supplied Apache rules; `config`, `database`, `includes` and `storage` also have deny rules.
- `check-db.php` and `create-db.php` are CLI-only.
- Passwords are hashed; API writes use CSRF checks; user-owned records are scoped to the authenticated user.
- Generated reports are stored under private `storage/reports/` and downloaded through an ownership-checked endpoint.
- Do not deploy with debug output enabled. Confirm Apache honours `.htaccess` rules.
- Provider and map integrations require network access. Do not claim they are live without checking them.
- The package does not include a production SMTP delivery implementation.

## Future phase plan (not implemented by Phase 0)

Phase 1 Destination Management → Phase 2 Risk Assessment Engine → Phase 3 Live API Integration → Phase 4 User Dashboard → Phase 5 Trip Management → Phase 6 Saved Destinations and Explore → Phase 7 Risk Map and Assessment History → Phase 8 Alerts and Notifications → Phase 9 Reports and Export → Phase 10 Complete Admin Panel → Phase 11 Security and Integration Testing → Phase 12 Final Polish and Performance → Phase 13 College Submission and Final Delivery.

Wait for explicit approval before starting Phase 1.

## Phase 1 — Destination Management

Phase 1 extends the existing destination module without changing the existing database schema or migrations.

### Included functionality

- Administrator-only destination catalogue with search, country/category/status filters, sorting and pagination.
- Create and edit destination records, including slug, country, region, descriptions, coordinates, timezone, featured flag, main image and publication state.
- Publish, unpublish and archive destinations. Archive is used instead of physical deletion so trips, saved destinations, assessments and reports retain their references.
- Destination category create/edit/activate/deactivate and many-to-many assignment.
- Main-image upload for JPEG, PNG and WebP files up to 5 MB, validated using file content and image dimensions.
- Public catalogue and detail page show published database destinations only. If the database is unavailable, the catalogue displays an unavailable state rather than substituting preview destinations.
- Leaflet/OpenStreetMap map is shown on a destination detail page when both coordinates are present.

### Install / update in Laragon

1. Back up the existing `C:\laragon\www\test` folder.
2. Extract this ZIP into a separate staging folder first and compare local changes before replacing files. Preserve the existing `.env` file; it is intentionally not included.
3. Copy the updated project files into `C:\laragon\www\test` after review. Do not reset or recreate the `travelguard` database.
4. No new migration is required for Phase 1. Existing migrations 001–007 are not modified or rerun.
5. Ensure PHP has `pdo_mysql`, `fileinfo`, `mbstring`, `curl`, `json` and `openssl` enabled. Ensure `assets/img/travel` is writable by the PHP process for image uploads.
6. Restart Laragon and sign in using the existing administrator account.
7. Open `http://localhost/test/admin.php`, manage destinations and categories, then verify the public catalogue at `http://localhost/test/destinations.php`.
8. Verify a published destination at `http://localhost/test/destination.php?place=your-destination-slug`.
9. Run `php tests/phase1-destination-static-test.php`, `php tests/phase3a-schema-test.php` and `php tests/phase3-integration-test.php` from the project directory.
10. Run `php tests/db-test.php` from localhost to verify the actual Laragon database connection and migrations. This test must be performed in your local Laragon environment.

### Phase 1 limitations

- Gallery images are not implemented because the existing schema has no gallery table; only the existing `destinations.image_path` field is used.
- Destination archive is intentionally non-destructive; there is no physical delete action.
- Live MySQL CRUD, admin session/role behaviour, upload handling under Laragon, browser console and six-width responsive testing must be verified on the target Laragon installation. See `docs/PHASE-1-TEST-REPORT.md`.


## Phase 2 — Risk Assessment Engine

Phase 2 adds administrator-managed manual risk assessments using the existing four seeded risk categories and fixed weights in `config/risk.php`. The calculation is centralized in `includes/risk-engine.php`; missing, stale, invalid or unavailable category data never becomes zero. An assessment can be published only when all four categories have a valid 0–100 score, explanation and source attribution. Public pages show only the latest currently published, complete and unexpired assessment.

### Apply the additive migration

Back up the `travelguard` database first, preserve `.env`, then run from the project root in Laragon Terminal:

```bash
php database/migrate.php --dry-run
php database/migrate.php --status
php database/migrate.php
php database/migrate.php --status
```

Migration `008_risk_assessment_lifecycle.sql` creates only two new tables: `risk_assessment_lifecycle` and `risk_assessment_category_evidence`. It does not modify or drop existing tables or rows. Do not re-import `database/schema.sql` or rerun migrations 001–007 manually.

### Run Phase 2 tests

```bash
php tests/phase2-risk-engine-test.php
php tests/phase2-risk-static-test.php
```

The automated risk engine tests do not require a database. CRUD, publish/expiry, role authorization and browser tests require the configured Laragon MySQL database and an authenticated admin session. See `docs/PHASE-2-SETUP-GUIDE.md`.

## Phase 3A — Automatic Open-Meteo weather integration

- `includes/weather.php` validates Open-Meteo current conditions and a three-day forecast, calculates an explainable weather-only score, stores successful timestamped observations and preserves the last good observation on refresh failure.
- `database/migrations/009_weather_observations.sql` adds `weather_observations` and `weather_sync_state`. Migrations 001–008 are unchanged.
- `cli/weather-sync.php` is the CLI scheduler command. Configure Windows Task Scheduler to run every three hours; see `docs/PHASE-3A-SCHEDULER-AND-SETUP.md`.
- Admins can review provider status and manually refresh a published destination in `admin.php`.
- Public destination detail pages show the latest weather observation and explicitly distinguish it from the overall travel risk assessment. The global map now uses published database destinations and available public assessment data rather than illustrative demo scores.
- Weather data by Open-Meteo, CC BY 4.0. The scoring thresholds are application heuristics, not official warnings. See `docs/PHASE-3A-WEATHER-SCORING.md`.
- Run automated tests:
  ```bat
  php tests\phase3a-weather-engine-test.php
  php tests\phase3a-weather-static-test.php
  php tests\phase2-risk-engine-test.php
  php tests\phase2-risk-static-test.php
  php tests\phase1-destination-static-test.php
  ```
- **Do not apply migration 009 automatically as part of deployment.** Back up the database, inspect `php database\migrate.php --dry-run` and `--status`, then run the migration manually as described in the scheduler/setup guide.


## Phase 3B — Health Risk Integration

- WHO Disease Outbreak News is refreshed by `php cli/health-sync.php` (hourly interval) and imported as administrator-review drafts only.
- CDC Travel Health Notices and regional/national authority advisories are manually curated; no unsupported scraping is used.
- Admin management is available in `admin.php` under Health Risk Management.
- Public destination detail pages display only explicitly associated, published and valid advisories. Missing data remains unavailable/incomplete, not zero risk.
- Health screening score is independent from the Phase 2 overall score. See `docs/PHASE-3B-IMPLEMENTATION-REPORT.md`, provider documentation, installation and rollback guides.
- Apply additive migration `010_phase3b_health_advisories.sql` manually after backup; do not import `database/schema.sql`.


## Phase 3C — Political & Security Risk

Phase 3C adds administrator-reviewed, destination-scoped security advisories and a separate screening score. Apply migration 011 using the Phase 3C installation guide. The political/security provider requires an official documented HTTPS endpoint; manual advisory curation works without one. No undocumented API schema is assumed and no advisory is auto-published.

## Coordinated Phase 3A–3D release (December 2026)

The current package now includes the Phase 3A Open-Meteo weather integration, Phase 3B WHO health-advisory draft ingestion, Phase 3C administrator-curated security advisories, and Phase 3D USGS/NASA EONET natural-event ingestion. Apply additive migration 012 after a database backup. Existing migrations 001–011 must remain unchanged.

New operational commands (run from the project root):

```bat
php cli/weather-sync.php --force
php cli/health-sync.php --force
php cli/security-sync.php --force
php cli/disaster-sync.php --force
php cli/risk-sync-all.php --force --limit=50
```

The disaster sync stores imported records as drafts and creates destination proximity candidates for administrator review. It does not automatically publish events or create a disaster score. Security remains manual curation until a documented official provider endpoint is configured and verified. See `docs/PHASE-3-COMPLETE-SETUP.md`, `docs/PHASE-3-PROVIDER-DOCUMENTATION.md`, and `docs/PHASE-3-KNOWN-LIMITATIONS.md` before deployment.
