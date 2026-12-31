# TRAVELGUARD — Stage 1 audit and design foundation (historical)

## Source of truth
This is a historical snapshot of the initial `TRAVELGUARD-phase2d-final.zip` audit. It is not a current inventory of the final project; see `docs/FINAL-QA-AND-POLISH.md` for the current state.

## Current project structure
- PHP entry pages: `index.php`, `dashboard.php`, `components.php`
- Shared PHP: `includes/` (bootstrap, headers/footers, navigation, icons, app shell, diagnostics, helpers)
- Configuration: `config/` (environment loading, app settings, PDO connection, risk constants)
- Database: `database/schema.sql`
- Frontend: `assets/css/`, `assets/js/`, `assets/data/`, `assets/img/`
- Health/test utilities: `api/health.php`, `tests/`
- Bundled vendor assets: GSAP, ScrollTrigger, Chart.js and Leaflet

## Key findings
1. The current visual system is already based on the approved teal/navy Premium Travel-Tech palette. Existing `design-system.css` values match the supplied specification, including risk colours and Plus Jakarta Sans typography.
2. The public experience is currently concentrated in `index.php`; the dashboard is a preview in `dashboard.php`; `components.php` documents the shared component library.
3. Public navigation and the application sidebar intentionally disable destinations that do not yet exist. These are unfinished product surfaces, not broken backend routes.
4. At the time of the original Phase 2D audit, destination photography was absent. Subsequent redesign and polish stages added seven local raster travel images plus `fallback.svg`; see `assets/img/travel/ASSET-NOTES.txt`.
5. The dashboard explicitly labels its figures, map markers, alerts, saved places and trips as demonstration data. These must not be represented as live information.
6. The existing application shell, component behaviours, map/chart vendor assets, and responsive navigation are reusable foundations.
7. The project README identifies Phase 3 authentication/backend as not started. The supplied schema is currently limited to migration tracking; no application auth tables or live risk ingestion engine were found in this archive.
8. `config/database.php` contains a lazy PDO connection and health-check implementation. `config/risk.php` contains the specified weights and thresholds. Both were left unchanged.

## Stage 1 changes
- Added explicit `--tg-*` aliases and reusable layout/motion tokens while retaining the original approved colour values.
- Added `assets/css/foundation.css` with namespaced shared layout, surface, heading, button, form-control, status, and empty-state primitives.
- Loaded the new foundation stylesheet globally after the existing base/component styles and before page-specific styles.
- Kept new primitives namespaced to avoid unintentionally changing existing Phase 2A–2D component contracts.
- No PHP business logic, PDO configuration, database schema, risk weights, thresholds, API contracts, or authentication behaviour was modified.

## Deferred work at the time of the Stage 1 snapshot
- Public destinations, details, risk-map, travel-plan, toolkit, and about pages.
- Dashboard page expansion and remaining app screens.
- Authentication and backend Phase 3 work (explicitly not started).
- Local travel photography and final visual QA were deferred at that point; later completed in subsequent stages.

## Validation
- PHP syntax checks are run against all project PHP files as part of this stage.
- CSS was checked for basic structural integrity and duplicate token declarations.
- Browser/XAMPP rendering, database connectivity against a real MySQL instance, and responsive visual regression testing require the user's local runtime and were not claimed here.


**Current status note:** this audit is retained for history only. It predates the Stage 2–7 frontend work and must not be used as the current file/asset inventory.
