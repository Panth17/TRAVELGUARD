# TRAVELGUARD — Stage 5 responsive QA and polish

## Scope
Stage 5 continued from the latest redesigned ZIP. QA and frontend fixes were applied to the same PHP project. Phase 3 authentication/backend work was not started.

## Responsive browser checks
- Chromium rendered actual PHP-produced page markup with project CSS and local image assets embedded into the test document.
- 74 page/viewport combinations were checked across public pages, the dashboard and application screens.
- Eight widths were used for the homepage, destination catalogue, dashboard and application Explore screen: 360, 390, 430, 768, 1024, 1280, 1440 and 1920 px.
- Other page templates were checked at mobile, tablet and desktop widths.
- No document/body horizontal overflow was found.
- No broken local images were found in the rendered pages.
- Screenshots were captured for the homepage, dashboard and application Explore at mobile and desktop sizes.

## Interaction regression tests
- Destination catalogue: 5 initial cards; High-risk filter returns Bali only; region plus risk filter shows the empty state; score-desc sort places Bali first; search empty state works; reset restores all 5 cards.
- Public mobile navigation: drawer opens, overlay opens and Escape closes it.
- Application mobile sidebar: opens and Escape closes it.
- Safety Toolkit: checking an item updates progress to 1 of 12; reset returns it to 0 of 12.
- Public map: Leaflet initializes and creates 5 interactive sample markers.
- No JavaScript page errors were observed in these interaction checks.

Note at that stage: the isolated test document did not expose browser `localStorage`, so persistence across a full browser reload was not verified in that earlier harness. The checklist's visible update/reset behaviour works, and its existing try/catch handles unavailable storage. Live storage persistence should be checked in the user's normal browser runtime.

## Defects found and fixed
1. **Destination card risk classification was not bound correctly.** The shared destination card expected `$riskLevel`, while the page templates passed `$level`. This left `data-risk` and risk-label classes blank, so risk pills and colour-coded progress bars were missing and risk filters could not match. The shared component now consistently uses `$level`.
2. **Empty-state visibility was overridden by CSS.** The `.tg-empty` primitive sets `display:grid`, which overrode the browser's default `[hidden]` styling. Added `.pub-empty[hidden] { display:none !important; }` so empty-result panels only appear when no results match.
3. **Destination imagery had incorrect mapping/crops.** The five card assets were replaced with correctly matched illustrative Tokyo, Bali, London, Singapore and Dubai landmark crops. `ASSET-NOTES.txt` explains their illustrative status.

## Static and route checks
- At the time of this stage snapshot, PHP syntax was reported as 32/32 passed. The latest final counts are in `docs/FINAL-QA-AND-POLISH.md`.
- At the time of this stage snapshot, JavaScript syntax was reported as 13/13 passed. Later local-storage and fallback code added another script; see the final QA report for current counts.
- CSS: 13 stylesheets parsed without stylesheet-level syntax errors.
- Public, dashboard, application preview and account-presentation routes returned HTTP 200; invalid destination and invalid app view correctly returned HTTP 404.
- Project-local page links and page assets were checked; no broken local page or asset targets were found.
- Destination images passed image decoding/integrity checks.
- Risk weights and thresholds in `config/risk.php` are unchanged.
- SHA-256 comparisons against the supplied baseline confirm 14 critical database, environment, bootstrap, diagnostics, API and access-control files are byte-for-byte unchanged.

## Remaining external sign-off
- XAMPP/Apache execution on the user's machine has not been tested.
- Live MySQL connectivity has not been tested because no real `.env` database credentials were supplied.
- OpenStreetMap basemap tiles need internet access and were intentionally blocked during offline map-marker tests.
- The final normal-browser pass should confirm localStorage persistence, OSM tile rendering, and the same viewport set under the user's exact XAMPP/Chrome setup.

## Backend boundary
No authentication/session flow, password handling, account schema, risk-data ingestion, scoring changes, trip persistence, saved-destination persistence, notification delivery or report generation was added. Phase 3 remains not started.


## Follow-on responsive correction (included in the consolidated ZIP)
A later combined stylesheet rule was overriding the application's mobile one-column grid. The Stage 6 polish pass added a final breakpoint override so the app shell and content both use the full viewport width below 1024px. The 74-point responsive matrix was run again after this fix; no overflow, broken local images or narrow app-content columns were found.

The browser-only workspace enhancements are documented separately in `docs/STAGE-6-LOCAL-WORKSPACE-FEATURES.md`.


**Superseded:** this is the Stage 5 snapshot. The current final frontend polish, XAMPP limitations, route results and storage persistence results are documented in `docs/FINAL-QA-AND-POLISH.md`.
