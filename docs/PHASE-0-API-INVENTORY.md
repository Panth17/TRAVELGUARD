# TRAVELGUARD — API Endpoint Inventory

All 13 endpoint files were inspected statically. The HTTP execution tests available in this audit are listed separately; database-dependent actions remain unverified against the target database.

| Endpoint | Methods | Authentication / authorization | CSRF | Main operations / status |
|---|---|---|---|---|
| `api/health.php` | GET, HEAD | Public | No | Environment, extension, DB/schema and storage diagnostics; 200 healthy / 503 degraded |
| `api/auth.php` | GET, POST | Public session endpoint; `change_password` requires signed-in user | Required for POST actions | Register, login, logout, change password, request reset, reset password |
| `api/admin.php` | GET, POST | Administrator | POST only | Admin statistics, user/destination/provider/activity summaries; user status and role actions |
| `api/admin-alerts.php` | POST | Administrator | Yes | Creates an alert only from a stored completed assessment and fans out in-app notifications |
| `api/categories.php` | GET, POST, PATCH | Public read; admin write | Write methods | List/create/update destination categories |
| `api/destination-category-map.php` | POST, DELETE | Administrator | Yes | Assign/remove destination-category relation |
| `api/destinations.php` | GET, POST, PUT, PATCH, DELETE | Public read; admin write | Write methods | Published destination list/detail, filters, create draft, update and archive |
| `api/notifications.php` | GET, POST | Signed-in user | POST | Lists the caller's notifications and marks one read with ownership predicate |
| `api/providers.php` | GET | Public | No | Conditional source retrieval for weather, disaster, health and configured political advisory |
| `api/report-download.php` | GET | Signed-in user | No | Downloads only a generated report belonging to the caller |
| `api/reports.php` | GET, POST | Signed-in user | POST | Lists caller's reports and generates a text report from stored destination/assessment records |
| `api/risk.php` | GET | Public | No | Retrieves latest stored assessment; write methods explicitly disabled with 501 |
| `api/workspace.php` | GET, POST, PUT, DELETE | Signed-in user | Write methods | Saved destinations, trips, profile/preferences, and ownership-scoped trip operations |

## Request validation and response conventions

- Shared JSON helpers produce JSON success/error envelopes with request IDs and `Cache-Control: no-store`.
- Method mismatches use HTTP 405 where the endpoint applies `tg_method()` or explicit method checks.
- Authentication and role failures use 401/403.
- CSRF failures use 419.
- Validation errors commonly use 422; missing records use 404; unavailable provider/database dependencies use 503; provider malformed responses use 502.
- User-owned operations include user ID predicates in the SQL (for example reports, notifications, saved destinations and trips).
- PDO queries are predominantly parameterized; variable SQL identifiers in destination updates are selected from a fixed server-side allowlist.

## Endpoint-level limitations

- `api/auth.php` forgot-password action stores a hashed token but does not send email; the package explicitly documents SMTP as not configured.
- `api/providers.php` can call Open-Meteo, USGS and WHO when cURL and network access are available. The government advisory endpoint requires an explicitly configured HTTPS URL. This audit did not test those external services.
- `api/risk.php` does not create assessments; POST/PUT/DELETE are deliberately disabled until evidence normalization and scoring rules are approved.
- `api/admin-alerts.php` requires a complete assessment. Since the current risk API is read-only and there is no full assessment workflow, alert creation is conditional on existing complete records.
- Admin API supports more operations than the current admin UI exposes.
- No file-upload endpoint or multipart upload handling was found.

## Test status

Static inspection: **13/13 endpoints inspected**. HTTP smoke tests: health, auth GET, risk missing-parameter validation and database-unavailable JSON handling. Live CRUD, auth, role, ownership, CSRF and provider calls require the target Laragon/MySQL environment and are **not certified by this report**.
