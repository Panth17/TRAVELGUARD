# TRAVELGUARD Phase 3A — Weather scoring rules

## Scope and interpretation

The weather category is a deterministic screening score from 0 to 100. It is not a meteorological warning, is not an official severe-weather warning, is not a flood model, and is not a prediction of personal safety. The Open-Meteo Forecast API supplies current conditions and forecast variables; this application applies the explicit product thresholds below.

Open-Meteo documents current temperature, apparent temperature, humidity, precipitation, WMO weather code, wind speed and gusts, plus hourly and daily forecast variables. The integration requests a three-day forecast and evaluates the maximum daily hazard values in that period. Source: <https://open-meteo.com/en/docs>.

The Open-Meteo forecast endpoint does **not** provide official government severe-weather warning bulletins in the requested integration. Therefore the system does not create or imply official warning alerts. WMO weather codes are used only as observed/forecast condition descriptors.

## Deterministic contributions

The score is the sum of the highest applicable contribution in each hazard family. Total is capped at 100. No missing field is replaced with zero; if a required score input is absent or invalid, the weather assessment is unavailable and no numeric score is stored.

| Hazard family | Condition | Contribution |
|---|---|---:|
| Apparent temperature or maximum forecast temperature (whichever is higher) | >= 40°C / >= 35°C / >= 32°C / >= 30°C | 30 / 22 / 14 / 7 |
| Apparent temperature or minimum forecast temperature (whichever is lower) | <= -10°C / <= 0°C / <= 5°C / <= 10°C | 30 / 22 / 14 / 7 |
| Maximum single-day forecast precipitation (3-day window) | >= 100 / >= 50 / >= 30 / >= 15 mm | 30 / 22 / 15 / 8 |
| Maximum daily precipitation probability (3-day window) | >= 90 / >= 70 / >= 50% | 10 / 7 / 4 |
| Maximum forecast wind speed (3-day window) | >= 90 / >= 70 / >= 50 / >= 35 km/h | 25 / 18 / 12 / 6 |
| Maximum forecast wind gust (3-day window) | >= 120 / >= 100 / >= 80 / >= 60 km/h | 25 / 18 / 12 / 6 |
| Most severe WMO condition code in current + three forecast days | Thunderstorm with hail (96/99), thunderstorm (95), heavy/freezing rain or heavy snow (65/82/75/86/66/67/56/57), fog (45/48) | 20 / 15 / 12 / 4 |

Only the highest threshold within a family is applied. Contributions across different families are additive and capped at 100. The score uses apparent temperature where supplied; the current air temperature is retained separately for display. The public weather card displays the weather score and its contributing explanation.

## Risk bands

The existing Phase 2 central risk bands are reused unchanged:

- 0–25: Low
- 26–50: Moderate
- 51–75: High
- 76–100: Critical

No duplicate band definitions are introduced.

## Rationale and limitations

Thresholds are application-level screening heuristics selected to make conditions increasingly visible as temperatures, precipitation, wind and WMO hazard severity increase. They are not claimed to be universal health/safety thresholds or calibrated loss probabilities. A 3-day forecast is not a flood forecast; rainfall alone does not determine flood risk. No river levels, drainage, terrain, exposure, official warnings, climate acclimatization or local emergency advisories are inferred.

The score is weather-only and is **not** the Phase 2 overall travel risk score. The overall score remains hidden unless all four Phase 2 categories are complete, sourced, published and unexpired. A successful provider response is not a guarantee of safe conditions.

## Data freshness

- Successful observation validity: 3 hours from retrieval.
- Scheduler cadence: every 3 hours.
- A failed refresh records an error but does not replace or delete the last successful observation.
- Stale observations remain visibly labelled stale; they are not described as current.
- Weather values and source payload are retained as timestamped observations for history and audit.

## Attribution

Weather data by Open-Meteo, licensed under CC BY 4.0. See <https://open-meteo.com/> and <https://creativecommons.org/licenses/by/4.0/>.
