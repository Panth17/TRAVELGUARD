# TRAVELGUARD database architecture — Phase 3A

## Scope and conventions

This schema is the Phase 3A foundation for the existing PHP 8+ / MySQL or MariaDB application. It is additive to the original project and uses InnoDB, `utf8mb4`, foreign keys, unique constraints and workload-oriented indexes. Identifiers are unsigned `BIGINT` values except for the compact migration sequence.

All application timestamps are written/read in UTC. The existing PDO connection sets the MySQL session timezone to `+00:00`. `created_at` and `updated_at` columns use database defaults so inserts from later services do not need to provide timestamps manually.

`database/schema.sql` is the bootstrap script: it creates/selects the database and creates `schema_migrations`. Application tables are created by sorted, additive SQL files in `database/migrations/`, run by the CLI-only `database/migrate.php` runner. The runner uses a MySQL advisory lock and records a migration only after all its statements finish. MySQL DDL implicitly commits, so every Phase 3A DDL statement uses `CREATE TABLE IF NOT EXISTS`; if a run is interrupted, rerunning the migration safely completes any missing tables before recording the migration.

## Entity relationship diagram

The following logical relationships are based on the supplied ERD reference and the approved Phase 3A scope.

```mermaid
erDiagram
    USERS ||--o| USER_PROFILES : has
    USERS ||--o{ USER_PREFERENCES : has
    USERS ||--o{ TRIPS : creates
    USERS ||--o{ REPORTS : requests
    USERS ||--o{ SAVED_DESTINATIONS : saves
    USERS ||--o{ USER_NOTIFICATIONS : receives
    USERS ||--o{ ADMIN_LOGS : performs

    TRIPS ||--o{ TRIP_DESTINATIONS : contains
    DESTINATIONS ||--o{ TRIP_DESTINATIONS : included_in
    DESTINATIONS ||--o{ SAVED_DESTINATIONS : saved_as

    DESTINATIONS ||--o{ DESTINATION_CATEGORY_MAP : categorized
    DESTINATION_CATEGORIES ||--o{ DESTINATION_CATEGORY_MAP : maps
    DESTINATIONS ||--o{ RISK_ASSESSMENTS : assessed
    DESTINATIONS ||--o{ ALERTS : concerns
    RISK_ASSESSMENTS ||--o{ ALERTS : triggers
    RISK_ASSESSMENTS ||--o{ RISK_ASSESSMENT_DETAILS : contains
    RISK_CATEGORIES ||--o{ RISK_ASSESSMENT_DETAILS : defines

    RISK_CATEGORIES o|--o{ DATA_SOURCES : classifies
    DATA_SOURCES ||--o{ DATA_SOURCE_LOGS : records
    DESTINATIONS o|--o{ DATA_SOURCE_LOGS : context_for
    RISK_CATEGORIES o|--o{ DATA_SOURCE_LOGS : context_for
    RISK_ASSESSMENT_DETAILS ||--o{ RISK_ASSESSMENT_DETAIL_SOURCES : supported_by
    DATA_SOURCE_LOGS ||--o{ RISK_ASSESSMENT_DETAIL_SOURCES : referenced_by

    ALERTS ||--o{ USER_NOTIFICATIONS : generates
    DESTINATIONS o|--o{ REPORTS : about
    RISK_ASSESSMENTS o|--o{ REPORTS : describes
    USERS o|--o{ ADMIN_LOGS : actor
```

## Tables

| Table | Purpose and key constraints |
|---|---|
| `users` | Account identity, normalized email uniqueness, password-hash storage slot, role and status. Authentication is Phase 3B. |
| `user_profiles` | Optional one-to-one personal profile; primary key is also a cascading FK to `users`. |
| `user_preferences` | One preference key per user; composite uniqueness prevents duplicate preference keys. |
| `destinations` | Canonical destination catalogue, unique slug, location fields, content, image path and publication status. No destination rows are invented in Phase 3A. |
| `destination_categories` | Reusable category reference records. |
| `destination_category_map` | Many-to-many destination/category bridge with a composite primary key. |
| `risk_categories` | Four fixed category identifiers and display metadata. It intentionally has no editable weight column. |
| `risk_assessments` | Historical assessment header. Overall score and risk level are nullable so incomplete/unavailable data cannot be represented as zero. |
| `risk_assessment_details` | One row per assessment/category; stores nullable score, the weight snapshot, data status, freshness, coverage, confidence and explanation. |
| `data_sources` | Provider metadata and attribution only. API secrets/credentials must remain in server-side environment configuration, not this table. |
| `data_source_logs` | Retrieval status and provenance metadata, timestamps, HTTP status, record count, response hash and safe error summary. Raw credentials or full provider payloads are not stored. |
| `risk_assessment_detail_sources` | Many-to-many bridge connecting assessment details to the exact source retrieval logs that supported them. |
| `saved_destinations` | User/destination bridge with a composite primary key to prevent duplicates. |
| `trips` | User-owned trip header, dates, status and notes. |
| `trip_destinations` | Trip/destination bridge with ordering and planned visit dates; a destination can appear once in a trip. |
| `alerts` | Destination-specific alert event optionally tied to the assessment/category that triggered it. Phase 3G will generate alerts only from verified assessment events. |
| `user_notifications` | User-specific notification delivery/read state; one notification per user/alert. |
| `reports` | User-requested report metadata and private storage reference; actual report generation is Phase 3G. |
| `admin_logs` | Administrative audit event, optional actor FK, entity reference, request metadata and summary. Never put secrets in metadata. |
| `schema_migrations` | Existing migration history table, created by `database/schema.sql` and retained by all later migrations. |

## Risk-model integrity

The only canonical weights and classification thresholds remain in `config/risk.php`:

- Weather: `0.30`
- Health: `0.25`
- Political / Security: `0.25`
- Natural Disaster: `0.20`
- Levels: Low 0–25, Moderate 26–50, High 51–75, Critical 76–100.

The `risk_categories` table seeds only the stable category codes/names. When a later risk engine creates an assessment, `risk_assessment_details.weight_snapshot` stores the weight used for that historical assessment. It is a snapshot, not an alternate setting. Missing category data must have a non-available `data_status` and a `NULL` category score; the overall assessment remains incomplete with a `NULL` overall score unless the complete-coverage policy is met.

## Delete/update policy

- User-owned profile/preferences/trips/saved items/notifications are cascaded when an account is removed, subject to the account-retention policy implemented in the authentication phase.
- Destination and category records referenced by history are generally restricted from deletion. Use an archived/inactive status instead.
- Assessment details cascade only with their assessment header; source retrieval logs remain retained and cannot be deleted while referenced by an assessment detail.
- Alerts retain destination/assessment relationships; notifications cascade with their alert.
- Nullable audit actors and report references become `NULL` rather than erasing historical records when referenced parent records are removed.

## Important implementation boundaries

- Phase 3A creates tables and helpers only; it does not create accounts, authenticate users, add destinations or connect external data providers.
- `password_hash` is a storage column for the future `password_hash()` output. Password logic is not enabled in this phase.
- `metadata_json` is a text field intended to contain validated JSON in a later service; it must not contain credentials or unnecessary personal data.
- Application date-order validation and score-range validation must be enforced server-side by later services. The Phase 3A schema intentionally avoids relying on MySQL-version-specific `CHECK` behaviour.
- Do not interpret a seeded category row or an empty table as evidence that live source data exists.


## Phase 3B–3D additive extensions

Migration 004 adds `password_reset_tokens` and `user_activity`.
Migration 005 registers Open-Meteo, USGS, WHO and a configurable official advisory source in `data_sources`.
Migration 006 adds `provider_cache` with a SHA-256 key, payload hash, retrieval time and expiry.

The original 19 application tables and migration history are preserved. Provider payloads are cached separately from source retrieval logs. API keys and tokens are stored only in `.env`, not in the database.
