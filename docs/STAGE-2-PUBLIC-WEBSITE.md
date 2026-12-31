# TRAVELGUARD — Stage 2 public website delivery (historical stage note)

## Delivered
- Rebuilt the public homepage with a photographic hero, destination search entry, model signal cards, workflow, destinations, editorial content, methodology panel and CTA.
- Added a searchable and filterable destination catalogue, including region, risk-band and sorting controls.
- Added destination detail pages with safe slug validation and HTTP 404 handling.
- Added a Leaflet map showing only known catalogue locations and clearly labelled demo scores.
- Added Travel Plans and Safety Toolkit public pages. The toolkit checklist stores progress in local browser storage only.
- Added About and Methodology/Data Sources pages.
- Activated public navigation and footer links. Login/Sign Up route to front-end preview pages added in Stage 4; real account access remains unavailable pending Phase 3.
- Added local illustrative travel imagery and notes clarifying its generated/demo nature (later polished/replaced with the current local asset set; see `assets/img/travel/ASSET-NOTES.txt`).
- Added progressive GSAP/ScrollTrigger reveals with a reduced-motion and no-library fallback.

## Data integrity
The existing five sample destination scores were retained as demo values from the supplied archive: Tokyo 24, Bali 68, London 37, Singapore 18, Dubai 44. Risk weights and score thresholds are read from `config/risk.php`. No new live risk values were fabricated. No destination-specific signal values, current alerts, live source coverage, freshness timestamps or confidence values are claimed.

## Important implementation choices
- All public content is static/sample content and does not query the database.
- Search and filters operate on the local preview catalogue.
- Map tiles require internet access and are served by OpenStreetMap; the map markers are demo locations.
- Checklist state is stored in the current browser's local storage only.
- Trip creation, user profiles, saved destinations, notifications, and account workflows remain unavailable.
- Phase 3 backend work has not been started.

## Validation performed
- PHP syntax validation for all project PHP files.
- Local PHP server HTTP smoke tests for all public routes, including a destination 404 case.
- JavaScript syntax checks and source-level review are part of the final pass.
- Browser visual QA at the requested screen-width matrix is not fully automated in this environment.


**Later changes:** the current build also has browser-local trip draft creation/removal, saved destinations, text-report downloads and preferences (Stage 6). The final README and `docs/FINAL-QA-AND-POLISH.md` supersede this stage snapshot for current setup/status.
