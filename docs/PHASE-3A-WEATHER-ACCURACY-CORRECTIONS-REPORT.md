# TRAVELGUARD — Phase 3A Weather Accuracy Corrections

**Status:** Implemented in source package; awaiting local Laragon/database verification.  
**Scope:** Weather display, weather observation diagnostics, provider timezone validation, and regression tests only.

## Implemented

1. **Today's forecast display:** The destination page reads the first element of `daily.time`, `daily.temperature_2m_max`, and `daily.temperature_2m_min` from the immutable provider payload. It displays those as today's forecast high/low with the forecast date. The existing persisted three-day maximum/minimum are separately labelled **3-day forecast range**.
2. **Three-day scoring preserved:** `tg_weather_calculate_risk()` and its thresholds, additive contributions, cap, and Phase 2 risk bands are unchanged. The persisted score still uses the same three-day maximum/minimum and other three-day hazard extrema. The explanation now explicitly identifies the upcoming three-day weather-risk window.
3. **Timezone validation:** `tg_weather_normalize_response()` now rejects missing or invalid provider timezone data. It no longer assumes UTC for a timezone-naive provider timestamp. The normalized `observed_at` remains UTC in the database; the public destination page converts it to the destination/provider timezone for display.
4. **Coordinate/elevation diagnostics:** The destination page now exposes destination coordinates, requested API coordinates (parsed from the stored request URL), returned model coordinates, model elevation, and model-minus-request coordinate differences. Destination coordinates are never changed.
5. **Cache provenance:** New observations include a namespaced `_travelguard_cache` metadata object in `raw_response_json` with cache-hit status and cache retrieval timestamp when available. Older observations do not contain this metadata and therefore show provenance as unknown in SQL diagnostics.
6. **Database diagnostics:** Added a read-only MySQL query to inspect the latest Manali observation, normalized columns, raw current fields, timestamps, coordinates, elevation and cache metadata.

## Why Manali's earlier values cannot yet be explained conclusively

No live MySQL connection or Manali database record was available in the build environment. Consequently, the earlier displayed values (85%, 3.0°C, 0.28 mm) cannot be attributed to stale cache, a different observation time, a different response, or a database/display issue without reading that observation's `raw_response_json`, `requested_at`, `observed_at`, request URL and stored columns.

Run `PHASE-3A-WEATHER-ACCURACY-DIAGNOSTIC.sql` in the existing TravelGuard database. Compare the normalized columns to `raw_response_json.current.*`:

- If raw JSON itself contains 85 / 3.0 / 0.28, the saved response differed from the separately supplied 86 / 3.1 / 0.18 response.
- If raw JSON contains 86 / 3.1 / 0.18 but columns contain 85 / 3.0 / 0.28, investigate the insert mapping or whether the row is from an earlier implementation.
- If the latest row's `requested_at`/`observed_at` predates the supplied response, it is not a same-observation comparison.
- Cache provenance is explicitly recorded only for observations written by this corrected build. For older rows, absence of `_travelguard_cache` means **unknown**, not a cache miss.

## Database and compatibility

- No migration added; migration 009 and migrations 001–008 are unchanged.
- No database command was run and no records were changed.
- No `.env` file is included or overwritten.
- No framework or unrelated feature was introduced.
- Existing `weather_observations` and raw JSON remain readable. The new cache metadata is additive at the JSON object level.

## Validation

- PHP syntax: 71 files passed.
- JavaScript syntax: 21 files passed.
- Weather engine tests: 27 passed, 0 failed.
- Weather static tests: 17 passed, 0 failed.
- Phase 2 risk engine: 22 passed, 0 failed.
- Phase 2 static regression: 14 passed, 0 failed.
- Phase 1 destination regression: 23 passed, 0 failed.
- Schema regression: 31 passed, 0 failed.
- Phase integration regression: 22 passed, 0 failed.

No live MySQL, Open-Meteo HTTP, Laragon browser or scheduler execution was possible in this environment.

## Files changed

- `includes/weather.php`
- `destination.php`
- `tests/phase3a-weather-engine-test.php`

## Files added

- `docs/PHASE-3A-WEATHER-ACCURACY-CORRECTIONS-REPORT.md`
- `docs/PHASE-3A-WEATHER-ACCURACY-DIAGNOSTIC.sql`
- `docs/PHASE-3A-WEATHER-ACCURACY-TEST-REPORT.md`
- `docs/PHASE-3A-WEATHER-ACCURACY-FILE-MANIFEST.md`
- `docs/PHASE-3A-WEATHER-ACCURACY-INSTALL-ROLLBACK.md`

## Approval boundary

This package completes only the approved weather accuracy corrections. Health, Security and Disaster integrations have not been started.
