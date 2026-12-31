# TRAVELGUARD Phase 3A — Test report

## Automated results

| Check suite | Passed | Failed |
|---|---:|---:|
| Weather engine unit tests | 20 | 0 |
| Weather integration static checks | 17 | 0 |
| Phase 2 risk engine regression | 22 | 0 |
| Phase 2 risk static regression | 14 | 0 |
| Phase 1 destination static regression | 23 | 0 |
| Existing schema/helper suite (updated for migration 009) | 31 | 0 |
| Existing Phase 3 integration static regression | 22 | 0 |
| **Total assertions** | **149** | **0** |

## Syntax and migration checks

- PHP files inspected by `php -l`: 71; all passed.
- JavaScript files inspected by `node --check`: 21; all passed.
- Migration dry-run: passed. Migrations 002–009 parsed, 33 statements total; no database connection was opened.
- ZIP CRC/integrity and extraction: verified after packaging.
- `.env` absent; `.env.example` included.

## Weather engine test coverage

- Valid Open-Meteo response normalization.
- Required field missing and invalid JSON rejection.
- Injected transport timeout/unavailable and HTTP 503 response handling.
- Invalid latitude and longitude.
- Extreme heat and cold.
- Heavy rainfall and precipitation probability.
- Strong wind and gusts.
- Thunderstorm/hail WMO code handling.
- No-hazard baseline score.
- Missing scoring inputs never become zero.
- Three-hour refresh boundary and forced refresh.
- Central Phase 2 risk classification reuse.

## Static/integration checks

- Migration 009 additive and no destructive SQL.
- Three-hour provider cache path.
- Process-wide/per-destination advisory lock path.
- Last successful observation preservation on failure.
- Admin role and CSRF requirements.
- CLI-only scheduler.
- Admin UI and public detail integration.
- Database-backed public map and no sample demo scores.
- Existing Phase 1 and Phase 2 test suites.

## Not performed / blocked

The build runtime has PHP 8.4.24 but does not have `pdo_mysql`, `curl`, `mbstring`, or a MySQL server. Consequently:

- Migration 009 was not applied to the user's Laragon database.
- Real Open-Meteo HTTP request, provider response latency, quota/rate-limit behaviour and real network timeout were not tested. Transport error paths were unit-tested through an injected transport seam.
- Cache reuse and scheduler batch execution were statically verified, not executed against MySQL.
- Multi-destination processing and failure isolation were not exercised against live destination rows.
- Admin session/CSRF/authorization requests were statically checked, not run against the live database.
- Browser console, UI interaction and responsive viewport checks were not run.
- Windows Task Scheduler and Linux cron were not executed.

## Required Laragon acceptance

Follow `PHASE-3A-SCHEDULER-AND-SETUP.md` and `PHASE-3A-MANUAL-API-TESTING.md`. Confirm migration 009, first forced one-destination refresh, stored observation, subsequent three-hour cache/skip, failed refresh preservation, admin negative authorization/CSRF cases, public detail display and scheduler batch results.

Do not report the external API integration as live-tested until a real request succeeds in Laragon.
