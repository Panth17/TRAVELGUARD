> **Historical setup note:** This guide covers the earlier base database migrations in the supplied project. For the current weather integration migration 009, Windows Task Scheduler, API checks and rollback, use `PHASE-3A-SCHEDULER-AND-SETUP.md`, `PHASE-3A-MANUAL-API-TESTING.md`, and `PHASE-3A-ROLLBACK.md`.

# TRAVELGUARD — Phase 3A database setup

## Requirements

- Windows with XAMPP
- PHP 8.0 or newer
- Apache and MySQL/MariaDB running in the XAMPP Control Panel
- PHP extensions `pdo_mysql`, `mbstring`, `json`, `curl`, `openssl` and `fileinfo` enabled

## First-time XAMPP setup

1. Extract the complete project into `C:\xampp\htdocs\TRAVELGUARD\`.
2. Copy `.env.example` to `.env` in the project root.
3. For a default XAMPP installation, confirm these values in `.env`:

   ```ini
   APP_ENV=local
   APP_URL=
   APP_BASE_PATH=auto
   APP_TIMEZONE=UTC
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=travelguard
   DB_USER=root
   DB_PASS=
   ```

4. Start Apache and MySQL in the XAMPP Control Panel.
5. Open `http://localhost/phpmyadmin/`, select **Import**, and import `database/schema.sql`. This creates the `travelguard` database and its migration-tracking table only.
6. Open Command Prompt and run:

   ```bat
   cd /d C:\xampp\htdocs\TRAVELGUARD
   C:\xampp\php\php.exe database\migrate.php --dry-run
   C:\xampp\php\php.exe database\migrate.php
   C:\xampp\php\php.exe database\migrate.php --status
   C:\xampp\php\php.exe tests\phase3a-schema-test.php
   ```

7. Open `http://localhost/TRAVELGUARD/api/health.php` and check the database and Phase 3A schema results. For the detailed local diagnostics page, open `http://localhost/TRAVELGUARD/tests/db-test.php`.

The migration runner is CLI-only. It does not expose a web endpoint that can change the database. Run it from the project root so the same PHP executable/configuration as XAMPP is used.

## Migration behaviour

- `database/schema.sql` is the initial database bootstrap, not the complete application schema.
- Versioned migrations are applied in filename order from `database/migrations/`.
- The runner uses a MySQL advisory lock to avoid two migration processes executing simultaneously.
- Migration history is stored in `schema_migrations`.
- The DDL is additive and uses `CREATE TABLE IF NOT EXISTS`; re-running the runner after a partial DDL interruption is safe.
- MySQL DDL implicitly commits. The runner therefore records a migration only after every statement in that migration has completed; DDL is not presented as one atomic transaction.
- `--dry-run` parses the local SQL files without opening a database connection. `--status` lists recorded migrations.

## Manual phpMyAdmin alternative

After importing `database/schema.sql`, open phpMyAdmin, select `travelguard`, choose **Import**, and import each file in `database/migrations/` in ascending filename order. Do not import the same migration under a different name. The PHP runner is preferred because it tracks the applied migration names and uses an advisory lock.

## Existing database upgrade

Do not drop the existing `travelguard` database. Keep the existing `schema_migrations` table and `001_phase1_init` row. Back up the database first, then run the migration command. Existing project database configuration and the risk model are retained.

## Security

- Keep `.env` private and never upload it to a public repository.
- Do not put provider API credentials in `data_sources`; Phase 3D provider secrets belong in server-side environment configuration.
- `database/`, `config/`, `includes/` and `storage/` remain blocked from direct web access.
- `database/migrate.php` refuses non-CLI requests.
- Use a restricted MySQL application account outside local development. The account needs the privileges required for the additive DDL and seed inserts; do not grant global privileges.

## Troubleshooting

- **could not find driver:** enable `extension=pdo_mysql` in the PHP `php.ini` used by XAMPP and restart Apache; use `C:\xampp\php\php.exe -m` to inspect CLI modules.
- **Access denied:** check `DB_USER` and `DB_PASS` in `.env`.
- **Unknown database:** import `database/schema.sql` first.
- **Migration lock unavailable:** confirm another migration process is not running, then retry.
- **Permission error:** confirm the MySQL account has CREATE, ALTER, INDEX and REFERENCES privileges on the `travelguard` database.
- **SQL failure:** inspect `storage/logs/app.log`; the runner does not print credentials or raw database exceptions to the browser.

Phase 3A does not create destination records, accounts, trip content, assessments, alerts or report files. These tables are empty until later phases implement validated data flows.
