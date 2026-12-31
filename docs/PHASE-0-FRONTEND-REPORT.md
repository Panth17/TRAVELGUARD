# TRAVELGUARD — Frontend Audit

## Routes inspected

- Public: Home, About, Methodology, Destinations, Destination detail, Risk Map, Travel Plans, Safety Toolkit, Components.
- Authentication: Login, Register, Forgot Password, Reset Password, Logout.
- User workspace: Dashboard and `app.php` views (Explore, Risk Map, Trips, Saved, Alerts, Reports, Settings).
- Admin: Administration console.
- Local diagnostics: database test and image checker.

## Current behaviour

| Page / feature | Status |
|---|---|
| Homepage | Renders from PHP static content; sample destination scores/content are illustrative |
| Login / Register | Forms call the authentication API; DB-backed flow needs live DB test |
| Forgot Password | Request UI exists; API accepts request, but SMTP is not configured and no email is sent |
| Reset Password | Form and token API exist; delivery/expiry path needs live verification |
| Dashboard | Protected page with database queries and fallback/sample UI portions; not purely static despite an outdated opening comment |
| Destinations | Queries published database destinations; fallback behaviour exists when DB is unavailable |
| Destination detail | Requires a valid slug; invalid/missing slug correctly returns 404 |
| Risk Map | Public map preview uses illustrative static destinations and values |
| Travel Plans | Informational page; saved trip management is in authenticated workspace |
| Safety Toolkit | Browser-local checklist; not a destination-specific risk feed |
| `app.php` | Protected workspace with database queries for destinations, saved places, trips, notifications, reports and preferences |
| Admin | Partial console: stats, user status action, destination draft/publish, read-only providers and activity |

## Design and assets

- Premium light theme and existing public/app shell were preserved.
- Shared CSS cascade: `design-system.css`, `components.css`, `main.css`, `foundation.css`, then page-specific styles.
- 13 CSS files and 18 JS files passed syntax checks.
- 40 local asset requests (CSS, JS, images/SVG) returned HTTP 200 from the isolated PHP server.
- No missing local asset reference was detected in the tested homepage asset list.
- The source includes bundled Chart.js, Leaflet, GSAP and ScrollTrigger. Map tiles still require internet access.
- CSS conflicts/visual appearance at the six requested widths were not browser-verified because no Chromium executable was available.

## JavaScript observations

- 18 JS files pass `node --check`.
- The admin UI builds HTML using `innerHTML`, but dynamic database values are passed through a local `esc()` HTML-escaping helper before insertion. The bundled component library inserts trusted static SVG strings.
- No direct `eval()` or `new Function()` use was found in first-party JavaScript.
- The JS browser console was not inspected; syntax checks are not a substitute for browser runtime tests.

## Responsive test status

Requested widths: 1440, 1280, 1024, 768, 430, 390 px.

**Not tested in a real browser in this environment.** The PHP server rendered the public pages, but a browser engine was unavailable. Run the manual viewport checklist in `PHASE-0-LARAGON-TESTING.md` before signing off Phase 0.
