# TRAVELGUARD Phase 1 — Database Report

## Evidence boundary

This report is based on the supplied Phase 0 stabilized source ZIP and its migration SQL. The execution environment has no PDO drivers, including `pdo_mysql`, and cannot connect to the owner's Laragon MySQL 8.4 instance. Live table metadata, row counts, indexes and migration ledger were not inspected.

## Tables reused

| Table | Phase 1 use |
|---|---|
| `destinations` | Destination content, coordinates, main image and publication state |
| `destination_categories` | Category catalogue and active/inactive status |
| `destination_category_map` | Many-to-many category assignment |

## Existing columns confirmed in source migration 002

`destinations`: `id`, `slug`, `city`, `country`, `country_code`, `region`, `short_description`, `description`, `latitude`, `longitude`, `timezone`, `image_path`, `is_featured`, `status`, `created_at`, `updated_at`.

`destination_categories`: `id`, `slug`, `name`, `description`, `status`, `created_at`, `updated_at`.

`destination_category_map`: `destination_id`, `category_id`, `created_at`.

## Constraints

- Destination slug has a unique key.
- Category slug and category name have unique keys.
- Destination/category pair is a composite primary key.
- Mapping references destinations with `ON DELETE CASCADE` and categories with `ON DELETE RESTRICT`.
- Risk assessments and other historical/user-owned records reference destination rows, so physical deletion is unsafe.

## Database changes

**None.** No migration file was created or changed. Migrations 001–007 are preserved. No database command was executed against the user's database.

## Gallery limitation

No gallery table or image relationship appears in the supplied schema. The existing `image_path` supports one primary image. Phase 1 does not add a gallery table or migration.

## Required local verification

From Laragon, run the existing read-only diagnostics and inspect `SHOW CREATE TABLE destinations`, `SHOW CREATE TABLE destination_categories`, `SHOW CREATE TABLE destination_category_map`, indexes and migration rows. Compare database state before and after Phase 1; expected schema change count is zero.
