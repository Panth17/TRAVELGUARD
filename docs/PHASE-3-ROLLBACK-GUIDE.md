# Phase 3 Rollback

1. Disable only the newly created Task Scheduler jobs.
2. Back up the current database before any rollback action.
3. Restore the project source from the pre-release file backup, preserving the current `.env`.
4. Migration 012 is additive. If a rollback is required, first disable the new CLI jobs and restore the pre-release database backup. Do not drop tables manually if they contain imported event history you wish to retain.
5. Migrations 001–011 are not modified by this release.

There is intentionally no destructive auto-rollback SQL. If you elect to remove only the new tables, export them first and have a database administrator review foreign-key dependencies before dropping `disaster_event_destinations`, `disaster_events`, and `disaster_sync_state`.
