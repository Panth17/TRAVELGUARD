# TRAVELGUARD — Final polished frontend delivery (historical frontend handoff)

> This document records the frontend-only handoff before Phase 3A. For the current database/backend foundation, use `docs/PHASE-3A-REPORT.md`, `docs/PHASE-3A-SETUP.md` and `database/DATABASE-ARCHITECTURE.md`. The older statements below about no database tables describe that earlier delivery snapshot.

## Project baseline
This package continues from `TRAVELGUARD-FINAL-PREMIUM-TRAVEL-TECH.zip`. It is not a rebuild. The existing page architecture, Premium Travel-Tech styling, navigation, dashboard, Chart.js and Leaflet integration, PDO configuration, database schema and risk configuration were retained.

## Included
- Public homepage, destination list/details, risk-map preview, travel-plans guidance, Safety Toolkit, About and Methodology.
- Dashboard and seven application preview screens.
- Login/Register/Forgot Password UI previews (all inputs/actions disabled).
- Browser-local saved destinations, trip drafts and non-sensitive preferences.
- Browser-generated plain-text reports.
- Seven local raster travel images and one local SVG fallback.
- Updated setup/asset documentation, final QA report and file change log.

## Frontend data boundaries
- Destination scores, dashboard counts/charts, risk map markers, alerts, saved demo rows and demo trips are sample content.
- No current or verified travel-safety feed is connected.
- Saved destinations, trip drafts and settings use browser localStorage only.
- Reports are generated locally by the browser from static demo/configuration data.
- Authentication and server-side account/trip/report/alert functions are not implemented.
- At the time of this frontend handoff, no Phase 3 backend work had started; Phase 3A has since added the schema foundation only.

## Risk model
`config/risk.php` is unchanged from the supplied baseline. Weather 30%, Health 25%, Political/Security 25%, Natural Disaster 20%; Low 0–25, Moderate 26–50, High 51–75, Critical 76–100.

## Test summary
See `docs/FINAL-QA-AND-POLISH.md` for the detailed Passed/Not Tested report. It includes PHP/JS/CSS syntax checks, 160 responsive page/viewport combinations, browser interaction tests, PHP built-in-server routes, local asset checks, the image diagnostic, and critical-file hash comparisons.

## Remaining target-machine sign-off
- XAMPP/Apache `.htaccess` and rewrite behavior.
- MySQL/MariaDB connection and PDO health diagnostics.
- Native `localStorage` persistence on the user's normal `http://localhost/TRAVELGUARD` browser origin.
- OpenStreetMap tile rendering with internet access.
- Replace AI-generated photo-style concept assets with licensed documentary photos if required for commercial/public use.

## XAMPP run instructions
1. Extract to `C:\xampp\htdocs\TRAVELGUARD`.
2. Start Apache in XAMPP and open `http://localhost/TRAVELGUARD/`.
3. For the Phase 3A database foundation, start MySQL, copy `.env.example` to `.env`, check the connection values, and import `database/schema.sql` in phpMyAdmin.
4. From Command Prompt, run `C:\xampp\php\php.exe database\migrate.php` in the project directory to apply the Phase 3A tables and risk-category references. See `docs/PHASE-3A-SETUP.md`.
