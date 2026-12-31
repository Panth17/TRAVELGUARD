<?php
declare(strict_types=1);
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/includes/weather.php';

$passed = 0; $failed = 0;
$check = static function (bool $ok, string $label) use (&$passed, &$failed): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if ($ok) $passed++; else $failed++;
};

$fixture = [
    'timezone' => 'Asia/Tokyo',
    'current' => [
        'time' => '2026-12-21T12:00', 'temperature_2m' => 28.0, 'apparent_temperature' => 31.0,
        'relative_humidity_2m' => 65, 'precipitation' => 0.2, 'weather_code' => 2,
        'wind_speed_10m' => 18, 'wind_gusts_10m' => 28,
    ],
    'hourly' => ['time' => ['2026-12-21T12:00'], 'precipitation_probability' => [35], 'precipitation' => [0.2]],
    'daily' => [
        'time' => ['2026-12-21','2026-12-22','2026-12-23'], 'temperature_2m_max' => [32,29,27], 'temperature_2m_min' => [23,18,-2.8],
        'precipitation_sum' => [18,2,0], 'precipitation_probability_max' => [65,20,10],
        'wind_speed_10m_max' => [25,18,10], 'wind_gusts_10m_max' => [40,25,15], 'weather_code' => [61,2,0],
    ],
];
$normalized = tg_weather_normalize_response($fixture);
$check($normalized['weather_risk_score'] >= 0 && $normalized['weather_risk_score'] <= 100, 'Valid Open-Meteo response produces bounded weather risk score');
$check($normalized['weather_risk_level'] === tg_risk_level($normalized['weather_risk_score']), 'Weather classification uses centralized Phase 2 risk bands');
$check($normalized['observed_at'] === '2026-12-21 03:00:00', 'Provider-local observation time is normalized to UTC');
$check($normalized['today_forecast_min_temperature_c'] === 23.0 && $normalized['forecast_min_temperature_c'] === -2.8, 'Today forecast low is separate from three-day minimum used by scoring');
$check($normalized['forecast_date'] === '2026-12-21', 'First forecast date is retained for local display');
$check(str_contains($normalized['risk_explanation'], 'Upcoming three-day weather risk'), 'Risk explanation identifies the three-day evaluation window');
$check(str_contains($normalized['risk_explanation'], 'Deterministic weather screening score') || str_contains($normalized['risk_explanation'], 'No configured weather hazard'), 'Risk explanation is explicit and deterministic');

$noTimezone = $fixture; unset($noTimezone['timezone']);
try { tg_weather_normalize_response($noTimezone); $check(false, 'Missing timezone rejected'); }
catch (RuntimeException $e) { $check($e->getMessage() === 'provider_missing_timezone', 'Missing provider timezone marks observation incomplete'); }
$badTimezone = $fixture; $badTimezone['timezone'] = 'Not/A_Real_Zone';
try { tg_weather_normalize_response($badTimezone); $check(false, 'Invalid timezone rejected'); }
catch (RuntimeException $e) { $check($e->getMessage() === 'provider_invalid_observation_time_or_timezone', 'Invalid provider timezone marks observation incomplete'); }
$missing = $fixture; unset($missing['current']['temperature_2m']);
try { tg_weather_normalize_response($missing); $check(false, 'Missing weather field rejected'); }
catch (RuntimeException $e) { $check($e->getMessage() === 'provider_missing_current_temperature_2m', 'Missing weather field rejected without defaulting to zero'); }

try { tg_weather_decode_json('{not-json'); $check(false, 'Invalid JSON rejected'); }
catch (RuntimeException $e) { $check($e->getMessage() === 'provider_invalid_json', 'Invalid JSON rejected safely'); }

$timeout = tg_weather_http_request('https://api.open-meteo.com/v1/forecast', static fn($url, $seconds) => ['ok'=>false,'error'=>'transport_error']);
$check(empty($timeout['ok']) && $timeout['error'] === 'transport_error', 'Transport timeout/unavailable result is surfaced without fabricating data');
$unavailable = tg_weather_http_request('https://api.open-meteo.com/v1/forecast', static fn($url, $seconds) => ['ok'=>false,'error'=>'http_error','http_status'=>503]);
$check(empty($unavailable['ok']) && $unavailable['http_status'] === 503, 'Provider HTTP failure is handled as unavailable');

try { tg_weather_request_url(91, 10); $check(false, 'Invalid coordinates rejected'); }
catch (InvalidArgumentException $e) { $check($e->getMessage() === 'invalid_coordinates', 'Invalid coordinates rejected before HTTP request'); }
try { tg_weather_request_url(20, 181); $check(false, 'Invalid longitude rejected'); }
catch (InvalidArgumentException $e) { $check($e->getMessage() === 'invalid_coordinates', 'Longitude outside WGS84 range rejected'); }

$hot = tg_weather_calculate_risk(['apparent_temperature_c'=>41,'forecast_max_temperature_c'=>41,'forecast_min_temperature_c'=>30,'forecast_precipitation_mm'=>0,'forecast_rain_probability_pct'=>0,'forecast_max_wind_kmh'=>0,'forecast_max_gust_kmh'=>0,'weather_code'=>0,'forecast_weather_code'=>0]);
$check($hot['score'] >= 30 && str_contains($hot['explanation'], 'Extreme apparent / forecast heat'), 'Extreme heat raises weather risk with explanation');
$cold = tg_weather_calculate_risk(['apparent_temperature_c'=>-12,'forecast_max_temperature_c'=>-5,'forecast_min_temperature_c'=>-12,'forecast_precipitation_mm'=>0,'forecast_rain_probability_pct'=>0,'forecast_max_wind_kmh'=>0,'forecast_max_gust_kmh'=>0,'weather_code'=>0,'forecast_weather_code'=>0]);
$check($cold['score'] >= 30 && str_contains($cold['explanation'], 'Extreme apparent / forecast cold'), 'Extreme cold raises weather risk with explanation');
$rain = tg_weather_calculate_risk(['apparent_temperature_c'=>20,'forecast_max_temperature_c'=>22,'forecast_min_temperature_c'=>18,'forecast_precipitation_mm'=>80,'forecast_rain_probability_pct'=>95,'forecast_max_wind_kmh'=>0,'forecast_max_gust_kmh'=>0,'weather_code'=>0,'forecast_weather_code'=>65]);
$check($rain['score'] >= 40 && str_contains($rain['explanation'], 'precipitation'), 'Heavy rainfall and high rain probability raise weather risk');
$wind = tg_weather_calculate_risk(['apparent_temperature_c'=>20,'forecast_max_temperature_c'=>22,'forecast_min_temperature_c'=>18,'forecast_precipitation_mm'=>0,'forecast_rain_probability_pct'=>0,'forecast_max_wind_kmh'=>95,'forecast_max_gust_kmh'=>125,'weather_code'=>0,'forecast_weather_code'=>0]);
$check($wind['score'] >= 50 && str_contains($wind['explanation'], 'wind'), 'Strong winds and gusts raise weather risk');
$storm = tg_weather_calculate_risk(['apparent_temperature_c'=>20,'forecast_max_temperature_c'=>22,'forecast_min_temperature_c'=>18,'forecast_precipitation_mm'=>0,'forecast_rain_probability_pct'=>0,'forecast_max_wind_kmh'=>0,'forecast_max_gust_kmh'=>0,'weather_code'=>99,'forecast_weather_code'=>99]);
$check($storm['score'] >= 20 && str_contains($storm['explanation'], 'hail'), 'Thunderstorm/hail WMO code is treated as a severe weather indicator without inventing an alert');
$calm = tg_weather_calculate_risk(['apparent_temperature_c'=>20,'forecast_max_temperature_c'=>22,'forecast_min_temperature_c'=>18,'forecast_precipitation_mm'=>0,'forecast_rain_probability_pct'=>0,'forecast_max_wind_kmh'=>0,'forecast_max_gust_kmh'=>0,'weather_code'=>0,'forecast_weather_code'=>0]);
$check($calm['score'] === 0.0 && $calm['risk_level'] === 'low', 'No configured hazard threshold yields transparent baseline weather screening score');
$missingScore = tg_weather_calculate_risk([]);
$check($missingScore['status'] === 'incomplete' && $missingScore['score'] === null, 'Missing weather scoring inputs never become a zero score');

$now = new DateTimeImmutable('2026-12-21 12:00:00', new DateTimeZone('UTC'));
$check(!tg_weather_refresh_due('2026-12-21 10:00:00', false, $now), 'Successful refresh within three hours is not repeated');
$check(tg_weather_refresh_due('2026-12-21 08:59:59', false, $now), 'Refresh becomes due at three-hour boundary');
$check(tg_weather_refresh_due('2026-12-21 11:00:00', true, $now), 'Manual force refresh bypasses interval');


$diagnostic = tg_weather_display_diagnostics(['raw_response_json'=>json_encode(['timezone'=>'Asia/Kolkata','latitude'=>32.161686,'longitude'=>77.1584,'elevation'=>1878,'daily'=>$fixture['daily'],'_travelguard_cache'=>['cache_hit'=>true,'retrieved_at_utc'=>'2026-12-21 03:00:00']]),'source_url'=>'https://api.open-meteo.com/v1/forecast?latitude=32.1600000&longitude=77.1500000','provider_timezone'=>'Asia/Kolkata','observed_at'=>'2026-12-21 03:00:00'], ['latitude'=>32.16,'longitude'=>77.15]);
$check($diagnostic['model_elevation_m'] === 1878.0 && $diagnostic['cache_hit'] === true, 'Diagnostics expose model elevation and cache provenance when present');
$check(abs((float)$diagnostic['latitude_difference'] - 0.001686) < 0.000001, 'Diagnostics calculate model-to-request coordinate delta');

echo "Phase 3A weather engine tests: {$passed} passed, {$failed} failed." . PHP_EOL;
exit($failed ? 1 : 0);
