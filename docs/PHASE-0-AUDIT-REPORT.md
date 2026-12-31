# TRAVELGUARD — Phase 0 Project Audit & Stabilization Report

**Project:** TRAVELGUARD — Travel Safety Risk Prediction System  
**Tagline:** Know Before You Go. Travel Smarter. Travel Safer.  
**Audit basis:** uploaded `test (2).zip` only  
**Target environment stated by owner:** Laragon, `C:\laragon\www\test`, `http://localhost/test/`, PHP 8.3, MySQL 8.4, database `travelguard`  
**Audit execution environment:** isolated Linux/PHP CLI + PHP built-in server; it is not the target Laragon installation.

## Executive summary

The uploaded archive is structurally complete and the PHP/JavaScript source parses cleanly. The project is an existing PHP application with public pages, session-based authentication, a database-backed user workspace, an administrator console, 13 API endpoints, and additive MySQL migrations 001–007. It is not merely a static UI preview: several features are database-backed, while other areas remain demo/preview or partial.

Three stabilization defects were fixed without changing the database schema or deleting data:

1. **Login password rehash could immediately invalidate the new session.** The rehash branch incremented `users.session_version` but then stored the old value in the session. The next protected request would reject that session. Password rehash now updates only the hash; deliberate password changes/resets still increment the session version.
2. **Database diagnostics did not verify the complete migration chain or all application tables.** It checked only the core Phase 3A migration and omitted `password_reset_tokens`, `user_activity`, and `provider_cache`. It now checks the 22 application tables and migration records 001–007.
3. **The existing schema test was stale.** It expected only migrations 002–003 and did not account for the later tables. It now checks migrations 002–007 and all 22 application tables.

Two legacy database helper scripts (`check-db.php`, `create-db.php`) were also restricted to CLI use and their raw PDO exception output was removed. Unauthenticated web access to these scripts is no longer allowed.

**No database tables, records, users, administrator accounts, or migrations were changed or executed by this audit.** No new destination, scoring, provider, notification, or other feature module was implemented.

## Scope and evidence boundaries

The ZIP contains a `.env` file and historical log files. They were inspected only to identify sensitive files and then excluded from the deliverable. Their values are not reproduced in this report. The ZIP is not proof of the current contents of `C:\laragon\www\test`; local edits made after export are outside this audit baseline.

The target Laragon database was not reachable from this isolated audit environment. Its reported working state (MySQL connection, imported schema, migrations 001–007, administrator login) is recorded as **owner-reported, not independently verified**. No claim is made that the live database's columns, indexes, foreign keys, migration ledger or data were queried.

## Project inventory

| Item | Inspected |
|---|---:|
| PHP files (pages, APIs, includes, utilities, tests) | 60 |
| JavaScript files (including bundled vendor libraries) | 18 |
| CSS files (including vendor Leaflet CSS) | 13 |
| API endpoint files | 13 |
| SQL schema/migration files | 7 |
| Database table definitions in source | 23 total: 22 application tables + `schema_migrations` |
| Foreign-key declarations in source | 30 |
| Local CSS/JS/image assets requested over HTTP | 40 |

## Project structure

- Root PHP pages: public marketing pages, authentication pages, workspace pages, destination detail and admin console.
- `api/`: JSON endpoints for auth, admin, destinations, categories, providers, risk, workspace, alerts, notifications, reports and health.
- `config/`: environment loader, app configuration, PDO connection, risk weights.
- `includes/`: bootstrap, security/session helpers, validation, API response helpers, page shell, database migration runner, diagnostics, providers and risk helper modules.
- `database/`: bootstrap schema, six additive migration files (002–007), CLI migration runner and CLI account/reset helpers.
- `assets/css/`: design system, components, public site, app shell, dashboard, authentication and vendor styles.
- `assets/js/`: shared components, auth, admin, dashboard, workspace, maps, animation and local vendor libraries.
- `assets/img/` and `assets/data/`: local travel images, SVGs and world-land GeoJSON.
- `tests/`: schema/integration checks, image check and DB diagnostics.
- `docs/`: prior phase reports, setup notes, architecture references and this Phase 0 documentation.

## Stabilization changes

| File | Change | Reason |
|---|---|---|
| `api/auth.php` | Password rehash no longer increments `session_version` | Prevents a newly established session from failing its next version check |
| `includes/diagnostics.php` | Checks 22 app tables and migration records 001–007 | Prevents incomplete schemas/migration histories from being reported healthy |
| `tests/phase3a-schema-test.php` | Updated expected migration list and all 22 application tables | Existing test was stale after migrations 004–007 |
| `includes/bootstrap.php` | Uncaught `DatabaseException` returns HTTP 503 | Correctly reports unavailable database service rather than generic 500 |
| `check-db.php` | CLI-only; generic error output | Prevents unauthenticated web-triggered DB operation and exception disclosure |
| `create-db.php` | CLI-only; generic error output | Prevents unauthenticated web-triggered DB operation and exception disclosure |
| `.env.example` | Safe placeholder database username/password | Avoids implying production credentials/defaults |
| `README.md` | Rewritten for current implementation and Laragon setup | Removes contradictory stale phase/status claims |
| `docs/PHASE-0-*` | Added audit deliverables | Records evidence, boundaries, limitations and hand-off |

No files were deleted. No SQL migration or schema file was changed. The user's specified Migration 007 statement remains exactly `ALTER TABLE users ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1;`. Migration 004 remains the MySQL `ALTER TABLE reports ADD COLUMN content_sha256 CHAR(64) NULL;` statement from the uploaded baseline.

## Test results

### Passed

- PHP syntax: **60/60** files passed `php -l`.
- JavaScript syntax: **18/18** files passed `node --check`.
- Existing schema test after correction: **29 passed, 0 failed**.
- Existing integration/static test: **22 passed, 0 failed**.
- Migration dry run: all six migration files 002–007 parsed; **no DB connection opened and no changes made**.
- Local HTTP asset requests: **40/40** CSS, JS and image assets returned HTTP 200.
- Public PHP route smoke checks: homepage, About, Methodology, Destinations, Risk Map, Safety Toolkit, Travel Plans, Login, Register, Forgot Password and Reset Password returned HTTP 200 in the isolated PHP server.
- `api/auth.php` GET returned valid JSON and a CSRF token.
- `api/risk.php` missing-parameter validation returned HTTP 422 JSON.
- `api/health.php` returned HTTP 503 degraded because this audit runtime lacks required extensions, as expected.
- Database-dependent `api/destinations.php` returned generic JSON HTTP 503 after the exception-handler correction.
- Image files are present in the source tree; all 40 static asset URLs resolved.

### Failed / degraded

- Live database health check is **degraded in the audit runtime**: PDO MySQL, mbstring and cURL are not installed there. This does not establish a defect in the user's Laragon setup.
- No live MySQL 8.4 introspection or application query tests could be run.
- No actual login/registration/admin CRUD transaction could be exercised against the target database.
- A Chromium executable was unavailable in the audit environment, so viewport screenshots, browser console and true visual responsive checks were not run.

### Not tested / blocked

- Actual Laragon/Apache at `C:\laragon\www\test`.
- Target MySQL 8.4 connectivity, live schema, indexes, foreign keys, migration ledger and row counts.
- Real account registration/login/logout, session persistence, admin-vs-user authorization and cross-user ownership tests.
- API CRUD and external provider requests against the target database.
- SMTP delivery (not configured in this package).
- OpenStreetMap tile service from a real browser.
- Six requested viewport widths in a real browser: 1440, 1280, 1024, 768, 430 and 390 px.

## Critical findings and remaining limitations

1. **Password reset email is not operational.** The API creates a hashed, expiring reset token but intentionally does not send email. A CLI helper can create a one-time reset link for local administration. Do not describe forgot-password as end-to-end until SMTP delivery is implemented and tested.
2. **Admin console is partial.** Current console provides statistics, user activation/suspension, destination draft creation/publishing, read-only provider registry and recent activity. There is no complete admin UI for category management, risk assessment review/editing, alert lifecycle, reports, provider configuration or full role management, even though some supporting endpoints/tables exist.
3. **Risk API is read-only.** `api/risk.php` exposes stored assessments. It explicitly rejects write requests with HTTP 501; the complete evidence-normalization/scoring workflow is not active.
4. **Provider endpoints are conditional.** Open-Meteo, USGS and WHO requests are coded, but actual calls require cURL and internet access. The official government advisory provider requires an explicitly configured HTTPS endpoint. No provider result or score is asserted as live by this audit.
5. **Public homepage and risk-map sample content remains illustrative.** Public data includes sample destination scores/markers. It must not be represented as verified current travel risk.
6. **Dashboard/workspace are mixed.** `dashboard.php` and `app.php` contain database-backed queries, while some public/demo views and local browser interactions remain illustrative or local-only. Feature status is detailed in the frontend report.
7. **Migration interruption resilience:** migrations 004 and 007 use `ALTER TABLE ... ADD COLUMN` without an existence guard. The migration ledger prevents ordinary repeat runs after successful recording, but an interruption after DDL succeeds and before the ledger row is recorded can make a retry fail with a duplicate-column error. No migration was rewritten because the target database is reported to have applied 001–007 and the supplied corrections must be preserved.
8. **No upload workflow was found.** File upload validation is therefore not applicable to the current endpoints; report downloads are constrained to generated text filenames under `storage/reports/`.

## Release decision

The uploaded source baseline is **statically stabilized**, with the issues above fixed and the available checks passing. However, Phase 0 cannot honestly be certified as fully complete for the stated target environment until the owner runs the Laragon/MySQL verification checklist in `PHASE-0-LARAGON-TESTING.md`. This deliverable is a reviewed and stabilized source package, not a claim that every live feature or integration has passed end-to-end testing.

**Phase 1 is not started. Approval is required before Phase 1 work begins.**
