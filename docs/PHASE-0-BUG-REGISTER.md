# TRAVELGUARD — Phase 0 Bug Register

## Fixed during Phase 0

| ID | Severity | Finding | Resolution |
|---|---|---|---|
| TG0-01 | High | Login password rehash incremented `session_version` but the newly created session retained the old version, causing the next protected request to reject the session | Rehash now updates only the password hash; intentional password changes/resets still increment session version |
| TG0-02 | High | `check-db.php` and `create-db.php` could be invoked over HTTP and returned raw PDO exception messages | Both scripts are now CLI-only and return generic errors |
| TG0-03 | Medium | Health diagnostics checked only the core Phase 3A migration and omitted later application tables and migration records | Diagnostics now verify 22 app tables and migration ledger entries 001–007 |
| TG0-04 | Medium | Existing schema test expected only migrations 002–003 and did not account for the later tables | Test now covers migrations 002–007 and 22 app tables; 29/29 checks pass |
| TG0-05 | Medium | Uncaught database connection failures were reported as generic HTTP 500 | Uncaught `DatabaseException` now maps to HTTP 503 with generic JSON for API calls |
| TG0-06 | Low | Dashboard source comment incorrectly described the page as entirely static/demo and unauthenticated | Comment updated to match protected database-backed implementation |
| TG0-07 | Low | README contained obsolete claims that authentication and dashboard were only previews and referenced XAMPP paths | README rewritten for current Laragon target and current feature maturity |

## Remaining bugs / limitations

| ID | Severity | Finding | Status |
|---|---|---|---|
| TG0-R01 | High | Forgot-password request does not send email because SMTP delivery is not implemented/configured | Known limitation; do not present as end-to-end |
| TG0-R02 | Medium | Admin UI is partial; several tables/endpoints have no complete management UI | Deferred to future approved phase |
| TG0-R03 | Medium | Risk assessment writes return HTTP 501; no full evidence-normalization/scoring workflow is active | Deferred; do not generate arbitrary scores |
| TG0-R04 | Medium | Provider calls require cURL/network and political advisory endpoint configuration | Target environment/provider test required |
| TG0-R05 | Medium | Browser responsive/console tests at six target widths were blocked by missing browser engine | Run Laragon browser checklist |
| TG0-R06 | Medium | Live MySQL schema/columns/indexes/FKs/migration rows were not queried in this environment | Owner must verify read-only against Laragon |
| TG0-R07 | Medium | Migrations 004 and 007 are not retry-safe if DDL succeeds but migration ledger recording is interrupted | Known migration resilience risk; don't rerun blindly |
| TG0-R08 | Low | Public destination/risk-map samples remain illustrative | Existing design/data boundary; retain visible labels |

No database migration, data mutation, table deletion, account reset or feature-module implementation was performed.
