# TRAVELGUARD Phase 1 — Laragon Setup Guide

## Before installing

1. Back up `C:\laragon\www\test` and the `travelguard` database.
2. Extract `TRAVELGUARD-PHASE-1-DESTINATION-MANAGEMENT.zip` to a staging folder and compare with local files. The supplied package was based on the Phase 0 ZIP; merge any newer local changes rather than blindly replacing them.
3. Keep your existing `.env`. The ZIP intentionally excludes `.env` and contains `.env.example` only.

## Install

1. Stop Laragon services if you are replacing files.
2. Copy the reviewed updated project files into `C:\laragon\www\test`.
3. Do not drop, truncate, recreate or re-import the `travelguard` database.
4. Do not run migrations 001–007 again. Phase 1 has no database migration.
5. Confirm `assets/img/travel` is writable by the PHP/Apache process.
6. Start Laragon and open `http://localhost/test/`.
7. Run `http://localhost/test/tests/db-test.php`; resolve any failed environment checks before testing destination CRUD.

## Admin workflow

1. Sign in with the existing administrator account.
2. Open `http://localhost/test/admin.php`.
3. Add a category under Destination categories. Use a unique category name and lowercase hyphenated slug.
4. Select **Add destination** and complete the required city, country and slug fields. Coordinates must be supplied as a pair.
5. Optionally upload JPEG, PNG or WebP (maximum 5 MB), assign active categories and save as Draft.
6. Use View / Edit to update the destination. Use Publish to make it public; Unpublish returns it to Draft.
7. Archive is a non-destructive action. It removes the destination from the public catalogue while retaining database history and relationships.

## Public verification

- Catalogue: `http://localhost/test/destinations.php`
- Detail: `http://localhost/test/destination.php?place=your-slug`
- Only published records are public. Draft, archived and invalid slugs must not resolve.
- A map appears only if both latitude and longitude are stored; OpenStreetMap tiles require internet access.

## Regression and security checks

Run from `C:\laragon\www\test`:

```bat
php -l api\destinations.php
php -l api\categories.php
php -l api\destination-category-map.php
php -l api\destination-image.php
php -l admin.php
php -l destinations.php
php -l destination.php
php tests\phase1-destination-static-test.php
php tests\phase3a-schema-test.php
php tests\phase3-integration-test.php
```

Then verify:
- Normal users cannot open the admin page or write to admin APIs.
- Missing/invalid CSRF token is rejected for every write.
- HTML/script input is rendered as text, not executable markup.
- Image uploads reject PHP files renamed as images, invalid image content, oversized files and unsupported MIME types.
- An unpublished destination does not appear in public search or resolve by slug.
- Login, dashboard, trips and saved destinations still work.

Do not send real credentials, `.env`, database dumps or private tokens when sharing diagnostic output.
