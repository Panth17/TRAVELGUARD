# TRAVELGUARD — Phase 2 Database Report

## Evidence boundary

This report is based on the supplied Phase 1 ZIP, its SQL source, migration parser and static tests. The execution environment has PHP 8.4 but `PDO::getAvailableDrivers()` is empty. It could not connect to the owner's Laragon MySQL 8.x instance. Migration 008 was parsed in dry-run mode only and was **not executed** against any database.

## Existing tables reused

- `risk_categories`: four reference categories seeded by migration 003.
- `risk_assessments`: assessment header, overall score, risk level, completeness status, summary and assessed timestamp.
- `risk_assessment_details`: one category score/status/explanation and weight snapshot per assessment.
- `risk_assessment_detail_sources`, `data_sources`, `data_source_logs`: existing provider/evidence relationship structures retained for future source ingestion.
- `destinations`: existing destination relationship.
- `users`: administrator actor references.
- `admin_logs`: existing audit trail.

The canonical weights remain in `config/risk.php`; no mutable weight column was introduced.

## Migration 008

File: `database/migrations/008_risk_assessment_lifecycle.sql`.

### New table: `risk_assessment_lifecycle`

| Column | Purpose |
|---|---|
| `risk_assessment_id` | Primary key and FK to `risk_assessments.id` |
| `publication_status` | `draft`, `published`, `expired`, `superseded` |
| `valid_until` | Nullable UTC validity timestamp |
| `created_by`, `updated_by` | Nullable FKs to `users.id` |
| `published_at`, `superseded_at` | Lifecycle timestamps |
| `updated_at` | Automatic update timestamp |

Indexes support lifecycle status/validity and recent updates. Assessment deletion cascades only through its one-to-one lifecycle row; actor deletion sets the actor reference to NULL.

### New table: `risk_assessment_category_evidence`

| Column | Purpose |
|---|---|
| `risk_assessment_detail_id` | Primary key and FK to `risk_assessment_details.id` |
| `observation` | Category observation/caveat |
| `source_name` | Supporting source label |
| `source_url` | Optional HTTP(S) URL |
| `source_note` | Citation/source reference where URL is unavailable |
| `unavailable_reason` | Reason a score/data is missing, stale or invalid |
| `created_at`, `updated_at` | Evidence record timestamps |

The detail FK cascades if the associated detail is removed.

## Existing schema compatibility

- Existing `risk_assessments.assessment_status` enum remains unchanged (`complete`, `incomplete`, `failed`). `failed` is presented as `Unavailable` in the UI/API.
- Existing nullable `overall_score` and `category_score` fields support missing data without zero substitution.
- Existing detail `data_status` values (`available`, `unavailable`, `stale`, `invalid`) are reused.
- Existing `weight_snapshot` preserves the weight used for each historical assessment.
- Four risk category codes are reused: `weather`, `health`, `political`, `disaster`.
- Historical assessment rows created before migration 008 have no lifecycle row and are not implicitly exposed as published/current.

## Safety

- Migration 008 uses `CREATE TABLE IF NOT EXISTS` only.
- It contains no `DROP`, `TRUNCATE`, destructive update or seed replacement.
- Migrations 001–007 are unchanged.
- No schema/data command was executed against the owner's database in this environment.
- No rollback SQL is provided because dropping the new tables would destroy Phase 2 records. If rollback is ever required, export and preserve Phase 2 data first and obtain explicit approval before removing schema objects.

## Apply locally

Back up the database, then run `php database/migrate.php --dry-run`, `php database/migrate.php --status`, and `php database/migrate.php` from the Laragon project root. Verify `008_risk_assessment_lifecycle` appears in the migration ledger and that the two new tables exist. Full commands are in `PHASE-2-SETUP-GUIDE.md`.
