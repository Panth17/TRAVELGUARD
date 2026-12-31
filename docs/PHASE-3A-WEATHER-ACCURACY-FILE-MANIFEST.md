# Weather Accuracy Corrections — File Manifest

## Modified

- `includes/weather.php` — strict provider timezone validation; first-day forecast values; explicit three-day score explanation; raw cache provenance metadata; coordinate/elevation diagnostic helper.
- `destination.php` — first-day high/low and forecast date; local observation timestamp; explicit three-day range; destination/request/model coordinate and elevation diagnostics; three-day scoring explanation.
- `tests/phase3a-weather-engine-test.php` — additional forecast-window, timezone, cache and coordinate/elevation tests.

## Added

- `docs/PHASE-3A-WEATHER-ACCURACY-CORRECTIONS-REPORT.md`
- `docs/PHASE-3A-WEATHER-ACCURACY-DIAGNOSTIC.sql`
- `docs/PHASE-3A-WEATHER-ACCURACY-TEST-REPORT.md`
- `docs/PHASE-3A-WEATHER-ACCURACY-FILE-MANIFEST.md`
- `docs/PHASE-3A-WEATHER-ACCURACY-INSTALL-ROLLBACK.md`

## Not changed

- Migrations 001–009; no migration added.
- `config/risk.php`, Phase 2 risk bands, weights and hazard thresholds.
- Existing weather tables/records and provider cache records.
- `.env`; it is not included in this archive.
- Unrelated pages, APIs and integrations.
