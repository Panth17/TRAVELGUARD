<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once BASE_PATH . '/includes/disaster.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not Found\n");
}

$force = false;
$limit = 500;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if ($arg === '--force') {
        $force = true;
    } elseif (preg_match('/^--limit=(\d+)$/', $arg, $matches)) {
        $limit = (int)$matches[1];
        if ($limit < 1 || $limit > 500) {
            fwrite(STDERR, "--limit must be between 1 and 500.\n");
            exit(2);
        }
    } else {
        fwrite(STDERR, "Usage: php cli/disaster-sync.php [--force] [--limit=1..500]\n");
        exit(2);
    }
}

$result = tg_disaster_sync_all(db(), $force, $limit);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit((!empty($result['usgs']['ok']) && !empty($result['eonet']['ok'])) ? 0 : 1);
