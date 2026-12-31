# TRAVELGUARD Phase 3A — Database migration report

## Existing database protection

- Existing migrations 001–008 were not modified.
- Existing `destinations`, `risk_assessments`, `risk_assessment_details`, `risk_assessment_lifecycle`, `data_sources`, `data_source_logs` and `provider_cache` are reused.
- No existing table is dropped, truncated, renamed or rebuilt.
- No existing destination, assessment, category or user row is updated by the package.
- The migration runner was invoked with `--dry-run` only. No database connection was opened and no schema change was applied.

## New migration 009

File: `database/migrations/009_weather_observations.sql`

### `weather_observations`

Append-only provider observations for each destination:

- destination and provider registry foreign keys
- request and provider observation timestamps
- validity expiry
- provider timezone
- current temperature, apparent temperature, humidity, precipitation, WMO code and condition
- current wind speed and gusts
- three-day forecast high/low, daily precipitation, maximum precipitation probability, wind/gust maxima and most severe WMO code
- weather-only score, existing Phase 2 risk level, deterministic explanation
- exact request URL and raw provider response JSON
- destination/time, validity and provider/time indexes

### `weather_sync_state`

One row per destination to support scheduler operation:

- last attempt timestamp
- last successful update timestamp
- pointer to last successful observation
- safe error code and summary
- consecutive failure counter
- update timestamp

Foreign keys use InnoDB and match the existing `BIGINT UNSIGNED` identifiers. No provider secret is stored. The provider name is normalized through `data_source_id` → `data_sources.provider_name`.

## Reuse and no duplication

- `data_sources` is the canonical provider registry.
- `data_source_logs` records request outcomes and response hashes.
- `provider_cache` stores provider payloads for three hours.
- `config/risk.php` remains the only canonical risk-level configuration.
- The weather score is a separate category score and is not written as a fabricated four-category overall assessment.

## Migration safety

The two tables use `CREATE TABLE IF NOT EXISTS`; no `ALTER`, `DROP`, `TRUNCATE`, `DELETE` or `UPDATE` of existing application tables is present. Migration 009 is additive. MySQL DDL implicit commit behaviour still applies; take a database backup before running it.

## Apply manually in Laragon

```bat
cd /d C:\laragon\www\test
php database\migrate.php --dry-run
php database\migrate.php --status
```

Confirm `008_risk_assessment_lifecycle` is already recorded and `009_weather_observations` is the pending migration. Back up `travelguard`, then:

```bat
php database\migrate.php
php database\migrate.php --status
```

The migration is **not automatically executed** by the application or scheduler. Do not re-import `schema.sql` or rerun migrations 001–008 manually.

## Verification status

- SQL migration splitter/dry-run: passed (2 statements in migration 009).
- Static schema checks: passed (26 declared application tables, InnoDB, utf8mb4, foreign keys).
- Live MySQL 8.4 application: not tested in this environment because `pdo_mysql` and MySQL server are unavailable.
