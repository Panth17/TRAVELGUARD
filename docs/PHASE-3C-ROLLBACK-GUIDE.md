# Phase 3C rollback

1. Disable no existing task; Phase 3C creates no scheduled task.
2. Restore the full project-folder and database backups made before installation for a complete rollback.
3. If rolling back only the database additions after exporting a fresh backup, drop `security_advisory_destinations` first, then `security_advisories`. Remove the migration history row for `011_phase3c_security_advisories` only after both tables are deliberately removed.
4. Restore modified `admin.php` and `destination.php` from the pre-Phase-3C project backup and remove only Phase 3C files listed in the manifest.
5. Preserve `.env`, weather/health tables, uploaded images, logs and all Phase 1/2/3A/3B data.
