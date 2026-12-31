# TRAVELGUARD — Phase 2 Implementation Report

## Scope

Implemented Phase 2 only: an explainable, administrator-entered risk assessment engine. No live weather, health, political/security or disaster integrations were added. No predictive or safety-guarantee claims are made.

## Source review and architecture decisions

- Baseline: `TRAVELGUARD-PHASE-1-DESTINATION-MANAGEMENT.zip` supplied for this phase.
- Read the bundled Phase 0 architecture/database/API/auth/security reports and all five Phase 1 reports before implementation.
- Reused the existing `risk_categories`, `risk_assessments`, `risk_assessment_details`, `risk_assessment_detail_sources`, `data_sources`, `data_source_logs`, `admin_logs` and `config/risk.php` architecture.
- Reused existing PDO, transaction, admin authorization, CSRF, API response and audit helpers.
- Preserved Phase 1 destination/category tables, endpoints and upload handling.
- The existing risk engine was an early pure weighted helper. It is now the single calculation/classification/completeness service.

## Risk model

| Category | Weight |
|---|---:|
| Weather | 30% |
| Health | 25% |
| Political / Security | 25% |
| Natural Disaster | 20% |

`Overall = weather × 0.30 + health × 0.25 + political × 0.25 + disaster × 0.20`.

The engine rounds the final weighted result to two decimal places before classifying it using the existing canonical score bands: Low 0–25, Moderate 26–50, High 51–75, Critical 76–100. Individual category values are normalized to two decimal places to match `DECIMAL(5,2)` storage.

## Completeness rules

An assessment is `complete` only if all four categories have:

- a numeric score from 0 through 100 (zero is valid);
- `data_status=available`;
- a non-empty explanation;
- a source name; and
- either a valid HTTP(S) source URL or a source note.

Missing, stale, invalid or unavailable data never becomes zero. The API requires an unavailable/incomplete reason for categories with no valid score or non-available data. The overall score and risk level remain SQL `NULL` for incomplete/unavailable assessments.

The existing database enum is retained: `assessment_status=complete|incomplete|failed`. The admin/public presentation maps `failed` to the clearer label `Unavailable`. Publication lifecycle is stored separately as `draft|published|expired|superseded`.

## Implemented features

### Administrator

- Admin-only assessment management integrated into the existing `admin.php` console.
- Select a non-archived destination.
- Create and save draft assessments, including incomplete drafts with explicit missing-data reasons.
- Edit drafts; published/expired/superseded records are immutable to preserve history.
- Enter score, data status, explanation, observation, source name, HTTP(S) source URL or source note, and unavailable reason for each category.
- Set assessment date, validity/expiry date and safety summary.
- Live preview calls the PHP engine; no second weighted calculation is implemented in JavaScript.
- Publish only when all four categories pass server-side completeness checks.
- Publishing supersedes the previously published assessment for that destination.
- Manually expire or supersede a published assessment.
- View assessment history and read-only detail records.
- Creation, update, publish, expiry and supersede actions are written to existing `admin_logs`.

### Public and user-facing

- Public destination catalogue and destination details use only the latest complete, published, non-expired assessment.
- Draft, incomplete, failed/unavailable, expired and superseded assessments cannot supply a public score.
- Destination cards show the overall score, risk band, assessment date and summary when available.
- Destination detail shows category scores, weights, explanations, cited source information, assessment/update/validity dates and the safety disclaimer.
- No current eligible assessment is displayed as `Unavailable`, not as a zero score.
- `api/risk.php`, user reports, alert creation, user explore cards, dashboard map and dashboard distribution were aligned to the published/current lifecycle.

## Database changes

Added only `database/migrations/008_risk_assessment_lifecycle.sql`, which creates two additive tables:

1. `risk_assessment_lifecycle`: one-to-one assessment lifecycle, publication state, validity, creator/updater and publication/supersede timestamps.
2. `risk_assessment_category_evidence`: one-to-one category detail observations, source attribution and unavailable reason.

No existing table was dropped, truncated, recreated or altered. Migrations 001–007 were not modified. No live database command was run in this environment.

## Safety and limitations

- No migration is automatically run by a page request. Apply it explicitly from Laragon after a database backup.
- Existing legacy assessment rows without a Phase 2 lifecycle row remain historical and are not automatically published.
- No automatic external source retrieval or score inference is performed.
- No gallery, notification, risk-prediction, trip or other future-phase functionality was added.
- Expiry is enforced in public queries and shown as expired in the admin list; the lifecycle row can be explicitly marked expired by an administrator.
- The current model is a manually curated weighted index, not a statistical or predictive model.

See `PHASE-2-DATABASE-REPORT.md`, `PHASE-2-TEST-REPORT.md`, `PHASE-2-FILE-MANIFEST.md` and `PHASE-2-SETUP-GUIDE.md` for operational details.
