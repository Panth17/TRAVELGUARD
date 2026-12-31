<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once BASE_PATH . '/includes/weather.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not Found\n");
}
$force = false; $limit = 0; $offset = 0;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if ($arg === '--force') $force = true;
    elseif (preg_match('/^--limit=(\d+)$/', $arg, $m)) $limit = (int)$m[1];
    elseif (preg_match('/^--offset=(\d+)$/', $arg, $m)) $offset = (int)$m[1];
    else { fwrite(STDERR, "Usage: php cli/weather-sync.php [--force] [--limit=COUNT] [--offset=COUNT]\n"); exit(2); }
}
try {
    $summary = tg_weather_sync_batch(db(), $force, $limit, $offset);
    if ($summary['status'] === 'locked') {
        fwrite(STDERR, "Another weather batch is already running. No destinations were processed.\n");
        exit(3);
    }
    printf(
        "TRAVELGUARD weather sync: processed=%d success=%d failed=%d skipped=%d\n",
        $summary['processed'], $summary['success'], $summary['failed'], $summary['skipped']
    );
    foreach ($summary['results'] as $r) {
        printf("destination=%d status=%s%s\n", $r['destination_id'], $r['status'], isset($r['error']) ? ' error=' . $r['error'] : (isset($r['reason']) ? ' reason=' . $r['reason'] : ''));
    }
    exit($summary['failed'] > 0 ? 1 : 0);
} catch (Throwable $e) {
    app_log('error', 'Weather scheduler batch failed', ['exception' => get_class($e)]);
    fwrite(STDERR, "Weather sync could not complete. Check storage/logs/app.log.\n");
    exit(1);
}
