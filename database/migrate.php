<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/database-migrations.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not Found\n");
}

$args = array_slice($argv ?? [], 1);
$dryRun = in_array('--dry-run', $args, true);
$showStatus = in_array('--status', $args, true);
$unknown = array_values(array_filter($args, static fn (string $arg): bool => !in_array($arg, ['--dry-run', '--status'], true)));
if ($unknown !== [] || ($dryRun && $showStatus)) {
    fwrite(STDERR, "Usage: php database/migrate.php [--dry-run | --status]\n");
    exit(2);
}

try {
    $files = migration_files();

    if ($dryRun) {
        echo "TRAVELGUARD migration dry run\n";
        foreach ($files as $file) {
            $sql = file_get_contents($file['path']);
            if ($sql === false) {
                throw new RuntimeException('A migration file could not be read.');
            }
            printf("- %s: %d SQL statement(s)\n", $file['name'], count(split_sql_statements($sql)));
        }
        echo "No database connection was opened and no changes were made.\n";
        exit(0);
    }

    $pdo = db();
    if ($showStatus) {
        $rows = $pdo->query('SELECT `migration`,`description`,`applied_at` FROM `schema_migrations` ORDER BY `id`')->fetchAll();
        echo "TRAVELGUARD applied migrations\n";
        foreach ($rows as $row) {
            printf("- %s | %s | %s\n", $row['migration'], $row['description'], $row['applied_at']);
        }
        exit(0);
    }

    $result = apply_database_migrations($pdo);
    if ($result['count'] === 0) {
        echo "Database schema is up to date.\n";
    } else {
        echo "Applied migration(s): " . implode(', ', $result['applied']) . "\n";
    }
    echo "Migration run completed.\n";
} catch (Throwable $e) {
    app_log('error', 'Database migration failed', [
        'exception' => get_class($e),
        'code' => (string) $e->getCode(),
    ]);
    fwrite(STDERR, "Migration failed. Check the local database configuration and storage/logs/app.log.\n");
    if (APP_ENV === 'local') {
        fwrite(STDERR, 'Reason: ' . preg_replace('/[\r\n]+/', ' ', $e->getMessage()) . "\n");
    }
    exit(1);
}
