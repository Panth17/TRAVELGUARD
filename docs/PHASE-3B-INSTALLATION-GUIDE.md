# Phase 3B Installation — Laragon

1. Back up the complete `C:\laragon\www\test` folder and the `travelguard` database.
2. Extract the complete ZIP to a staging folder. Merge its project contents into `C:\laragon\www\test`; preserve your existing `.env` file. Do not import `database/schema.sql`.
3. Open a terminal in the project directory and run:

   ```bat
   php database\migrate.php --dry-run
   php database\migrate.php --status
   ```

4. Confirm migrations 001–009 are already applied and `010_phase3b_health_advisories` is pending. Back up the database once more.
5. When ready, manually apply the additive migration:

   ```bat
   php database\migrate.php
   php database\migrate.php --status
   ```

6. Sign in as an administrator and open `http://localhost/test/admin.php`.
7. In Health Risk Management, choose **Refresh WHO feed**. WHO records are imported as drafts only. Edit each relevant record, verify its location against the source, choose severity and reviewed advisory level, set publication/validity dates, associate published destination(s), then publish.
8. For CDC or regional/national notices, use **Add advisory** and manually enter the official source URL, date, description, review/validity and destination associations.
9. Open a published destination page and verify the Health Risk section distinguishes a current assessment from incomplete, expired, no-active-advisory and unavailable states.
10. Optional Windows Task Scheduler: run `php.exe C:\laragon\www\test\cli\health-sync.php` hourly. This is a separate task; do not change the existing weather task. The one-hour provider interval prevents unnecessary repeat fetches. Use `--force` only for an intentional manual refresh; it bypasses the provider cache.

No database credentials or API keys are needed for the documented WHO endpoint. Do not share `.env` values.
