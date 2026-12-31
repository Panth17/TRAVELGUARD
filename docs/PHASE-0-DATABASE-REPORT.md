# TRAVELGUARD — Database Structure Audit

## Evidence boundary

This report describes the SQL source in the uploaded ZIP. It does **not** claim live introspection of the owner's `travelguard` database. The target MySQL 8.4 instance was not available to this audit runtime. The owner reports that schema import and migrations 001–007 have succeeded.

## Source-defined database inventory

- **23 table definitions total:** 22 application tables plus `schema_migrations`.
- **30 foreign-key declarations** across the source-defined schema.
- All 23 table definitions specify **InnoDB** and **utf8mb4**.
- Tables use explicit primary keys; relationship tables include composite or surrogate keys as appropriate.
- Unique constraints protect emails/slugs/reference codes and duplicate relationship records.

| Table | Purpose |
|---|---|
| `schema_migrations` | Applied migration ledger |
| `users` | Accounts, roles, password hashes, account state, session version |
| `user_profiles` | Display and contact profile fields |
| `user_preferences` | User-specific preference values |
| `destinations` | Destination catalogue and publication state |
| `destination_categories` | Destination category catalogue |
| `destination_category_map` | Many-to-many destination/category relationship |
| `risk_categories` | Four approved risk categories |
| `risk_assessments` | Stored destination assessment snapshots |
| `risk_assessment_details` | Per-category assessment evidence/scores |
| `data_sources` | Provider/source registry |
| `data_source_logs` | Provider retrieval history and status |
| `risk_assessment_detail_sources` | Evidence-source relationship for assessment details |
| `saved_destinations` | User-to-destination saved relationship |
| `trips` | User-owned trip records |
| `trip_destinations` | Trip-to-destination relationship and order |
| `alerts` | Alert records linked to destination/assessment/category |
| `user_notifications` | User-specific in-app alert notifications |
| `reports` | User-owned report metadata and storage reference |
| `admin_logs` | Administrator audit activity |
| `password_reset_tokens` | Hashed, expiring, one-time password reset tokens |
| `user_activity` | User activity history |
| `provider_cache` | Cached provider response payloads |

## Main relationships

- `users` → `user_profiles`, `user_preferences`, `password_reset_tokens`, `user_activity`, `saved_destinations`, `trips`, `user_notifications`, `reports`, `admin_logs`.
- `destinations` → `destination_category_map`, `risk_assessments`, `data_source_logs`, `saved_destinations`, `trip_destinations`, `alerts`, `reports`.
- `destination_categories` → `destination_category_map`.
- `risk_categories` → `risk_assessment_details`, `data_sources`, `data_source_logs`, `alerts`.
- `risk_assessments` → `risk_assessment_details`, `risk_assessment_detail_sources` (through details), `alerts`, `reports`.
- `data_sources` → `data_source_logs`, `provider_cache`.
- `trips` → `trip_destinations`.
- `alerts` → `user_notifications`.
- `risk_assessment_details` → `risk_assessment_detail_sources`.

## Migration chain

| Version | File / origin | Purpose |
|---|---|---|
| 001 | `database/schema.sql` | Creates database and `schema_migrations` ledger |
| 002 | `002_phase3a_core_tables.sql` | Creates 19 core relational tables |
| 003 | `003_phase3a_reference_data.sql` | Seeds four risk categories |
| 004 | `004_phase3b_auth_and_activity.sql` | Adds password reset tokens, user activity and `reports.content_sha256` |
| 005 | `005_phase3d_provider_registry.sql` | Adds provider registry records |
| 006 | `006_phase3d_provider_cache.sql` | Adds `provider_cache` |
| 007 | `007_phase3b_session_version.sql` | Adds `users.session_version INT UNSIGNED NOT NULL DEFAULT 1` |

The uploaded Migration 007 contains the owner-specified statement. Migration 004 contains a MySQL-compatible `ALTER TABLE reports ADD COLUMN content_sha256 CHAR(64) NULL;`. Neither migration file was edited during Phase 0.

## Schema constraints and observations

- The core tables use InnoDB and `utf8mb4`.
- `users.email`, destination/category slugs and names, provider codes, reset-token hashes and several join pairs have unique constraints.
- `saved_destinations` uses a composite primary key; `user_notifications` has a unique `(user_id, alert_id)` key; trip destinations prevent duplicate destination assignment within one trip.
- Risk scores and category scores are nullable, allowing missing evidence to remain unknown rather than being converted to zero.
- Risk category weights are held in `config/risk.php`, not duplicated as mutable database weights.
- Foreign-key delete behaviour is mixed intentionally: owned records cascade, historical/report relationships generally restrict or set null.

## Migration safety note

Migrations 004 and 007 contain `ALTER TABLE ... ADD COLUMN` without an existence guard. The migration ledger prevents normal repeat execution after a migration is recorded, but an interruption after the DDL succeeds and before the ledger insert can cause a retry to fail on a duplicate column. This is a resilience limitation, not proof of a current live schema defect. Do not rerun or edit migrations blindly against the owner's existing database.

## Live verification still required

Run the commands in `PHASE-0-LARAGON-TESTING.md` and inspect:

- all 23 table names;
- each table's columns and data types;
- primary/unique/ordinary indexes;
- all 30 foreign keys and delete/update rules;
- migration rows 001–007;
- the administrator and user rows without exporting password hashes;
- existing record counts before/after any later authorized migration.

No DROP, TRUNCATE, database reset, schema replacement or administrator recreation was performed by this audit.
