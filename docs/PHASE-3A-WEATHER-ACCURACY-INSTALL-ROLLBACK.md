# Install and Rollback — Weather Accuracy Corrections

## Install

1. Back up the project folder and the `travelguard` database.
2. Extract the ZIP to a staging folder and compare it with the existing project.
3. Merge the package into `C:\laragon\www\test`; preserve the existing `.env` file.
4. Do **not** run migrations: this correction adds no migration and uses the existing migration 009 schema.
5. Run the weather engine tests and syntax checks if PHP/Node CLI are available.
6. Open a Manali destination page and confirm today's high/low, forecast date, local observation time, three-day range and diagnostics disclosure.
7. Run `PHASE-3A-WEATHER-ACCURACY-DIAGNOSTIC.sql` in the existing database to investigate historical value differences.

## Rollback

1. Restore `includes/weather.php`, `destination.php`, and `tests/phase3a-weather-engine-test.php` from the pre-install backup, or restore the complete project backup.
2. Remove the five newly added accuracy report/diagnostic files if desired.
3. No database rollback is required. No migration or record mutation is part of this change.
4. Do not delete existing weather observations or cache entries.
