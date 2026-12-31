# TRAVELGUARD Phase 3A — Rollback instructions

Phase 3A adds weather collection without changing migrations 001–008 or existing destination/risk rows.

## Safe application rollback

1. Disable the Windows Task Scheduler task or remove the Linux cron entry.
2. Back up the project and database before changing files.
3. Restore the previous Phase 2 project source from the verified Phase 2 ZIP or source control.
4. Restore the previous `admin.php`, `destination.php`, `risk-map.php`, `assets/css/risk-assessment.css` and `assets/js/public-map.js` if doing a partial rollback.
5. Keep `.env` and the existing database unchanged.
6. The additional weather tables can remain in place unused. The previous application does not need to read them.

## Database rollback

Migration 009 creates only `weather_observations` and `weather_sync_state`. It does not alter or delete data in earlier tables. The safest database rollback is to leave these two tables in place, because they contain the weather history collected during Phase 3A.

Do **not** automatically drop the tables. If you explicitly decide to remove weather history, first export both tables and confirm no application version uses them. Destructive `DROP TABLE` statements are intentionally not included in this package.

## Resume

To resume Phase 3A, restore the Phase 3A files, ensure migration 009 is applied, re-enable the scheduled task and run `php cli/weather-sync.php --limit=1 --force` from the project root.
