# TRAVELGUARD Phase 3 — Final QA Report

## Environment

- PHP CLI: 8.4.24
- Node.js: 22.16.0
- MySQL/MariaDB server: unavailable
- PDO MySQL extension: unavailable
- PHP cURL extension: unavailable
- XAMPP/Apache: not available for live verification

## Executed checks

| Check | Result |
|---|---|
| PHP syntax across 58 PHP files | Passed |
| JavaScript syntax across 18 JavaScript files | Passed |
| SQL migration discovery and dry-run split | Passed; migrations 002–007 discovered |
| Static risk/validation/provider integration suite | 22/22 passed |
| PHP built-in server public/auth smoke tests | 13 routes exercised; public/auth pages 200, protected routes redirect to login, health 503 as expected, invalid provider category 422 |
| Auth session bootstrap API | HTTP 200 JSON |
| Health endpoint with missing MySQL | HTTP 503 degraded, expected |
| Provider endpoint missing category | HTTP 422 validation, expected |
| ZIP integrity | Passed after packaging |
| `.env` credential exclusion | Passed |

## Not tested

- Applying migrations to MySQL/MariaDB.
- PDO MySQL CRUD, transactions, foreign keys and uniqueness under a live database.
- Authenticated registration/login/logout against MySQL.
- Cross-account authorization isolation against MySQL.
- Provider calls to Open-Meteo, USGS and WHO.
- Government advisory endpoint with credentials.
- SMTP delivery.
- Apache `.htaccess` behaviour on XAMPP.
- Full responsive browser regression for authenticated views.
- Penetration testing.

## Known limitations

1. Risk category normalization/scoring rules are not complete. The weighted aggregation helper is implemented, but the assessment write API is disabled to avoid unsupported scores.
2. Alerts require complete assessments, so alert creation cannot be used until Phase 3E evidence scoring is enabled.
3. No destination seed records are added; administrators must create and publish accurate records.
4. Destination image upload is not supported; existing local assets are used.
5. Password reset email delivery is not configured. A CLI-only local reset token tool is provided.
6. WHO Disease Outbreak News is global, non-exhaustive and not automatically matched to a destination.
7. Political/security provider requires a documented official HTTPS endpoint.
8. USGS retrieval covers earthquakes, not all natural hazards.
9. Reports are plain text, not PDF.
10. The Open-Meteo free API is for non-commercial use and requires attribution.

## Final status

The ZIP is internally syntax-checked and statically tested, and it includes an integrated PHP backend foundation. It must still be configured and verified on the user's local XAMPP/MySQL environment. It must not be presented as a live, fully scored travel safety service until the documented limitations are addressed.
