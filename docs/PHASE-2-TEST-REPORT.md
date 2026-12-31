# TRAVELGUARD — Phase 2 Test Report

## Executed automated checks

| Test group | Result |
|---|---:|
| PHP syntax check | 66 PHP files passed, 0 syntax errors |
| JavaScript syntax check | 20 JS files passed, 0 syntax errors |
| Phase 2 risk engine unit checks | 22 passed, 0 failed |
| Phase 2 static/API/security contract checks | 14 passed, 0 failed |
| Existing Phase 1 destination static checks | 23 passed, 0 failed |
| Existing Phase 3A schema/migration tests, updated for 008 | 30 passed, 0 failed |
| Existing Phase 3 integration static checks | 22 passed, 0 failed |
| Migration dry run | 7 migration files parsed; 31 SQL statements; no DB opened |
| ZIP integrity | Verified with `unzip -t` after packaging |

**Total assertions across the five PHP test suites: 111 passed, 0 failed.**

### Risk engine coverage

- Weights sum to 100%.
- All-zero, all-100, all-50 and mixed weighted-score examples.
- Missing category does not produce an overall score.
- Negative and greater-than-100 scores are invalid.
- All unavailable categories result in `Unavailable`.
- Boundaries 25, 26, 50, 51, 75 and 76 map to the required levels.
- All four categories require a valid score, available status, explanation and source attribution.
- Missing source and stale data prevent completion.
- Exact expiry timestamp, elapsed expiry, draft and superseded lifecycle cases.

### Static contract checks

- Additive migration tables and no destructive DDL.
- Admin and CSRF enforcement in the write API.
- Draft persistence, category evidence persistence and immutable published history.
- Publishing supersedes the previously published record.
- Public queries require complete, published and unexpired lifecycle state.
- Browser preview delegates calculation to the PHP engine.
- Existing Phase 1 destination tests continue to pass.

## Not performed / blocked

The PHP runtime used for this build has no PDO drivers (`PDO::getAvailableDrivers()` is empty), so the following require the user's Laragon MySQL instance:

- Execute migration 008 and inspect the live migration ledger/schema.
- Database-backed create/edit draft operations and rollback behaviour.
- Publish incomplete rejection and complete publication against MySQL.
- Supersede, manual expiry, automatic validity exclusion and historical retention against real rows.
- Live admin/non-admin authorization, CSRF and session checks.
- Public catalogue/detail/API output against actual published assessment records.
- Live SQL injection and XSS request testing.
- Existing Phase 1 login, destination CRUD and category CRUD regression against the local database.

Browser automation was not run in this build environment. The admin modal, public risk detail layout, browser console and responsive behaviour still require Laragon/browser verification at 1440, 1280, 1024, 768, 430 and 390 px.

## Interpretation

Automated calculation, syntax, static contract, migration parsing and archive checks passed. This is **not** evidence that MySQL CRUD, browser rendering or the target Laragon runtime passed. Do not treat Phase 2 as locally acceptance-tested until the steps in `PHASE-2-SETUP-GUIDE.md` are completed.
