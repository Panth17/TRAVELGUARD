# TRAVELGUARD — CSS Connection & Homepage UI Fix Report

**Baseline:** `TRAVELGUARD-PHASE-3-COMPLETE.zip`  
**Target XAMPP URL:** `http://localhost/test/`  
**Scope:** CSS connection, asset paths, page stylesheet wiring and visual regression only.

## Summary

The main cause of the unstyled homepage and broken hero image was a hard-coded application URL prefix. `config/app.php` defaulted `APP_BASE_PATH` to `/TRAVELGUARD`, and `.env.example` repeated that value. When the same project was installed in `C:\\xampp\\htdocs\\test`, the PHP `asset()` helper correctly found the local file on disk but generated browser URLs such as `/TRAVELGUARD/assets/css/public.css` and `/TRAVELGUARD/assets/img/travel/hero.jpg`. Those URLs do not point to the `/test` installation and return 404 in that setup. The hero JPEG itself exists and is valid; it was not a missing/deleted image.

A second wiring gap was found on the admin page: `admin.php` used `av-*` workspace components but did not load `app-pages.css`, which contains their page-specific styling.

## Problems found and fixes

| Finding | Effect | Fix |
|---|---|---|
| `APP_BASE_PATH` defaulted to `/TRAVELGUARD` | All generated CSS, JS, image and internal links could point at the wrong folder when installed as `/test` | `config/app.php` now detects the real project path relative to Apache `DOCUMENT_ROOT` in auto mode |
| `.env.example` hard-coded `/TRAVELGUARD` | Copying the example to `.env` preserved the wrong path after renaming the folder | Changed to `APP_BASE_PATH=auto`; added `APP_BASE_PATH_FORCE` for intentional reverse-proxy prefixes |
| `APP_URL` example was tied to `/TRAVELGUARD` | CLI-generated absolute links could retain the old folder | A stale local `APP_URL` folder suffix is now replaced with the detected path while preserving its local scheme/host; blank values also fall back to `http://localhost` plus the detected base path |
| Admin page omitted `app-pages.css` | Admin workspace cards and page-intro classes lacked their page-specific rules | Added `assets/css/app-pages.css` to `admin.php` |
| Homepage hero proof row had no explicit horizontal direction/nowrap on its items | Flex items could wrap in ways that looked like a vertical stack when styles were partially applied | Made the row direction and item alignment explicit while retaining responsive wrapping |
| Current homepage and retained `landing.css` use different class families | Loading the legacy `lp-*` stylesheet would not style the current `pub-*` homepage and could add confusing cascade rules | Confirmed `public.css` is the active homepage stylesheet; left `landing.css` intact and did not load it |

## CSS connection audit

Shared header order is correct and preserved:

1. `design-system.css` — tokens, reset and base typography.
2. `components.css` — shared components.
3. `main.css` — shared site chrome and layout primitives.
4. `foundation.css` — current `tg-*` UI foundation.
5. Page-specific styles from `$pageStyles`.

The homepage includes `public.css`. Public destination, destination detail, risk-map, travel-plans, safety-toolkit, about and methodology pages use the public stylesheet. Login, registration and recovery pages additionally load `auth.css`. The dashboard loads `app.css`, `dashboard.css`, `app-refresh.css` and Leaflet styles. The authenticated workspace loads `app.css`, `dashboard.css`, `public.css`, `app-refresh.css` and `app-pages.css`. Admin now loads `app.css`, `app-refresh.css` and `app-pages.css`.

No JavaScript file dynamically inserts a stylesheet or changes a stylesheet URL. The shared footer loads `main.js`, `image-fallback.js` and `components.js`, followed by each page's scripts in document order. Homepage GSAP and ScrollTrigger scripts load before `public-animations.js`.

No external CSS `@import` or relative file-backed CSS `url(...)` was found. The only non-empty `url(...)` in the non-vendor CSS is an embedded SVG data URI in `components.css`.

## Image and asset audit

All existing local image files were retained. No external image URL was introduced and no image file was deleted. The existing `image-fallback.js` behaviour remains enabled through the shared footer.

| Asset | Dimensions | HTTP |
|---|---:|---:|
| `hero.jpg` | 1672 × 941 | 200 |
| `tokyo.jpg` | 1600 × 1000 | 200 |
| `bali.jpg` | 1600 × 590 | 200 |
| `london.jpg` | 1600 × 590 | 200 |
| `singapore.jpg` | 1600 × 590 | 200 |
| `dubai.jpg` | 1600 × 590 | 200 |
| `travel-info.jpg` | 1000 × 640 | 200 |
| `logo-mark.svg` | SVG | 200 |
| `fallback.svg` | SVG | 200 |

All nine image assets were requested from the simulated `/test` installation and returned HTTP 200. Raster files were decoded successfully. The homepage hero image loaded with a non-zero natural width in Chromium.

## Browser and network test method

A temporary PHP built-in server was run with the project physically placed at a `/test` subdirectory beneath the document root. A deliberately stale `.env` value (`APP_BASE_PATH=/TRAVELGUARD`) was used to verify that automatic detection still emitted `/test/...` URLs. This reproduces the relevant URL-prefix behaviour of the requested XAMPP folder layout; it is not a live Windows XAMPP/Apache test.

### Homepage responsive matrix

| Viewport | Horizontal overflow | Hero image | Hero highlights | Risk category cards |
|---:|---|---|---|---|
| 1440 px | None | Loaded | Horizontal flex row | 4 columns |
| 1280 px | None | Loaded | Horizontal flex row | 4 columns |
| 1024 px | None | Loaded | Horizontal flex row | 4 columns |
| 768 px | None | Loaded | Horizontal flex row | 2 columns |
| 430 px | None | Loaded | Responsive flex row/wrap | 1 column |
| 390 px | None | Loaded | Responsive flex row/wrap | 1 column |
| 375 px | None | Loaded | Responsive flex row/wrap | 1 column |

Navigation was also checked at all seven widths: the full navigation is visible at 1440/1280 px; from 1024 px down, the desktop links are hidden and the hamburger control is displayed without header overflow.

### Page layout matrix

Chromium layout checks were run at all seven requested widths across 16 route attempts (112 route/viewport checks). No horizontal overflow or broken loaded images were detected. Protected routes (`dashboard.php`, `app.php`, `admin.php`) redirected to login because this test environment did not have a live authenticated MySQL account; their associated stylesheets were independently checked for successful HTTP responses.

### Network and parsing checks

- All 13 CSS files in `assets/css/` returned HTTP 200 under `/test/assets/css/...`.
- All 9 local image assets returned HTTP 200.
- All local JS assets referenced by the tested public/auth pages returned HTTP 200.
- All 13 stylesheets were parsed by Chromium CSSOM, with a non-zero rule count and no CSSOM access/parse failure.
- Homepage JavaScript was executed in Chromium with no page errors or console errors.
- 18 JavaScript files passed `node --check`.
- 58 PHP files passed `php -l`.

## Files modified

1. `config/app.php` — automatic application base-path detection and APP_URL fallback.
2. `.env.example` — auto base path and optional force override.
3. `includes/header.php` — documented shared stylesheet cascade order; existing links retained.
4. `assets/css/public.css` — explicit horizontal hero highlight layout and no-wrap item alignment.
5. `admin.php` — load the missing workspace page stylesheet.
6. `README.md` — document `/test` subfolder setup and CSS ownership.
7. `docs/PHASE-3A-SETUP.md` — remove hard-coded base path from setup defaults.
8. `docs/PHASE-3-COMPLETE-SETUP.md` — current auto-path setup guidance.
9. `docs/CSS-ASSET-FIX-REPORT.md` — this report.

No changes were made to database schema/migrations, authentication logic, provider logic, risk model configuration, or existing image files. No project functionality was intentionally removed.

## Remaining environment limitation

The browser checks used Chromium and a local PHP server with a `/test` document-root subdirectory. Actual XAMPP/Apache on the user's Windows machine was not available in this environment, so `.htaccess` and Windows-specific Apache behaviour still need confirmation on that installation. The authenticated dashboard/admin screens could not be fully rendered without a live MySQL-backed user session.
