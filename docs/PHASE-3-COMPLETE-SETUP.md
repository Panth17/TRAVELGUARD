# TRAVELGUARD Phase 3 — Laragon Setup

## 1. Backup first

1. Stop Apache/MySQL only if required by your backup procedure.
2. Export database `travelguard` from phpMyAdmin (SQL format).
3. Copy the current project directory to a separate backup folder.
4. Keep your existing `.env` private and unchanged.

## 2. Deploy source

1. Extract the ZIP to a temporary folder.
2. Copy the project files over `C:\laragon\www\test\`, preserving your existing `.env`.
3. Do not replace `.env` with `.env.example`.
4. Confirm `storage/cache`, `storage/logs`, and `storage/uploads` are writable by the Apache/PHP process.
5. Confirm PHP 8.3+, PDO MySQL, cURL (recommended), JSON, OpenSSL, and mbstring extensions are enabled in Laragon.

## 3. Database migration

1. Open `http://localhost/test/` and sign in as an administrator only after confirming the existing database connection.
2. Run the project's existing migration runner using its normal Laragon procedure (or `php database/migrate.php` from `C:\laragon\www\test`).
3. Verify migration 012 is recorded in the migration history and the three disaster tables exist.
4. Do not drop, recreate, truncate, or reset the database. Do not rerun old migrations manually.

Migration 012 is additive. If it fails, stop and inspect the SQL error; do not edit migrations 001–011 to work around it.

## 4. First data refresh

Open a Laragon Terminal in `C:\laragon\www\test` and run:

```bat
php cli/weather-sync.php --force
php cli/health-sync.php --force
php cli/security-sync.php --force
php cli/disaster-sync.php --force
```

The security command currently reports manual-review mode; it does not fabricate government advisories. The disaster command retrieves USGS and NASA EONET records when outbound HTTPS is available. Imported events are drafts and require review.

## 5. Verify

- Open `http://localhost/test/admin.php` and verify existing admin features.
- Open a published destination detail page and confirm the four distinct risk sections.
- Use `api/admin-disaster.php` while authenticated as an administrator to inspect imported events and candidate destination associations.
- A new event must not appear publicly until event verification, destination relevance verification, and publication are completed.
- Confirm the overall Phase 2 score is not inferred from unavailable categories.

## 6. Keep local credentials

The delivery ZIP deliberately excludes `.env`, runtime logs, and cached provider payloads. Use the `.env` already present in your installation. `.env.example` is a reference only.
