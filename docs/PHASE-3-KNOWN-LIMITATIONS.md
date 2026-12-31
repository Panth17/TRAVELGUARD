# Phase 3 Known Limitations

- This build container has no PDO drivers/MySQL service and no cURL extension. No migration application, database CRUD, or live provider HTTP success is claimed from this environment.
- The disaster adapter has a PHP stream fallback if `allow_url_fopen` is enabled; production Laragon should enable PHP cURL for more predictable TLS, timeout, and response handling.
- NASA EONET polygon geometry is represented by an approximate coordinate centroid for candidate proximity. It is not a geospatial intersection and must not be interpreted as an event footprint or threat.
- The 100 km proximity radius is only a review-candidate heuristic. It is not a risk threshold. A reviewer must verify the event's relationship to each destination.
- Disaster scores remain unavailable. A defensible scoring model needs provider-specific impact/severity evidence, validated exposure geometry, and policy approval. Magnitude or proximity alone is insufficient for a general destination safety score.
- No automated UK FCDO, US State Department, or Australian Smartraveller ingestion is claimed. Phase 3C remains administrator-curated unless a verified official feed is configured.
- CDC automated ingestion is not enabled; no undocumented endpoint is assumed.
- The disaster admin API is implemented and protected, but a dedicated visual disaster-management panel has not been added to the admin dashboard in this release. Administrators can use the JSON API and the checklist in this guide.
- Existing historical Phase 2 assessments remain historical records. This release does not backfill or recalculate old assessments from provider data.
- Browser-based responsive and workflow tests require the user's Laragon environment.
