-- Read-only diagnostic for the latest Manali weather observation.
-- Run in the TravelGuard database (MySQL 8+). This query does not modify data.
SELECT
    d.id AS destination_id,
    d.city,
    d.country,
    d.latitude AS destination_latitude,
    d.longitude AS destination_longitude,
    o.id AS observation_id,
    o.requested_at AS requested_at_utc,
    o.observed_at AS observed_at_utc,
    o.provider_timezone,
    o.temperature_c,
    o.relative_humidity_pct,
    o.apparent_temperature_c,
    o.precipitation_mm,
    o.wind_speed_kmh,
    o.source_url AS request_url,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$.current.temperature_2m')) AS raw_current_temperature,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$.current.relative_humidity_2m')) AS raw_current_humidity,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$.current.apparent_temperature')) AS raw_current_apparent_temperature,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$.current.precipitation')) AS raw_current_precipitation,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$.current.wind_speed_10m')) AS raw_current_wind_speed,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$.timezone')) AS raw_timezone,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$.latitude')) AS model_latitude,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$.longitude')) AS model_longitude,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$.elevation')) AS model_elevation_m,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$._travelguard_cache.cache_hit')) AS cache_hit,
    JSON_UNQUOTE(JSON_EXTRACT(o.raw_response_json, '$._travelguard_cache.retrieved_at_utc')) AS cache_retrieved_at_utc,
    o.raw_response_json
FROM destinations d
JOIN weather_observations o ON o.destination_id = d.id
WHERE LOWER(d.city) = 'manali'
ORDER BY o.id DESC
LIMIT 1;

-- Optional: inspect recent observations to identify stale/cache-era differences.
SELECT id, requested_at, observed_at, provider_timezone,
       temperature_c, relative_humidity_pct, apparent_temperature_c,
       precipitation_mm, wind_speed_kmh,
       JSON_UNQUOTE(JSON_EXTRACT(raw_response_json, '$._travelguard_cache.cache_hit')) AS cache_hit,
       JSON_UNQUOTE(JSON_EXTRACT(raw_response_json, '$._travelguard_cache.retrieved_at_utc')) AS cache_retrieved_at_utc
FROM weather_observations
WHERE destination_id = (SELECT id FROM destinations WHERE LOWER(city)='manali' ORDER BY id LIMIT 1)
ORDER BY id DESC
LIMIT 10;
