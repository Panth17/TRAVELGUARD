<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once BASE_PATH . '/includes/weather.php';

tg_require_admin();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $q = db()->query("SELECT d.id,d.city,d.country,d.latitude,d.longitude,s.last_attempt_at,s.last_success_at,s.last_error_code,s.last_error_summary,s.consecutive_failures,o.observed_at,o.valid_until,o.weather_risk_score,o.weather_risk_level,o.weather_condition,o.temperature_c,o.apparent_temperature_c,o.rain_probability_pct,o.wind_speed_kmh,o.wind_gust_kmh FROM destinations d LEFT JOIN weather_sync_state s ON s.destination_id=d.id LEFT JOIN weather_observations o ON o.id=s.last_observation_id WHERE d.status='published' ORDER BY d.country,d.city");
    $items = $q->fetchAll();
    $published = count($items);
    $success = 0;
    $failures = 0;
    $lastSuccess = null;
    foreach ($items as $item) {
        if (!empty($item['last_success_at'])) {
            $success++;
            if ($lastSuccess === null || $item['last_success_at'] > $lastSuccess) $lastSuccess = $item['last_success_at'];
        }
        if (!empty($item['last_error_code'])) $failures++;
    }
    $source = db()->query("SELECT id,name,provider_name,provider_url,is_active FROM data_sources WHERE code='open_meteo_weather' LIMIT 1")->fetch();
    $lastLog = db()->query("SELECT result_status,retrieved_at,http_status,error_code FROM data_source_logs WHERE data_source_id=(SELECT id FROM data_sources WHERE code='open_meteo_weather' LIMIT 1) ORDER BY id DESC LIMIT 1")->fetch();
    api_success([
        'provider' => [
            'name' => $source['provider_name'] ?? 'Open-Meteo',
            'configured' => $source && (int)$source['is_active'] === 1,
            'endpoint' => 'https://api.open-meteo.com/v1/forecast',
            'connection_status' => !$lastLog ? 'not_tested' : ($lastLog['result_status'] === 'success' ? 'last_request_succeeded' : 'last_request_failed'),
            'last_request_at' => $lastLog['retrieved_at'] ?? null,
            'last_http_status' => isset($lastLog['http_status']) ? (int)$lastLog['http_status'] : null,
        ],
        'summary' => ['published_destinations' => $published, 'with_successful_update' => $success, 'failures' => $failures, 'last_success_at' => $lastSuccess],
        'items' => $items,
        'refresh_interval_hours' => 3,
    ]);
}

if ($method === 'POST') {
    tg_method('POST');
    tg_require_csrf();
    tg_rate_limit('weather_manual_refresh', 20, 3600);
    $data = tg_json_input();
    $id = filter_var($data['destination_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) api_error('destination_required', 'Choose a published destination to refresh.', 422);
    $q = db()->prepare("SELECT id,city,country,latitude,longitude FROM destinations WHERE id=:id AND status='published' LIMIT 1");
    $q->execute([':id' => $id]);
    $destination = $q->fetch();
    if (!$destination) api_error('destination_not_found', 'Published destination not found.', 404);
    $result = tg_weather_sync_destination(db(), $destination, true);
    if ($result['status'] !== 'success') {
        api_error('weather_refresh_failed', 'Weather data could not be refreshed. The last successful observation, if any, has been preserved.', 503, ['reason' => $result['error'] ?? $result['reason'] ?? 'unavailable']);
    }
    tg_audit('weather_manual_refresh', 'destination', (int)$id, 'Manually refreshed Open-Meteo weather data.');
    api_success(['result' => $result], 200);
}

header('Allow: GET, POST');
api_error('method_not_allowed', 'Method not allowed.', 405);
