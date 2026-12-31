# TRAVELGUARD Phase 1 — Test Report

## Executed in this environment

| Test | Result |
|---|---:|
| PHP syntax check | 62 files passed, 0 syntax errors |
| JavaScript syntax check | 19 files passed, 0 syntax errors |
| Existing Phase 0 schema/static test | 29 passed, 0 failed |
| Existing Phase 0 integration/static test | 22 passed, 0 failed |
| New Phase 1 destination static test | 23 passed, 0 failed |
| Local PHP server asset checks | 6 requests returned HTTP 200 |
| Existing image diagnostic page | 7 of 7 bundled destination/hero photos present |
| ZIP integrity | Verified separately with archive test |

The local PHP runtime is PHP 8.4.24. It exposes PDO but **no PDO drivers** (`PDO::getAvailableDrivers()` returns an empty list). It also lacks `pdo_mysql`; therefore no database-backed API operation was testable here.

## Test attempted but blocked

- Local browser automation at the six requested widths: attempted, but Chromium navigation was blocked by the execution environment (`net::ERR_BLOCKED_BY_ADMINISTRATOR`). No responsive pass is claimed.
- `tests/image-check.php` was served successfully on the local PHP server and reported all 7 baseline photo slots present.
- Public catalogue HTML rendered in database-unavailable state; it did not use preview data as a substitute. This is not a successful live catalogue data test.

## Not performed / requires user's Laragon

- Live database connectivity and migration status.
- Admin create/edit/publish/unpublish/archive CRUD.
- Category create/edit/activate/deactivate and assignment CRUD.
- Live upload validation, stored file permissions and image serving.
- Public published-only catalogue with actual database records.
- Search/filter/pagination with real records.
- Published detail, unpublished detail denial and map tiles with live coordinates.
- Admin/non-admin role enforcement and CSRF failure tests against real sessions.
- SQL injection and XSS dynamic request tests against MySQL-backed endpoints.
- Existing login and dashboard regression testing.
- Browser console and responsive overflow tests at 1440, 1280, 1024, 768, 430 and 390 px.

## Existing limitations retained

No gallery table; no physical delete; OpenStreetMap tiles require network; external provider status and risk scoring remain outside Phase 1.

## Run on Laragon

1. Start Laragon Apache and MySQL.
2. Preserve the existing `.env` and database; do not import or rerun migrations.
3. Open `http://localhost/test/tests/db-test.php` and verify all checks.
4. Sign in as administrator and open `http://localhost/test/admin.php`.
5. Create a draft destination, add a category, assign it, edit it, publish it and verify public visibility.
6. Unpublish it and confirm it disappears from `destinations.php` and its detail URL returns 404.
7. Upload an ordinary image, then attempt a renamed executable and an image larger than 5 MB; the latter attempts should be rejected.
8. Sign in as a normal user and verify `admin.php` and admin APIs return 403.
9. Test the pages at the six widths and inspect browser console/network errors.
