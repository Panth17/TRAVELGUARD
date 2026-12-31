# TRAVELGUARD Phase 3C — Political & Security Risk Integration

## Scope delivered

- Additive migration 011 creates `security_advisories` and `security_advisory_destinations`.
- Administrator-only create/edit, draft save, publish, expire and audit workflow.
- Destination-scoped public presentation on `destination.php`.
- Separate 0–100 security screening score; it does not rewrite Phase 2 overall assessments.
- Provider configuration diagnostics for the documented `TRAVEL_ADVISORY_API_URL` HTTPS setting.
- Manual curation is supported immediately. No automated provider import is claimed because the project does not identify a concrete documented government API response schema or configured endpoint.

## Scoring method

The administrator-reviewed level (1–5) contributes 40% (20/40/60/80/100); severity contributes 35% (low 25, moderate 50, high 75, critical 100); publication recency contributes 15% (<=7 days 100, <=30 days 70, <=90 days 40, older 10); source verification contributes 10% (verified 100, corroborated 60). The rounded score is classified using the existing bands: Low 0–25, Moderate 26–50, High 51–75, Critical 76–100.

A score is NULL unless severity, level, publication date, validity and verified/corroborated source status are present and valid. Published records require at least one explicitly associated published destination. No association means no destination score. This is a transparent application screening heuristic, not an official government rating, threat prediction, or guarantee of safety.

## Provider boundary

The existing setup guide requires an official documented HTTPS endpoint in `TRAVEL_ADVISORY_API_URL` (optional bearer token in `TRAVEL_ADVISORY_API_TOKEN`). The current project `.env.example` keeps both blank. The admin panel reports whether a valid HTTPS URL is configured, but this phase intentionally does not guess a response schema, scrape HTML, or auto-publish imported content. Once an official endpoint and its documentation are supplied, a schema-specific importer can be added safely.

## Migration

`database/migrations/011_phase3c_security_advisories.sql` is additive. It does not alter migrations 001–010 or delete existing data. The migration runner is not run automatically.

## Files

New: `api/admin-security.php`, `assets/js/security-admin.js`, `database/migrations/011_phase3c_security_advisories.sql`, `includes/security-risk.php`, `tests/phase3c-security-engine-test.php`, and Phase 3C docs.

Modified: `admin.php`, `destination.php`.

## Local validation

PHP syntax checks and the pure security-engine test are included. Live MySQL migration, browser CRUD, destination rendering and provider connectivity must be verified on the user's Laragon installation.
