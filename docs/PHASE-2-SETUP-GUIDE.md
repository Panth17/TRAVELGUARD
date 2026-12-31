# TRAVELGUARD — Phase 2 Laragon Setup Guide

## Before installing

1. Stop and back up the existing project folder `C:\laragon\www\test`.
2. Export a backup of the existing `travelguard` MySQL database using HeidiSQL or phpMyAdmin.
3. Extract the Phase 2 ZIP to a staging folder and compare it with your current Phase 1 project. Preserve any local-only changes.
4. Merge the complete Phase 2 project files into `C:\laragon\www\test` after confirming the backup.
5. Preserve your existing `.env`. Do not replace it with `.env.example` and do not copy credentials into reports.
6. Start Laragon Apache and MySQL.

## Apply Migration 008

Open Laragon Terminal and run:

```bat
cd /d C:\laragon\www\test
php database\migrate.php --dry-run
php database\migrate.php --status
php database\migrate.php
php database\migrate.php --status
```

Expected dry-run includes:

```text
008_risk_assessment_lifecycle: 2 SQL statement(s)
```

Expected migration output includes:

```text
Applied migration(s): 008_risk_assessment_lifecycle
Migration run completed.
```

If the migration is already recorded, the runner should report the schema is up to date. Do not manually rerun SQL or re-import `database/schema.sql`.

### Verify database changes

Run these read-only statements in HeidiSQL:

```sql
SELECT migration, description, applied_at
FROM schema_migrations
ORDER BY id;

SHOW CREATE TABLE risk_assessment_lifecycle;
SHOW CREATE TABLE risk_assessment_category_evidence;

SELECT code, name, is_active
FROM risk_categories
ORDER BY display_order;

SELECT COUNT(*) AS assessment_count FROM risk_assessments;
SELECT COUNT(*) AS destination_count FROM destinations;
```

Confirm migrations 002–007 are still recorded, migration 008 is recorded once, four category codes exist, and destination/assessment counts are preserved. The two new tables should be present. Existing assessments without a lifecycle row remain historical and are not automatically published.

## Run automated tests

```bat
php tests\phase2-risk-engine-test.php
php tests\phase2-risk-static-test.php
php tests\phase1-destination-static-test.php
php tests\phase3a-schema-test.php
php tests\phase3-integration-test.php
```

Run syntax checks if desired:

```bat
for /r %f in (*.php) do @php -l "%f"
for %f in (assets\js\*.js) do @node --check "%f"
```

The PHP unit/static tests do not create or change application records.

## Test the module in the browser

1. Open `http://localhost/test/login.php` and sign in using the existing administrator account.
2. Open `http://localhost/test/admin.php`.
3. Find **Risk assessment management**.
4. Click **New risk assessment** and select a destination.
5. Enter an assessment date and optional validity date.
6. For each of Weather, Health, Political / Security and Natural Disaster, enter a score from 0 to 100, set data status to Available, write an explanation and add a source name plus HTTP(S) source URL or source note.
7. Watch the calculated preview. It should show no overall score until all four category entries meet the required completeness rules.
8. Save the record as a draft. Confirm the list shows `Complete` or `Incomplete` data status and `Draft` publication status.
9. Edit the draft and confirm values persist.
10. Attempt to publish an incomplete draft. The API must reject it and no public score should appear.
11. Complete all four categories and publish the assessment. Confirm the public destination card/detail displays the score, band, category breakdown, sources, assessment dates and disclaimer.
12. Create and publish a second assessment for the same destination. Confirm the first assessment becomes `Superseded` and remains in history.
13. Mark a published assessment expired and confirm the public destination no longer displays it.
14. Set an expiry in the past on a draft and confirm it cannot be published.
15. Sign in as a normal user and verify the admin page and `/api/risk-assessments.php` are blocked (403); verify public `/api/risk.php?destination_id=...` returns only published current data.

## Missing-data and validation tests

- Leave a category score blank and provide an unavailable reason: save draft; overall score must remain null.
- Mark one category stale/invalid/unavailable: the assessment must remain incomplete/unavailable and unpublished.
- Try -1 and 101: the API must reject the value.
- Remove a category explanation or source attribution: preview must remain incomplete and publish must be rejected.
- Try a `javascript:` source URL: the API must reject it; only HTTP(S) source URLs are accepted.
- Try a CSRF-less write: expect HTTP 419.
- Try the assessment write API as a non-admin: expect HTTP 403.

## Responsive and regression checks

Test `admin.php`, `destinations.php` and a destination detail page at 1440, 1280, 1024, 768, 430 and 390 px. Inspect the browser console and network panel. Verify Phase 1 destination create/edit/publish/archive, category assignment, login, dashboard, destination image handling and map remain functional.

## Important operational rules

- Do not drop tables, truncate records, reset the database or recreate the administrator account.
- Do not rerun migrations 001–007 manually.
- Keep `.env` private and unchanged.
- Phase 2 uses manual administrator-entered information only. No external provider data is automatically scored.
- Risk scores are not forecasts or guarantees of travel safety.
- Do not begin Phase 3 until the user has reviewed and approved Phase 2.
