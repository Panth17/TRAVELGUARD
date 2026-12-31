# TRAVELGUARD — Current Project Architecture

## Runtime and stack

- Server-rendered PHP pages; PHP 8.3+ is the stated target (source currently checks PHP 8.0+).
- MySQL 8.4 through PDO with real prepared statements and `utf8mb4`.
- HTML5, CSS3, vanilla JavaScript and existing bundled Bootstrap-related assets, Chart.js, Leaflet/OpenStreetMap, GSAP and ScrollTrigger.
- No React, Vue, Angular, Node.js, Express, Laravel, MongoDB or Python backend.

## Request lifecycle

1. A page or API endpoint requires `includes/bootstrap.php`.
2. Bootstrap defines `BASE_PATH`, loads `.env` using `config/env.php`, then loads `config/app.php`, helpers, API response helpers, validation, security and database code.
3. HTML pages render through `includes/header.php` and `includes/footer.php`; application pages can use the shared sidebar/topbar shell.
4. API endpoints use `includes/api.php` for JSON success/error envelopes and `includes/security.php` for sessions, CSRF, roles, rate limits and request parsing.
5. `config/database.php` provides one lazy PDO connection per request, safe generic database exceptions, health checks and transaction helpers.
6. `includes/database-migrations.php` discovers and applies ordered SQL migrations under a MySQL advisory lock. `database/migrate.php` is CLI-only.

## Main directories

| Path | Responsibility |
|---|---|
| `api/` | JSON API endpoints |
| `assets/css/` | Public, application, authentication, dashboard, component and vendor styles |
| `assets/js/` | UI behaviour, auth, admin, workspace, map, charts and animations |
| `assets/img/` | Local brand and destination imagery |
| `assets/data/` | Static world-land GeoJSON |
| `config/` | Environment, app, database and risk configuration |
| `database/` | Schema bootstrap, additive migrations and CLI utilities |
| `includes/` | Bootstrap, security, validation, templates, providers, diagnostics and business helpers |
| `storage/` | Private cache, logs, uploads and generated reports |
| `tests/` | CLI tests and local diagnostics |
| `docs/` | Phase documentation and audit reports |

## Page groups

- Public: `index.php`, `about.php`, `methodology.php`, `destinations.php`, `destination.php`, `risk-map.php`, `travel-plans.php`, `safety-toolkit.php`, `components.php`.
- Authentication: `login.php`, `register.php`, `forgot-password.php`, `reset-password.php`, `logout.php`.
- User workspace: `dashboard.php`, `app.php` (views: explore, risk-map, trips, saved, alerts, reports, settings).
- Admin: `admin.php`.
- Local/CLI utilities: `check-db.php`, `create-db.php`, `database/*`, `tests/*`.

## CSS and JS loading

The shared public cascade is `design-system.css` → `components.css` → `main.css` → `foundation.css`, followed by the page-specific styles. App pages add their app/dashboard/page styles. Scripts are loaded from the footer and page-specific script lists; vendor libraries are bundled locally. Static asset requests in the audit server returned HTTP 200 (40/40 CSS, JS and image assets).

## Configuration and data boundaries

- `.env` contains local-only configuration and is not part of the release ZIP.
- `.env.example` contains safe placeholders.
- `config/risk.php` is the single source of truth for the current four category weights and score bands.
- `includes/public-data.php` supplies illustrative public destination samples; it is not a live risk feed.
- Provider code returns source observations with explicit limitations; it does not currently compute a complete live risk score.
- `storage/` is denied direct web access by `.htaccess`; generated reports are served through an ownership-checked API.

## Current feature maturity

| Area | Current implementation |
|---|---|
| Public website | PHP-rendered pages; public destination/risk-map sample content is illustrative |
| Authentication | Database-backed registration/login/logout/password change and role-aware sessions |
| Password recovery | Token creation/reset logic exists; SMTP delivery is not configured |
| User dashboard | Protected; database queries exist, but some preview/sample UI content remains |
| Workspace | Database-backed saved destinations, trips, notifications, reports and preferences API/pages |
| Destination admin | Draft creation and publish/update API; limited admin UI |
| Admin console | Partial operational controls and read-only panels; not a complete admin suite |
| Risk assessments | Read-only retrieval of stored assessments; writes explicitly disabled (501) |
| Providers | Code exists for weather, earthquakes and WHO news; runtime/external service verification pending |
| Reports | User-scoped text report generation/download API exists |
| Notifications | User-scoped in-app notification listing/read state; delivery pipeline is not a background notification service |
