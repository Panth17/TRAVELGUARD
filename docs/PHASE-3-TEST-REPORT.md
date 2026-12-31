# Phase 3 Automated Test Report

**Execution date:** 2026-12-21  
**Runtime:** PHP 8.4.24 CLI, Node.js 22.16.0  
**Database capability:** No PDO drivers installed; MySQL not available  
**HTTP capability:** PHP cURL extension absent; `allow_url_fopen=1`

## Passed in this environment

| Check | Result |
|---|---:|
| PHP syntax (all project PHP files excluding storage runtime files) | Pass; 0 syntax errors |
| JavaScript syntax (`node --check`, application JS files) | Pass; 0 syntax errors |
| Migration runner dry run | Pass; migration files 002–012 parsed, no DB connection opened |
| Phase 2 risk engine | 22 passed, 0 failed |
| Phase 3A weather engine | 27 passed, 0 failed |
| Phase 3B health engine | 18 passed, 0 failed |
| Phase 3C security engine | Passed (test script reports success) |
| Phase 3 integration static checks | 22 passed, 0 failed |
| New Phase 3D disaster parser/distance tests | 6 passed, 0 failed |

## Existing regression tests with stale expectations

| Test | Result | Diagnosis |
|---|---:|---|
| Phase 1 destination static test | 22 passed, 1 failed | Test expects migration inventory only through 010; current source legitimately includes security migration 011 and disaster migration 012. |
| Phase 3A schema test | 30 passed, 4 failed | Assertions expect an earlier fixed migration/table inventory (001–009 and 29 tables); the current source includes later additive phases. The test has not been weakened or rewritten to hide the mismatch. |

These are test-maintenance failures, not evidence that the new migration failed. A real MySQL schema comparison is still required.

## Not run / blocked

- Applying migration 012 to MySQL, checking idempotent re-run, foreign keys, and schema state: blocked (no PDO driver or MySQL server).
- Provider live HTTP calls for Open-Meteo, WHO, USGS, and NASA EONET: blocked from this container; no cURL and outbound requests could not be validated. The app's disaster adapter includes a stream fallback, but live retrieval must be tested from Laragon.
- CDC/government feed live ingestion: not implemented because no supported verified endpoint/schema was configured.
- Authenticated API workflow (CSRF, admin authorization, review/publish/archive) and DB transaction tests: blocked without MySQL/session-backed browser runtime.
- Admin login, destination page rendering, all four sections, and mobile viewport regression: not run; requires Laragon browser.
- Scheduler execution and overlapping MySQL lock tests: not run; requires MySQL.

## Commands to run locally

```bat
php database\migrate.php --dry-run
php database\migrate.php --status
php database\migrate.php
php cli\weather-sync.php --force
php cli\health-sync.php --force
php cli\security-sync.php --force
php cli\disaster-sync.php --force
php tests\phase3d-disaster-engine-test.php
php tests\phase2-risk-engine-test.php
php tests\phase3a-weather-engine-test.php
php tests\phase3b-health-engine-test.php
php tests\phase3c-security-engine-test.php
php tests\phase3-integration-test.php
```

Do not mark the provider integrations as live until the local commands return success and the corresponding provider sync timestamps/records are verified in MySQL.
