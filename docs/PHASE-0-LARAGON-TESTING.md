# TRAVELGUARD — Phase 0 Laragon Verification Checklist

**Target:** `C:\laragon\www\test`  
**URL:** `http://localhost/test/`  
**PHP:** 8.3  
**MySQL:** 8.4  
**Database:** `travelguard`

## Safety first

1. Do not overwrite the current `C:\laragon\www\test` folder with this ZIP. Your local folder may contain changes newer than the uploaded baseline.
2. Make a full copy of the current project and a database backup before merging or replacing any files.
3. Keep the existing `.env` file private. Do not send it in chat or include it in a ZIP.
4. Do not run `database/migrate.php` against the working database just to repeat tests. The owner reports migrations 001–007 are already applied. First inspect the migration ledger and schema.
5. Use a disposable copy of the database for registration, password, admin and CRUD tests that create or modify records.

## 1. Inspect the current PHP runtime

Open Laragon Terminal and run:

```bat
where php
php -v
php -m
```

Confirm PHP 8.3 and extensions `pdo`, `pdo_mysql`, `mbstring`, `json`, `curl`, `openssl`, `fileinfo`. If Laragon's default terminal PHP differs from Apache PHP, compare the CLI and web health report.

## 2. Preserve local configuration

For the reviewed package, extract to a separate staging folder first, for example:

`C:\laragon\www\test-phase0-review`

Copy the existing private `.env` only into that staging folder if you intentionally want it to connect to a disposable test database. Otherwise create `.env` from `.env.example` and enter local test credentials. Never replace the original `.env`.

For the target URL `/test/`, `APP_BASE_PATH=auto` detects the folder path from Apache's document root. Keep `APP_BASE_PATH_FORCE=0` unless you intentionally use a reverse-proxy prefix.

## 3. Check PHP syntax and static tests

From Laragon Terminal:

```bat
cd /d C:\laragon\www\test
php -l index.php
for /r %f in (*.php) do @php -l "%f"
for /r assets\js %f in (*.js) do @node --check "%f"
php tests\phase3a-schema-test.php
php tests\phase3-integration-test.php
php database\migrate.php --dry-run
```

The dry run must state that no database connection was opened and no changes were made.

## 4. Verify the live database without changing it

In phpMyAdmin, select `travelguard` and run read-only queries:

```sql
SHOW TABLES;
SELECT migration, description, applied_at
FROM schema_migrations
ORDER BY id;
```

Expected migration ledger entries:

- `001_phase1_init`
- `002_phase3a_core_tables`
- `003_phase3a_reference_data`
- `004_phase3b_auth_and_activity`
- `005_phase3d_provider_registry`
- `006_phase3d_provider_cache`
- `007_phase3b_session_version`

Expected table definitions: 23 total, including `schema_migrations` (22 application tables). Verify columns and constraints with:

```sql
SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'travelguard'
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'travelguard'
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME,
       REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'travelguard'
  AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION;
```

Do not export password hashes or credentials. Do not run `DROP`, `TRUNCATE`, reset, schema import or account creation as part of this audit.

## 5. Health and page smoke tests

Open:

- `http://localhost/test/`
- `http://localhost/test/login.php`
- `http://localhost/test/register.php`
- `http://localhost/test/forgot-password.php`
- `http://localhost/test/destinations.php`
- `http://localhost/test/risk-map.php`
- `http://localhost/test/safety-toolkit.php`
- `http://localhost/test/dashboard.php` (must redirect to login when signed out)
- `http://localhost/test/app.php` (must redirect to login when signed out)
- `http://localhost/test/admin.php` (must redirect to login when signed out)
- `http://localhost/test/api/health.php`
- `http://localhost/test/tests/db-test.php` (localhost + `APP_ENV=local` only)

A healthy API health endpoint returns HTTP 200. A degraded response returns HTTP 503 and must identify the missing check without revealing credentials.

## 6. Authentication and authorization test matrix

Use separate test user and administrator accounts. Never change or delete the existing administrator just for testing.

| Test | Expected result |
|---|---|
| Register a new test user | 201 success; role is `user` |
| Login with valid test-user credentials | Success; session ID regenerated |
| Refresh a protected page | Session remains valid |
| Logout | Session destroyed; protected pages redirect to login |
| Open `admin.php` as ordinary user | HTTP 403 |
| Call `api/admin.php` as ordinary user | HTTP 403 |
| Call admin API without session | HTTP 401 |
| Login as admin | Admin console opens |
| Suspend test user from admin console | User is denied on next protected request |
| Change password | Current session remains valid; other sessions become invalid |
| Reuse an old reset token | Rejected |
| Expired reset token | Rejected |

## 7. API test matrix

Use the browser network panel or an API client with the authenticated session and CSRF token. Verify the status codes and JSON envelopes in `docs/PHASE-0-API-INVENTORY.md`. Do not test write endpoints against the only copy of the database.

- Public GET: health, destinations, categories, risk, providers.
- User GET: workspace, notifications, reports.
- User POST/PUT/DELETE: workspace mutations, notifications read state, report generation.
- Admin GET/POST/PATCH/DELETE: admin, destinations, categories, category mapping and alert creation.
- Confirm that user A cannot read or mutate user B's trips, saved destinations, notifications or reports.

## 8. Responsive and browser console checks

At each viewport width **1440, 1280, 1024, 768, 430, 390 px**:

- Check the homepage, login/register, dashboard, `app.php` Explore and admin.
- Confirm no horizontal overflow, broken images, clipped menus, overlapping forms or inaccessible controls.
- Confirm desktop navigation and mobile drawer switch at the intended breakpoints.
- Open DevTools Console and Network; confirm no uncaught JS errors, missing local CSS/JS/images or failed API requests beyond expected unauthenticated/degraded responses.
- Check map tiles separately; they require internet access and OpenStreetMap service availability.

## 9. Known expected limitations

- Forgot-password email is not sent until SMTP is configured and implemented.
- Risk assessment writes are disabled (HTTP 501).
- Provider integrations depend on cURL, internet and official endpoint availability.
- Government advisory provider requires a documented HTTPS endpoint.
- Public landing/risk-map sample scores are illustrative, not current verified risk.
- Admin console is partial; provider and activity panels are currently read-only.

## 10. Report back before Phase 1

Record actual outcomes for: MySQL version, 23 tables, migration rows 001–007, all columns/indexes/FKs, admin/user login, role restrictions, API CRUD, and the six responsive widths. Only after these are verified should Phase 0 be signed off. Phase 1 remains on hold pending explicit approval.
