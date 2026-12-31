# TRAVELGUARD API Integration Guide

All JSON APIs use same-origin PHP endpoints and a consistent response envelope. Successful responses use `status: success`, `data` and `meta.request_id`. Errors use `status: error`, an error code/message and request ID. State-changing requests require the `X-CSRF-Token` header.

## Authentication

- `GET api/auth.php` — current session and CSRF token.
- `POST api/auth.php` actions: `register`, `login`, `logout`, `forgot`, `reset`.
- `POST api/auth.php` expects JSON.
- Forgot-password returns a generic message. Email delivery is not configured; use the CLI reset-token utility for local testing.

## Destinations

- `GET api/destinations.php?q=&category=&page=1&limit=12`
- `GET api/destinations.php?slug=tokyo`
- Admin `POST` creates a draft destination.
- Admin `PATCH` updates allowed fields and can publish a draft.
- Admin `DELETE` archives a destination.
- `GET api/categories.php`; admin `POST`/`PATCH` manages categories.
- Admin `POST`/`DELETE api/destination-category-map.php` assigns/removes category links.

Destination write APIs validate identifiers, coordinates and local image filenames. There is no upload endpoint.

## Workspace

- `GET api/workspace.php` — current user's saved destinations, trips, profile and preferences.
- `POST api/workspace.php` actions: `save_destination`, `unsave_destination`, `create_trip`, `update_trip`, `delete_trip`, `add_trip_destination`, `remove_trip_destination`, `save_profile`, `save_preferences`.
- All user-owned records are filtered by the authenticated user ID.

## External provider data

- `GET api/providers.php?category=weather|health|political|disaster&destination_id=ID`
- `GET api/providers.php` without a valid category returns validation error.
- `GET api/providers.php?category=weather&destination_id=ID` retrieves Open-Meteo current conditions for a destination with coordinates.
- `GET api/providers.php?category=disaster&destination_id=ID` retrieves nearby recent USGS earthquake events.
- `GET api/providers.php?category=health` retrieves WHO Disease Outbreak News. It is global and is not automatically destination-matched.
- `GET api/providers.php?category=political` uses only a configured HTTPS official endpoint.

Provider responses include provenance and retrieval information. They are not risk scores. Responses are cached and retrieval outcomes are written to `data_source_logs`.

## Risk assessments

- `GET api/risk.php?destination_id=ID` retrieves the latest stored assessment.
- Assessment write requests return HTTP 501 until category-specific evidence normalization and scoring methodology is defined. This is intentional; the application must not invent category scores.

## Notifications and reports

- `GET api/notifications.php` — current user's notifications.
- `POST api/notifications.php` with `notification_id` — mark as read.
- `GET api/reports.php` — report history.
- `POST api/reports.php` with `destination_id` — generate a text report.
- `GET api/report-download.php?id=ID` — authenticated owner-only download.

## Administration

- `GET api/admin.php` — statistics, user records, provider registry and audit activity.
- `POST api/admin.php` actions `set_user_status` and `set_user_role`.
- `POST api/admin-alerts.php` creates an alert only from an assessment whose status is `complete`.

All admin APIs require an active administrator session and CSRF token.
