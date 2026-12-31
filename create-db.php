
<?php
// Local setup utility: never expose database operations or diagnostics over HTTP.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not Found\n");
}

$env = [];

foreach (file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES) as $line) {
    $line = trim($line);

    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
        continue;
    }

    [$key, $value] = explode('=', $line, 2);
    $env[trim($key)] = trim(trim($value), "\"'");
}

try {
    $pdo = new PDO(
        "mysql:host={$env['DB_HOST']};port={$env['DB_PORT']}",
        $env['DB_USER'],
        $env['DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $pdo->exec(
        "CREATE DATABASE IF NOT EXISTS travelguard
         CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );

    echo "SUCCESS: TravelGuard database is ready.";

} catch (PDOException $e) {
    fwrite(STDERR, "FAILED: database operation failed. Check the local database configuration.\n");
}
