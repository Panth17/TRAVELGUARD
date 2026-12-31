# Phase 3B Rollback

## Application rollback

1. Disable/remove only the new `health-sync.php` Windows Task Scheduler task if configured. Leave the weather task untouched.
2. Restore the pre-Phase-3B project backup, or remove only the Phase 3B additions listed in `PHASE-3B-FILE-MANIFEST.md` and restore the modified files from backup.
3. Preserve `.env`, all uploads, logs and all existing application data.

## Database rollback (destructive to Phase 3B health data)

The migration is additive and does not modify migrations 001–009 or existing records. If a full rollback is required, first back up `travelguard` and export any health advisories that must be retained. Then, manually execute the following in dependency order:

```sql
DROP TABLE IF EXISTS health_advisory_destinations;
DROP TABLE IF EXISTS health_sync_state;
DROP TABLE IF EXISTS health_advisories;
```

Do not run this rollback if health advisory records must be retained. Do not drop `data_sources`, `provider_cache`, `data_source_logs`, `risk_categories`, or any Phase 0–3A table. Remove the `010_phase3b_health_advisories` row from `schema_migrations` only if your migration runner recorded it and only after the three Phase 3B tables have been deliberately removed; otherwise leave migration history intact.
