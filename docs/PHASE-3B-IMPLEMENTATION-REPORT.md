# TRAVELGUARD Phase 3B — Health Risk Integration

## Scope

Adds destination-scoped public-health advisories, a separate 0–100 health screening score, administrator curation, WHO Disease Outbreak News ingestion, CLI refresh, public destination presentation, and synchronization diagnostics. Existing Phase 2 overall risk scoring and Phase 3A weather behavior are not changed.

## Source strategy

### WHO Disease Outbreak News

- Documented collection endpoint: `https://www.who.int/api/news/diseaseoutbreaknews`
- WHO documents a JSON collection with fields including `Id`, `PublicationDate`, `UrlName`, `Title`, `Summary`, `Overview`, and `ItemDefaultUrl`.
- The implementation retrieves the latest 50 items using OData `$orderby=PublicationDate desc&$top=50` and caches the response for one hour.
- Every imported item is inserted/updated as `draft`, with `severity=unknown`, `confirmation_status=unconfirmed`, and an explicit unreviewed geography placeholder. No destination mapping, severity, or publication status is inferred from text.
- Administrators must confirm the disease/hazard, geographic relevance, severity, normalized advisory level, validity and destination mapping before publication.

### CDC and regional public-health sources

CDC Travelers' Health publishes an official Travel Notices RSS feed at `https://wwwnc.cdc.gov/travel/rss/notices.xml`. This phase does not automatically parse CDC or regional feeds. It provides a manual curation path for CDC, WHO regional office, and national/regional authority notices. This avoids relying on unverified HTML scraping or assuming an undocumented machine-readable format. The CDC RSS feed is available as a source reference for manual review.

## Health scoring model

Scoring is independent from `config/risk.php` and does not update Phase 2 overall risk assessments.

- Reviewed advisory level (1–5) contributes 40%, mapped to 20, 40, 60, 80, or 100 points.
- Reviewed severity contributes 35%: low 25, moderate 50, high 75, critical 100.
- Publication recency contributes 15%: <=7 days 100, <=30 days 70, <=90 days 40, older 10.
- Confirmation contributes 10%: confirmed 100, potential 50, unconfirmed 0.
- Final score is rounded to an integer and capped at 100.
- Separate health levels: 0–24 low, 25–49 moderate, 50–74 high, 75–100 critical.
- Geographic relevance is a mandatory scope gate: a published advisory must be explicitly linked to at least one published destination. No association means no destination score.
- Missing severity, reviewed level, publication date, invalid validity or expired validity produces no score (`NULL`), never zero.

The advisory level and severity are administrator-reviewed normalized values; WHO Disease Outbreak News does not provide a universal numeric travel advisory level. The score is a transparent application screening heuristic, not clinical guidance, epidemiological prediction, or an official WHO/CDC risk rating.

## Migration 010

`database/migrations/010_phase3b_health_advisories.sql` creates three additive tables:

1. `health_advisories`: source and publication details, severity, status, validity, confirmation, scoring fields and raw source metadata.
2. `health_advisory_destinations`: explicit many-to-many mapping to published destinations.
3. `health_sync_state`: provider attempt/success/error counters.

Migrations 001–009 are not edited. No existing records are deleted or rewritten. Migration is not executed automatically.

## Security and behavior

- Admin page and API use existing `tg_require_admin()`.
- Mutating API actions use existing CSRF verification and session rate limiting.
- Writes use PDO prepared statements and transactions.
- Admin actions are recorded through `tg_audit()`.
- WHO refresh uses existing provider cache, provider logging, one-hour TTL and a MySQL advisory lock.
- Failed refreshes preserve existing advisories and record sync failure state.
- Imported WHO records remain drafts; no automatic public publication.
- Existing weather scheduler and weather lock are untouched.

## Public status meanings

- `current_assessment`: one or more active, valid, explicitly linked advisories have enough reviewed information to calculate a score.
- `incomplete`: published advisory exists but one or more scoring inputs are missing/invalid.
- `expired`: only expired advisories remain linked.
- `no_active_advisory`: a recent successful WHO sync exists, with no recorded sync error, but no active published advisory is linked to this destination. This is not a verified-safe status.
- `unavailable`: no successful health sync has been recorded or the health data tables/provider are unavailable.

## Limitations

- WHO DON is not an exhaustive global health surveillance feed and does not imply every outbreak is reported.
- WHO records often contain broad or multi-country narratives. The application deliberately does not auto-geocode or auto-assign destination coverage.
- CDC RSS and regional/national notices are curated manually in this release.
- Provider access and response behavior can change; the live endpoint was inspected during development, but the PHP cURL/MySQL runtime in Laragon was not available for a full end-to-end sync test in this environment.
- Health advisories are informational and do not replace official local advice, medical care or travel-health consultation.
