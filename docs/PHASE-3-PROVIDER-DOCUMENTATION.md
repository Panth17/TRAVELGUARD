# Phase 3 Provider Documentation

| Dimension | Provider | Endpoint / access | Automation | Publication rule |
|---|---|---|---|---|
| Weather | Open-Meteo | `https://api.open-meteo.com/v1/forecast` | Existing weather sync | Current observation and freshness checks |
| Health | WHO Disease Outbreak News | `https://www.who.int/api/news/diseaseoutbreaknews` | Existing WHO sync | Imported rows are drafts; admin confirms destination relevance |
| Health | CDC Travel Health Notices | Official notice pages/feed where supported | Not automatically imported in this release | Admin curation only; do not assume an undocumented API |
| Security | Government travel advice | Configure only a documented official HTTPS feed | No universal importer configured | Admin creates and verifies advisories with source URL |
| Disaster | USGS ComCat | `https://earthquake.usgs.gov/fdsnws/event/1/query` | Hourly; last seven days; max 500 records | Event and destination association require review |
| Disaster | NASA EONET v3 | `https://eonet.gsfc.nasa.gov/api/v3/events` | Hourly; open events; max 500 records | Event and destination association require review |

## USGS fields

The adapter consumes GeoJSON `features`: feature ID, properties title/place/magnitude/time/updated/url/status, and geometry coordinates `[longitude, latitude, depth_km]`. Missing coordinates or invalid records are skipped. No magnitude is fabricated when the provider omits it.

## NASA EONET fields

The adapter consumes the v3 `events` list, event ID/title/categories/geometry/sources/closed. The most recent geometry entry is used. Coordinate arrays are parsed recursively and reduced to a centroid only for approximate destination matching. The centroid is not a hazard footprint and is not proof of exposure.

## Freshness and failure handling

Disaster sync uses one-hour provider refresh windows and MySQL advisory locks. Failed requests retain previously imported records and record an error code in `disaster_sync_state`. Records carry provider retrieval time and source update/event times. Imported event data is never automatically published.

## Attribution

- Open-Meteo attribution and licence details: https://open-meteo.com/en/terms
- WHO Disease Outbreak News: https://www.who.int/emergencies/disease-outbreak-news
- USGS ComCat: https://earthquake.usgs.gov/data/comcat/
- NASA EONET documentation: https://eonet.gsfc.nasa.gov/docs/v3

Provider coverage is not exhaustive. Provider events are not official destination warnings unless the source explicitly says so. TravelGuard's scores are screening indicators, not safety guarantees.
