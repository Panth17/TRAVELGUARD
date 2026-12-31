# Phase 3C installation — Laragon / Windows

1. Back up the full `C:\laragon\www\test` folder and export the `travelguard` database.
2. Extract this ZIP to a temporary folder and merge its contents into `C:\laragon\www\test`. Preserve the existing `.env`; do not import `database/schema.sql`.
3. Run from PowerShell:
   ```powershell
   cd C:\laragon\www\test
   & "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" database\migrate.php --dry-run
   & "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" database\migrate.php --status
   ```
4. Confirm migrations 001–010 are applied and 011 is pending. Back up the database again.
5. Apply the additive migration:
   ```powershell
   & "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" database\migrate.php
   & "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" database\migrate.php --status
   ```
6. Sign in as admin and open `http://localhost/test/admin.php`. Use Political & Security Risk Management to save a draft, then publish only after checking the official source, dates, severity, level, verification and destination mapping.
7. Open a linked destination page, e.g. `http://localhost/test/destination.php?place=manali`, and verify the Security Risk card. An unlinked draft must not appear publicly.
8. Do not create a scheduler for this phase: no documented government endpoint/schema is configured, so no automated security importer is enabled. Keep the existing weather and WHO tasks unchanged.

The security category contributes 25% in the existing overall model only when a complete Phase 2 assessment is created through its own workflow. This phase's standalone screening score does not silently modify that assessment.
