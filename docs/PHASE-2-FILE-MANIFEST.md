# TRAVELGUARD — Phase 2 File Manifest

Compared against the supplied Phase 1 ZIP.

## Created

- `database/migrations/008_risk_assessment_lifecycle.sql` — additive lifecycle and evidence tables.
- `api/risk-assessments.php` — admin list/detail, draft create/update, preview, publish, expire and supersede API.
- `includes/risk-public.php` — shared current published assessment lookup and lifecycle helper.
- `assets/css/risk-assessment.css` — admin and public assessment presentation.
- `assets/js/risk-admin.js` — assessment management interface; calculation preview calls the PHP engine.
- `tests/phase2-risk-engine-test.php` — calculation, completeness, classification and expiry unit tests.
- `tests/phase2-risk-static-test.php` — migration/API/security/public integration contract checks.
- `docs/PHASE-2-IMPLEMENTATION-REPORT.md`
- `docs/PHASE-2-TEST-REPORT.md`
- `docs/PHASE-2-DATABASE-REPORT.md`
- `docs/PHASE-2-FILE-MANIFEST.md`
- `docs/PHASE-2-SETUP-GUIDE.md`

## Modified

- `config/risk.php` — comment updated; canonical weights and bands unchanged.
- `includes/risk-engine.php` — centralized validation, completeness, weighted calculation, rounding and classification.
- `admin.php` — risk assessment management panel/dialog integrated into existing admin shell.
- `api/risk.php` — public API now exposes only current complete published assessments.
- `api/reports.php` — reports select only current published complete assessments.
- `api/admin-alerts.php` — alert creation requires a current published complete assessment.
- `includes/destination-card.php` — score date/summary metadata.
- `destinations.php` — only current published complete unexpired assessments feed public cards.
- `destination.php` — category breakdown, explanations, sources, dates and disclaimer.
- `app.php` — user explore/map queries use published, current assessments and centralized classification.
- `dashboard.php` — dashboard map/distribution use current published assessments and centralized classification.
- `methodology.php` — methodology now documents manual rule-based assessment implementation and limits.
- `README.md` — migration, testing and Phase 2 setup instructions.
- `tests/phase3a-schema-test.php` — recognizes migration 008 and the two new tables.
- `tests/phase1-destination-static-test.php` — recognizes additive migration 008.

## Not modified / preserved

- Migrations 001–007 and `database/schema.sql`.
- Existing Phase 1 destination/category schema and APIs, except public risk display integration described above.
- Authentication/session implementation and admin role helper.
- `.env` (not included or modified); `.env.example` retained.
- Existing destination images, vendor libraries and project assets.

## Deleted

None.

## Database actions

No live database action was executed. Migration 008 is included for explicit local application after backup. No database reset, DROP, TRUNCATE, existing record deletion or administrator recreation occurred.
