<?php
declare(strict_types=1);

require_once BASE_PATH . '/includes/providers.php';
require_once BASE_PATH . '/includes/risk-engine.php';

const TG_WEATHER_PROVIDER_CODE = 'open_meteo_weather';
const TG_WEATHER_SOURCE_URL = 'https://open-meteo.com/en/docs';
const TG_WEATHER_API_URL = 'https://api.open-meteo.com/v1/forecast';
const TG_WEATHER_TTL_SECONDS = 10800;

/** Return a finite numeric value only; missing provider values remain null. */
function tg_weather_number(mixed $value, float $min = -1000, float $max = 1000): ?float
{
    if ($value === null || $value === '' || !is_numeric($value)) return null;
    $number = (float)$value;
    return is_finite($number) && $number >= $min && $number <= $max ? $number : null;
}


/** Testable transport seam; production defaults to the existing cURL provider helper. */
function tg_weather_http_request(string $url, ?callable $transport = null): array
{
    if ($transport !== null) return $transport($url, 15);
    return tg_http_get($url, ['Accept: application/json'], 15);
}

function tg_weather_decode_json(string $body): array
{
    try {
        $data = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new RuntimeException('provider_invalid_json');
    }
    if (!is_array($data)) throw new RuntimeException('provider_invalid_json');
    return $data;
}

function tg_weather_refresh_due(?string $lastSuccessAt, bool $force = false, ?DateTimeImmutable $now = null): bool
{
    if ($force || $lastSuccessAt === null || $lastSuccessAt === '') return true;
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    try { $last = new DateTimeImmutable($lastSuccessAt, new DateTimeZone('UTC')); }
    catch (Throwable $e) { return true; }
    return $last <= $now->modify('-3 hours');
}

function tg_weather_code_label(?int $code): string
{
    if ($code === null) return 'Condition unavailable';
    return match ($code) {
        0 => 'Clear sky',
        1 => 'Mainly clear',
        2 => 'Partly cloudy',
        3 => 'Overcast',
        45, 48 => 'Fog',
        51, 53, 55 => 'Drizzle',
        56, 57 => 'Freezing drizzle',
        61, 63 => 'Rain',
        65 => 'Heavy rain',
        66, 67 => 'Freezing rain',
        71, 73 => 'Snowfall',
        75 => 'Heavy snowfall',
        77 => 'Snow grains',
        80, 81 => 'Rain showers',
        82 => 'Violent rain showers',
        85, 86 => 'Snow showers',
        95 => 'Thunderstorm',
        96, 99 => 'Thunderstorm with hail',
        default => 'Other / unclassified WMO condition',
    };
}

/**
 * Transparent heuristic, not an official warning or forecast probability.
 * Additive hazard contributions are capped at 100. Thresholds are conservative
 * product rules documented in docs/PHASE-3A-WEATHER-SCORING.md.
 */
function tg_weather_calculate_risk(array $v): array
{
    $factors = [];
    $required = [
        'apparent_temperature_c' => $v['apparent_temperature_c'] ?? $v['temperature_c'] ?? null,
        'forecast_max_temperature_c' => $v['forecast_max_temperature_c'] ?? null,
        'forecast_min_temperature_c' => $v['forecast_min_temperature_c'] ?? null,
        'forecast_precipitation_mm' => $v['forecast_precipitation_mm'] ?? null,
        'forecast_rain_probability_pct' => $v['forecast_rain_probability_pct'] ?? null,
        'forecast_wind_kmh' => $v['forecast_max_wind_kmh'] ?? $v['wind_speed_kmh'] ?? null,
        'forecast_gust_kmh' => $v['forecast_max_gust_kmh'] ?? $v['wind_gust_kmh'] ?? null,
        'weather_code' => $v['weather_code'] ?? null,
        'forecast_weather_code' => $v['forecast_weather_code'] ?? null,
    ];
    $missing = array_keys(array_filter($required, static fn($value) => $value === null));
    if ($missing !== []) {
        return ['status' => 'incomplete', 'score' => null, 'risk_level' => null, 'explanation' => 'Weather risk is unavailable because required provider fields are missing: ' . implode(', ', $missing) . '.', 'factors' => [], 'missing_fields' => $missing];
    }

    $apparent = $v['apparent_temperature_c'] ?? $v['temperature_c'];
    $heatValue = max((float)$apparent, (float)$v['forecast_max_temperature_c']);
    $coldValue = min((float)$apparent, (float)$v['forecast_min_temperature_c']);
    if ($heatValue >= 40) $factors[] = 'Extreme apparent / forecast heat ' . round($heatValue, 1) . '°C (+30)';
    elseif ($heatValue >= 35) $factors[] = 'High apparent / forecast heat ' . round($heatValue, 1) . '°C (+22)';
    elseif ($heatValue >= 32) $factors[] = 'Elevated apparent / forecast heat ' . round($heatValue, 1) . '°C (+14)';
    elseif ($heatValue >= 30) $factors[] = 'Warm apparent / forecast temperature ' . round($heatValue, 1) . '°C (+7)';
    if ($coldValue <= -10) $factors[] = 'Extreme apparent / forecast cold ' . round($coldValue, 1) . '°C (+30)';
    elseif ($coldValue <= 0) $factors[] = 'Severe apparent / forecast cold ' . round($coldValue, 1) . '°C (+22)';
    elseif ($coldValue <= 5) $factors[] = 'Cold apparent / forecast temperature ' . round($coldValue, 1) . '°C (+14)';
    elseif ($coldValue <= 10) $factors[] = 'Cool apparent / forecast temperature ' . round($coldValue, 1) . '°C (+7)';

    $precip = $v['forecast_precipitation_mm'] ?? null;
    if ($precip !== null) {
        if ($precip >= 100) $factors[] = 'Very heavy daily precipitation ' . round($precip, 1) . ' mm (+30)';
        elseif ($precip >= 50) $factors[] = 'Heavy daily precipitation ' . round($precip, 1) . ' mm (+22)';
        elseif ($precip >= 30) $factors[] = 'High daily precipitation ' . round($precip, 1) . ' mm (+15)';
        elseif ($precip >= 15) $factors[] = 'Moderate daily precipitation ' . round($precip, 1) . ' mm (+8)';
    }

    $prob = $v['forecast_rain_probability_pct'] ?? null;
    if ($prob !== null) {
        if ($prob >= 90) $factors[] = 'Very high precipitation probability ' . round($prob) . '% (+10)';
        elseif ($prob >= 70) $factors[] = 'High precipitation probability ' . round($prob) . '% (+7)';
        elseif ($prob >= 50) $factors[] = 'Elevated precipitation probability ' . round($prob) . '% (+4)';
    }

    $wind = $v['forecast_max_wind_kmh'] ?? $v['wind_speed_kmh'] ?? null;
    if ($wind !== null) {
        if ($wind >= 90) $factors[] = 'Very strong forecast wind ' . round($wind, 1) . ' km/h (+25)';
        elseif ($wind >= 70) $factors[] = 'Strong forecast wind ' . round($wind, 1) . ' km/h (+18)';
        elseif ($wind >= 50) $factors[] = 'Elevated forecast wind ' . round($wind, 1) . ' km/h (+12)';
        elseif ($wind >= 35) $factors[] = 'Breezy forecast wind ' . round($wind, 1) . ' km/h (+6)';
    }

    $gust = $v['forecast_max_gust_kmh'] ?? $v['wind_gust_kmh'] ?? null;
    if ($gust !== null) {
        if ($gust >= 120) $factors[] = 'Extreme wind gusts ' . round($gust, 1) . ' km/h (+25)';
        elseif ($gust >= 100) $factors[] = 'Very strong wind gusts ' . round($gust, 1) . ' km/h (+18)';
        elseif ($gust >= 80) $factors[] = 'Strong wind gusts ' . round($gust, 1) . ' km/h (+12)';
        elseif ($gust >= 60) $factors[] = 'Elevated wind gusts ' . round($gust, 1) . ' km/h (+6)';
    }

    $codes = array_filter([
        $v['weather_code'] ?? null,
        $v['forecast_weather_code'] ?? null,
    ], static fn($x) => $x !== null);
    $codePoints = 0;
    $selectedCode = null;
    foreach ($codes as $candidateCode) {
        $candidateCode = (int)$candidateCode;
        $pointsForCode = in_array($candidateCode, [96, 99], true) ? 20
            : ($candidateCode === 95 ? 15
            : (in_array($candidateCode, [65, 82, 75, 86, 66, 67, 56, 57], true) ? 12
            : (in_array($candidateCode, [45, 48], true) ? 4 : 0)));
        if ($pointsForCode > $codePoints) { $codePoints = $pointsForCode; $selectedCode = $candidateCode; }
    }
    if ($codePoints > 0 && $selectedCode !== null) {
        $factors[] = tg_weather_code_label($selectedCode) . ' WMO condition (+' . $codePoints . ')';
    }

    $points = 0;
    foreach ($factors as $factor) {
        if (preg_match('/\(\+(\d+)\)$/', $factor, $m) === 1) $points += (int)$m[1];
    }
    $score = (float)min(100, $points);
    $explanation = $factors === []
        ? 'No configured weather hazard threshold was crossed in the available current conditions and three-day forecast. This is a weather-only screening score, not a guarantee of safe conditions.'
        : 'Deterministic weather screening score: ' . implode('; ', $factors) . '. Contributions are added and capped at 100. This is not an official severe-weather warning.';
    return ['status' => 'complete', 'score' => $score, 'risk_level' => tg_risk_level($score), 'explanation' => $explanation, 'factors' => $factors, 'missing_fields' => []];
}

function tg_weather_code_severity(int $code): int
{
    if (in_array($code, [96, 99], true)) return 5;
    if ($code === 95) return 4;
    if (in_array($code, [65, 82, 75, 86, 66, 67, 56, 57], true)) return 3;
    if (in_array($code, [45, 48], true)) return 2;
    return $code >= 51 ? 1 : 0;
}

/** Validate and normalize Open-Meteo's current, hourly and daily response shape. */
function tg_weather_normalize_response(array $data): array
{
    $current = $data['current'] ?? null;
    $daily = $data['daily'] ?? null;
    $hourly = $data['hourly'] ?? null;
    if (!is_array($current) || !is_array($daily) || !is_array($hourly)) {
        throw new RuntimeException('provider_missing_sections');
    }
    $requiredCurrent = ['time','temperature_2m','apparent_temperature','relative_humidity_2m','precipitation','weather_code','wind_speed_10m','wind_gusts_10m'];
    foreach ($requiredCurrent as $key) if (!array_key_exists($key, $current) || $current[$key] === null) throw new RuntimeException('provider_missing_current_' . $key);
    $requiredDaily = ['time','temperature_2m_max','temperature_2m_min','precipitation_sum','precipitation_probability_max','wind_speed_10m_max','wind_gusts_10m_max','weather_code'];
    foreach ($requiredDaily as $key) {
        if (!isset($daily[$key]) || !is_array($daily[$key]) || !array_key_exists(0, $daily[$key]) || $daily[$key][0] === null) {
            throw new RuntimeException('provider_missing_daily_' . $key);
        }
    }
    foreach (['time','precipitation_probability'] as $key) {
        if (!isset($hourly[$key]) || !is_array($hourly[$key])) throw new RuntimeException('provider_missing_hourly_' . $key);
    }
    $n = static function (mixed $x, float $min, float $max, string $field): float {
        $v = tg_weather_number($x, $min, $max);
        if ($v === null) throw new RuntimeException('provider_invalid_' . $field);
        return $v;
    };
    $code = static function (mixed $x, string $field): int {
        $v = tg_weather_number($x, 0, 99);
        if ($v === null || floor($v) !== $v) throw new RuntimeException('provider_invalid_' . $field);
        return (int)$v;
    };
    $time = (string)$current['time'];
    $timezoneName = $data['timezone'] ?? null;
    if (!is_string($timezoneName) || trim($timezoneName) === '') {
        throw new RuntimeException('provider_missing_timezone');
    }
    try {
        $providerZone = new DateTimeZone($timezoneName);
        $observed = (new DateTimeImmutable($time, $providerZone))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    } catch (Throwable $e) {
        throw new RuntimeException('provider_invalid_observation_time_or_timezone');
    }
    $series = static function (array $daily, string $key, float $min, float $max, string $field) use ($n): array {
        if (!isset($daily[$key]) || !is_array($daily[$key]) || $daily[$key] === []) throw new RuntimeException('provider_missing_daily_' . $key);
        $values = [];
        foreach (array_slice($daily[$key], 0, 3) as $index => $value) $values[] = $n($value, $min, $max, $field . '_' . $index);
        return $values;
    };
    $maxTemps = $series($daily, 'temperature_2m_max', -100, 70, 'daily_max_temperature');
    $minTemps = $series($daily, 'temperature_2m_min', -120, 70, 'daily_min_temperature');
    $precips = $series($daily, 'precipitation_sum', 0, 3000, 'daily_precipitation');
    $probabilities = $series($daily, 'precipitation_probability_max', 0, 100, 'daily_precipitation_probability');
    $winds = $series($daily, 'wind_speed_10m_max', 0, 500, 'daily_max_wind');
    $gusts = $series($daily, 'wind_gusts_10m_max', 0, 600, 'daily_max_gust');
    if (!isset($daily['weather_code']) || !is_array($daily['weather_code']) || $daily['weather_code'] === []) throw new RuntimeException('provider_missing_daily_weather_code');
    $dailyCodes = [];
    foreach (array_slice($daily['weather_code'], 0, 3) as $index => $dailyCode) $dailyCodes[] = $code($dailyCode, 'daily_weather_code_' . $index);
    $values = [
        'observed_at' => $observed,
        'provider_timezone' => substr($timezoneName, 0, 80),
        'forecast_date' => (string)$daily['time'][0],
        'today_forecast_max_temperature_c' => $maxTemps[0],
        'today_forecast_min_temperature_c' => $minTemps[0],
        'temperature_c' => $n($current['temperature_2m'], -100, 70, 'temperature'),
        'apparent_temperature_c' => $n($current['apparent_temperature'], -120, 80, 'apparent_temperature'),
        'relative_humidity_pct' => $n($current['relative_humidity_2m'], 0, 100, 'humidity'),
        'precipitation_mm' => $n($current['precipitation'], 0, 2000, 'precipitation'),
        'wind_speed_kmh' => $n($current['wind_speed_10m'], 0, 500, 'wind_speed'),
        'wind_gust_kmh' => $n($current['wind_gusts_10m'], 0, 600, 'wind_gust'),
        'weather_code' => $code($current['weather_code'], 'weather_code'),
        'weather_condition' => tg_weather_code_label($code($current['weather_code'], 'weather_code')),
        'forecast_max_temperature_c' => max($maxTemps),
        'forecast_min_temperature_c' => min($minTemps),
        'forecast_precipitation_mm' => max($precips),
        'forecast_rain_probability_pct' => max($probabilities),
        'forecast_max_wind_kmh' => max($winds),
        'forecast_max_gust_kmh' => max($gusts),
        'forecast_weather_code' => (static function (array $codes): int {
            $selected = 0; $severity = -1;
            foreach ($codes as $candidate) {
                $candidate = (int)$candidate;
                if (tg_weather_code_severity($candidate) > $severity) {
                    $selected = $candidate;
                    $severity = tg_weather_code_severity($candidate);
                }
            }
            return $selected;
        })($dailyCodes),
    ];
    $risk = tg_weather_calculate_risk($values);
    if ($risk['status'] !== 'complete') throw new RuntimeException('provider_weather_risk_incomplete');
    return $values + [
        'weather_risk_score' => $risk['score'],
        'weather_risk_level' => $risk['risk_level'],
        'risk_explanation' => 'Upcoming three-day weather risk: ' . $risk['explanation'],
        'risk_factors' => $risk['factors'],
    ];
}

function tg_weather_request_url(float $latitude, float $longitude): string
{
    if (!is_finite($latitude) || $latitude < -90 || $latitude > 90 || !is_finite($longitude) || $longitude < -180 || $longitude > 180) {
        throw new InvalidArgumentException('invalid_coordinates');
    }
    $params = [
        'latitude' => number_format($latitude, 7, '.', ''),
        'longitude' => number_format($longitude, 7, '.', ''),
        'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,precipitation,weather_code,wind_speed_10m,wind_gusts_10m',
        'hourly' => 'precipitation_probability,precipitation,wind_speed_10m,wind_gusts_10m,temperature_2m,weather_code',
        'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max,wind_speed_10m_max,wind_gusts_10m_max',
        'forecast_days' => 3,
        'timezone' => 'auto',
        'temperature_unit' => 'celsius',
        'wind_speed_unit' => 'kmh',
        'precipitation_unit' => 'mm',
    ];
    return TG_WEATHER_API_URL . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

/** Fetch, validate and persist one successful observation; failures preserve the last good observation. */
function tg_weather_sync_destination(PDO $pdo, array $destination, bool $force = false): array
{
    $id = (int)($destination['id'] ?? 0);
    $lat = tg_weather_number($destination['latitude'] ?? null, -90, 90);
    $lng = tg_weather_number($destination['longitude'] ?? null, -180, 180);
    if ($id < 1 || $lat === null || $lng === null) {
        tg_weather_record_failure($pdo, max(0, $id), 'invalid_coordinates', 'Published destination has missing or invalid coordinates.');
        return ['status' => 'failed', 'destination_id' => $id, 'error' => 'invalid_coordinates'];
    }

    $lockName = 'tg_weather_destination_' . $id;
    $lockQ = $pdo->prepare('SELECT GET_LOCK(:name, 0)');
    $lockQ->execute([':name' => $lockName]);
    if ((int)$lockQ->fetchColumn() !== 1) return ['status' => 'skipped', 'destination_id' => $id, 'reason' => 'already_running'];

    try {
        $stateQ = $pdo->prepare('SELECT last_success_at FROM weather_sync_state WHERE destination_id=:id');
        $stateQ->execute([':id' => $id]);
        $lastSuccess = $stateQ->fetchColumn();
        if (!tg_weather_refresh_due(is_string($lastSuccess) ? $lastSuccess : null, $force)) {
            return ['status' => 'skipped', 'destination_id' => $id, 'reason' => 'fresh'];
        }

        $pdo->prepare("INSERT INTO weather_sync_state(destination_id,last_attempt_at,last_error_code,last_error_summary) VALUES(:id,UTC_TIMESTAMP(),NULL,NULL) ON DUPLICATE KEY UPDATE last_attempt_at=UTC_TIMESTAMP(),last_error_code=NULL,last_error_summary=NULL")->execute([':id' => $id]);
        $url = tg_weather_request_url($lat, $lng);
        $cacheKey = hash('sha256', $url);
        $cached = !$force ? tg_provider_cache_get(TG_WEATHER_PROVIDER_CODE, $cacheKey) : null;
        if ($cached !== null) {
            $result = ['ok' => true, 'data' => $cached['data'], 'retrieved_at' => $cached['retrieved_at'], 'cached' => true];
        } else {
            $result = tg_weather_http_request($url);
            if (!empty($result['ok'])) tg_provider_cache_set(TG_WEATHER_PROVIDER_CODE, $cacheKey, $result['data'], TG_WEATHER_TTL_SECONDS);
        }
        if (empty($result['ok'])) {
            $error = (string)($result['error'] ?? 'provider_unavailable');
            tg_weather_record_failure($pdo, $id, $error, 'Open-Meteo request did not return a successful response.');
            tg_log_provider(TG_WEATHER_PROVIDER_CODE, $id, 'weather', $result, 0);
            return ['status' => 'failed', 'destination_id' => $id, 'error' => $error];
        }

        try { $normalized = tg_weather_normalize_response($result['data']); }
        catch (Throwable $e) {
            $error = preg_match('/^provider_[a-z0-9_]+$/', $e->getMessage()) ? $e->getMessage() : 'provider_invalid_response';
            tg_weather_record_failure($pdo, $id, $error, 'Open-Meteo response did not contain valid required weather fields.');
            $failed = ['ok' => false, 'error' => $error, 'http_status' => $result['http_status'] ?? 200];
            tg_log_provider(TG_WEATHER_PROVIDER_CODE, $id, 'weather', $failed, 0);
            return ['status' => 'failed', 'destination_id' => $id, 'error' => $error];
        }

        $sourceQ = $pdo->prepare("SELECT id FROM data_sources WHERE code=:code AND is_active=1 LIMIT 1");
        $sourceQ->execute([':code' => TG_WEATHER_PROVIDER_CODE]);
        $sourceId = (int)$sourceQ->fetchColumn();
        if ($sourceId < 1) {
            tg_weather_record_failure($pdo, $id, 'provider_registry_missing', 'Open-Meteo provider is not active in the data source registry.');
            return ['status' => 'failed', 'destination_id' => $id, 'error' => 'provider_registry_missing'];
        }

        $rawPayload = $result['data'];
        $rawPayload['_travelguard_cache'] = ['cache_hit' => !empty($result['cached']), 'retrieved_at_utc' => $result['retrieved_at'] ?? null];
        $raw = json_encode($rawPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $sourceUrl = $url;
        $observationId = db_transaction(static function (PDO $tx) use ($id, $sourceId, $normalized, $sourceUrl, $raw): int {
        $stmt = $tx->prepare('INSERT INTO weather_observations(destination_id,data_source_id,requested_at,observed_at,valid_until,provider_timezone,temperature_c,apparent_temperature_c,relative_humidity_pct,precipitation_mm,rain_probability_pct,wind_speed_kmh,wind_gust_kmh,weather_code,weather_condition,forecast_max_temperature_c,forecast_min_temperature_c,forecast_precipitation_mm,forecast_rain_probability_pct,forecast_max_wind_kmh,forecast_max_gust_kmh,forecast_weather_code,weather_risk_score,weather_risk_level,risk_explanation,source_url,raw_response_json) VALUES(:destination,:source,UTC_TIMESTAMP(),:observed,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 3 HOUR),:timezone,:temperature,:apparent,:humidity,:precipitation,:probability,:wind,:gust,:code,:condition,:max_temp,:min_temp,:forecast_precip,:forecast_probability,:forecast_wind,:forecast_gust,:forecast_code,:score,:level,:explanation,:source_url,:raw)');
        $stmt->execute([
            ':destination' => $id, ':source' => $sourceId, ':observed' => $normalized['observed_at'],
            ':timezone' => $normalized['provider_timezone'], ':temperature' => $normalized['temperature_c'],
            ':apparent' => $normalized['apparent_temperature_c'], ':humidity' => $normalized['relative_humidity_pct'],
            ':precipitation' => $normalized['precipitation_mm'], ':probability' => $normalized['forecast_rain_probability_pct'],
            ':wind' => $normalized['wind_speed_kmh'], ':gust' => $normalized['wind_gust_kmh'],
            ':code' => $normalized['weather_code'], ':condition' => $normalized['weather_condition'],
            ':max_temp' => $normalized['forecast_max_temperature_c'], ':min_temp' => $normalized['forecast_min_temperature_c'],
            ':forecast_precip' => $normalized['forecast_precipitation_mm'], ':forecast_probability' => $normalized['forecast_rain_probability_pct'],
            ':forecast_wind' => $normalized['forecast_max_wind_kmh'], ':forecast_gust' => $normalized['forecast_max_gust_kmh'],
            ':forecast_code' => $normalized['forecast_weather_code'], ':score' => $normalized['weather_risk_score'],
            ':level' => $normalized['weather_risk_level'], ':explanation' => $normalized['risk_explanation'],
            ':source_url' => $sourceUrl, ':raw' => $raw,
        ]);
        $observationId = (int)$tx->lastInsertId();
        $tx->prepare("UPDATE weather_sync_state SET last_success_at=UTC_TIMESTAMP(),last_observation_id=:observation,last_error_code=NULL,last_error_summary=NULL,consecutive_failures=0 WHERE destination_id=:id")
            ->execute([':observation' => $observationId, ':id' => $id]);
            return $observationId;
        }, $pdo);
        tg_log_provider(TG_WEATHER_PROVIDER_CODE, $id, 'weather', ['ok' => true, 'http_status' => $result['http_status'] ?? 200, 'data' => $result['data']], 1);
        return ['status' => 'success', 'destination_id' => $id, 'observation_id' => $observationId, 'weather_risk_score' => $normalized['weather_risk_score'], 'cached' => !empty($result['cached'])];
    } catch (Throwable $e) {
        app_log('error', 'Weather refresh failed for destination', ['destination_id' => $id, 'exception' => get_class($e)]);
        tg_weather_record_failure($pdo, $id, 'internal_error', 'Weather refresh could not be completed.');
        return ['status' => 'failed', 'destination_id' => $id, 'error' => 'internal_error'];
    } finally {
        $release = $pdo->prepare('SELECT RELEASE_LOCK(:name)');
        $release->execute([':name' => $lockName]);
    }
}

function tg_weather_record_failure(PDO $pdo, int $destinationId, string $code, string $summary): void
{
    if ($destinationId < 1) return;
    try {
        $q = $pdo->prepare("INSERT INTO weather_sync_state(destination_id,last_attempt_at,last_error_code,last_error_summary,consecutive_failures) VALUES(:id,UTC_TIMESTAMP(),:code,:summary,1) ON DUPLICATE KEY UPDATE last_attempt_at=UTC_TIMESTAMP(),last_error_code=VALUES(last_error_code),last_error_summary=VALUES(last_error_summary),consecutive_failures=consecutive_failures+1");
        $q->execute([':id' => $destinationId, ':code' => substr($code, 0, 80), ':summary' => substr($summary, 0, 500)]);
    } catch (Throwable $e) {
        app_log('warning', 'Weather failure state could not be stored', ['destination_id' => $destinationId, 'exception' => get_class($e)]);
    }
}

/** Derive display-only forecast and coordinate diagnostics from the immutable provider payload and request URL. */
function tg_weather_display_diagnostics(array $observation, array $destination): array
{
    $raw = json_decode((string)($observation['raw_response_json'] ?? ''), true);
    if (!is_array($raw)) $raw = [];
    $daily = is_array($raw['daily'] ?? null) ? $raw['daily'] : [];
    $dailyTimes = $daily['time'] ?? [];
    $dailyMax = $daily['temperature_2m_max'] ?? [];
    $dailyMin = $daily['temperature_2m_min'] ?? [];
    $forecastDate = isset($dailyTimes[0]) && is_string($dailyTimes[0]) ? $dailyTimes[0] : null;
    $todayMax = isset($dailyMax[0]) ? tg_weather_number($dailyMax[0], -100, 70) : null;
    $todayMin = isset($dailyMin[0]) ? tg_weather_number($dailyMin[0], -120, 70) : null;
    $timezoneName = $observation['provider_timezone'] ?? ($raw['timezone'] ?? null);
    $localObserved = null;
    $timezoneValid = false;
    if (is_string($timezoneName) && $timezoneName !== '' && !empty($observation['observed_at'])) {
        try {
            $zone = new DateTimeZone($timezoneName);
            $utc = new DateTimeImmutable((string)$observation['observed_at'], new DateTimeZone('UTC'));
            $localObserved = $utc->setTimezone($zone)->format('Y-m-d H:i:s T');
            $timezoneValid = true;
        } catch (Throwable $e) { $timezoneValid = false; }
    }
    $requestedLat = null; $requestedLng = null;
    $sourceUrl = (string)($observation['source_url'] ?? '');
    $query = parse_url($sourceUrl, PHP_URL_QUERY);
    if (is_string($query)) {
        parse_str($query, $params);
        $requestedLat = tg_weather_number($params['latitude'] ?? null, -90, 90);
        $requestedLng = tg_weather_number($params['longitude'] ?? null, -180, 180);
    }
    $modelLat = tg_weather_number($raw['latitude'] ?? null, -90, 90);
    $modelLng = tg_weather_number($raw['longitude'] ?? null, -180, 180);
    $elevation = tg_weather_number($raw['elevation'] ?? null, -500, 10000);
    return [
        'forecast_date' => $forecastDate,
        'today_forecast_max_temperature_c' => $todayMax,
        'today_forecast_min_temperature_c' => $todayMin,
        'local_observed_at' => $localObserved,
        'timezone_valid' => $timezoneValid,
        'requested_latitude' => $requestedLat,
        'requested_longitude' => $requestedLng,
        'model_latitude' => $modelLat,
        'model_longitude' => $modelLng,
        'model_elevation_m' => $elevation,
        'latitude_difference' => ($requestedLat !== null && $modelLat !== null) ? $modelLat - $requestedLat : null,
        'longitude_difference' => ($requestedLng !== null && $modelLng !== null) ? $modelLng - $requestedLng : null,
        'cache_hit' => is_array($raw['_travelguard_cache'] ?? null) ? (bool)($raw['_travelguard_cache']['cache_hit'] ?? false) : null,
        'cache_retrieved_at_utc' => is_array($raw['_travelguard_cache'] ?? null) ? ($raw['_travelguard_cache']['retrieved_at_utc'] ?? null) : null,
        'destination_latitude' => tg_weather_number($destination['latitude'] ?? null, -90, 90),
        'destination_longitude' => tg_weather_number($destination['longitude'] ?? null, -180, 180),
    ];
}

function tg_weather_latest_for_destination(PDO $pdo, int $destinationId): ?array
{
    $q = $pdo->prepare('SELECT o.*,s.last_success_at,s.last_error_code,s.last_error_summary,s.consecutive_failures FROM weather_observations o LEFT JOIN weather_sync_state s ON s.destination_id=o.destination_id WHERE o.destination_id=:id ORDER BY o.id DESC LIMIT 1');
    $q->execute([':id' => $destinationId]);
    $row = $q->fetch();
    return $row ?: null;
}

/** Batch refresh with a process-wide MySQL advisory lock; each destination failure is isolated. */
function tg_weather_sync_batch(PDO $pdo, bool $force = false, int $limit = 0, int $offset = 0): array
{
    $lock = $pdo->query("SELECT GET_LOCK('travelguard_weather_batch',0)")->fetchColumn();
    if ((int)$lock !== 1) return ['status' => 'locked', 'processed' => 0, 'success' => 0, 'failed' => 0, 'skipped' => 0];
    $summary = ['status' => 'success', 'processed' => 0, 'success' => 0, 'failed' => 0, 'skipped' => 0, 'results' => []];
    try {
        $sql = "SELECT id,city,country,latitude,longitude FROM destinations WHERE status='published' ORDER BY id";
        if ($limit > 0) $sql .= ' LIMIT ' . max(1, min(500, $limit)) . ' OFFSET ' . max(0, $offset);
        elseif ($offset > 0) $sql .= ' LIMIT 18446744073709551615 OFFSET ' . max(0, $offset);
        $destinations = $pdo->query($sql)->fetchAll();
        foreach ($destinations as $destination) {
            try {
                $result = tg_weather_sync_destination($pdo, $destination, $force);
            } catch (Throwable $e) {
                $destinationId = (int)($destination['id'] ?? 0);
                app_log('error', 'Weather destination processing failed; continuing batch', ['destination_id' => $destinationId, 'exception' => get_class($e)]);
                tg_weather_record_failure($pdo, $destinationId, 'internal_error', 'Weather refresh could not be completed.');
                $result = ['status' => 'failed', 'destination_id' => $destinationId, 'error' => 'internal_error'];
            }
            $summary['processed']++;
            $summary[$result['status'] === 'success' ? 'success' : ($result['status'] === 'failed' ? 'failed' : 'skipped')]++;
            $summary['results'][] = $result;
            usleep(250000); // 4 requests/second maximum, below the public service's published limits.
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('travelguard_weather_batch')");
    }
    return $summary;
}
