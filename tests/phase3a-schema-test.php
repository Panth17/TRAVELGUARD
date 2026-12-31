<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/database-migrations.php';

/** In-memory PDO stub to test transaction helper control flow without a DB driver. */
final class Phase3AFakePDO extends PDO
{
    public bool $transactionOpen = false;
    public function __construct() {}
    public function inTransaction(): bool { return $this->transactionOpen; }
    public function beginTransaction(): bool { $this->transactionOpen = true; return true; }
    public function commit(): bool { $this->transactionOpen = false; return true; }
    public function rollBack(): bool { $this->transactionOpen = false; return true; }
}

if (PHP_SAPI !== 'cli' && (APP_ENV !== 'local' || !is_local_request())) {
    http_response_code(404);
    exit("Not Found\n");
}

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS  {$label}\n";
    } else {
        $failed++;
        echo "FAIL  {$label}\n";
    }
};

try {
    $files = migration_files();
    $expectedFiles = [
        '002_phase3a_core_tables',
        '003_phase3a_reference_data',
        '004_phase3b_auth_and_activity',
        '005_phase3d_provider_registry',
        '006_phase3d_provider_cache',
        '007_phase3b_session_version',
        '008_risk_assessment_lifecycle',
        '009_weather_observations',
        '010_phase3b_health_advisories',
    ];
    $actualFiles = array_column($files, 'name');
    $assert($actualFiles === $expectedFiles, 'Migration filenames and execution order');

    $expectedTables = [
        'users', 'user_profiles', 'user_preferences', 'destinations',
        'destination_categories', 'destination_category_map', 'risk_categories',
        'risk_assessments', 'risk_assessment_details', 'data_sources',
        'data_source_logs', 'risk_assessment_detail_sources', 'saved_destinations',
        'trips', 'trip_destinations', 'alerts', 'user_notifications', 'reports', 'admin_logs',
        'password_reset_tokens', 'user_activity', 'provider_cache',
        'risk_assessment_lifecycle', 'risk_assessment_category_evidence',
        'weather_observations', 'weather_sync_state',
        'health_advisories', 'health_advisory_destinations', 'health_sync_state',
    ];
    $createdTables = [];
    $allSql = '';
    $statementCount = 0;
    foreach ($files as $file) {
        $sql = file_get_contents($file['path']);
        $assert($sql !== false && trim($sql) !== '', $file['name'] . ' is readable');
        if ($sql === false) {
            continue;
        }
        $allSql .= "\n" . $sql;
        $statements = split_sql_statements($sql);
        $statementCount += count($statements);
        foreach ($statements as $statement) {
            if (preg_match('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`?([a-z0-9_]+)`?/i', $statement, $match) === 1) {
                $createdTables[] = strtolower($match[1]);
            }
        }
    }
    sort($expectedTables);
    sort($createdTables);
    $assert($createdTables === $expectedTables, 'All 29 expected application tables are declared exactly once');
    $assert($statementCount >= 20, 'Migration SQL parses into executable statements');
    $assert(substr_count($allSql, 'ENGINE=InnoDB') === count($expectedTables), 'Every application table uses InnoDB');
    $assert(substr_count($allSql, 'DEFAULT CHARSET=utf8mb4') === count($expectedTables), 'Every application table uses utf8mb4');
    $assert(substr_count($allSql, 'FOREIGN KEY') >= 25, 'Relational foreign keys are present');
    $assert(str_contains($allSql, 'uq_saved_destinations') || str_contains($allSql, 'PRIMARY KEY (`user_id`,`destination_id`)'), 'Saved destinations have a duplicate-prevention key');
    $assert(str_contains($allSql, 'uq_user_notifications_user_alert'), 'User notifications have a duplicate-prevention key');
    $assert(str_contains($allSql, 'uq_risk_assessment_detail_category'), 'One category detail per assessment is enforced');
    $assert(str_contains($allSql, 'overall_score` DECIMAL(5,2) NULL'), 'Overall risk score supports unavailable/incomplete state');
    $assert(str_contains($allSql, 'category_score` DECIMAL(5,2) NULL'), 'Category score supports unavailable data');
    $assert(!preg_match('/CREATE\s+TABLE[^;]*`weight`/is', $allSql), 'Risk-category table does not duplicate canonical weights');
    $seedFile = array_values(array_filter($files, static fn (array $file): bool => $file['name'] === '003_phase3a_reference_data'))[0] ?? null;
    $seedSql = $seedFile ? (file_get_contents($seedFile['path']) ?: '') : '';
    preg_match_all('/\(\'([a-z_]+)\'\s*,/', $seedSql, $seedMatches);
    $seedCodes = $seedMatches[1] ?? [];
    sort($seedCodes);
    $expectedSeedCodes = ['weather', 'health', 'political', 'disaster'];
    sort($expectedSeedCodes);
    $assert($seedCodes === $expectedSeedCodes, 'Reference-data migration seeds exactly the four approved risk category codes');

    $risk = require BASE_PATH . '/config/risk.php';
    $weightsOk = ($risk['weights'] ?? []) === [
        'weather' => 0.30,
        'health' => 0.25,
        'political' => 0.25,
        'disaster' => 0.20,
    ];
    $levelsOk = ($risk['levels'] ?? []) === [
        ['key' => 'low', 'label' => 'Low', 'min' => 0, 'max' => 25],
        ['key' => 'moderate', 'label' => 'Moderate', 'min' => 26, 'max' => 50],
        ['key' => 'high', 'label' => 'High', 'min' => 51, 'max' => 75],
        ['key' => 'critical', 'label' => 'Critical', 'min' => 76, 'max' => 100],
    ];
    $assert($weightsOk && $levelsOk, 'Approved risk weights and score thresholds remain unchanged');

    $splitTest = split_sql_statements("-- a comment; with delimiter\nINSERT INTO `t` (`v`) VALUES ('semi;colon');\n# another ; comment\nCREATE TABLE `z` (`id` INT);\n");
    $assert(count($splitTest) === 2, 'SQL splitter ignores semicolons in strings and comments');

    $email = validate_email('  PANTh@example.com  ');
    $badDate = validate_date('2026-02-30', 'Date', true);
    $goodDate = validate_date('2026-12-14', 'Date', true);
    $badInteger = validate_integer('3 OR 1=1', 'Limit', 1, 20);
    $assert($email['valid'] && $email['value'] === 'panth@example.com', 'Email validation trims and normalizes valid values');
    $assert(!$badDate['valid'] && $goodDate['valid'], 'Date validation rejects impossible calendar dates');
    $assert(!$badInteger['valid'], 'Integer validation rejects non-integer input');

    $requestId = api_request_id();
    $assert(preg_match('/^[a-f0-9]{24}$/D', $requestId) === 1, 'API request IDs are opaque and correctly formatted');
    $redacted = app_log_redact_context(['DB_PASS' => 'secret-value', 'nested' => ['access_token' => 'secret-token', 'safe' => 'ok']]);
    $assert($redacted['DB_PASS'] === '[redacted]' && $redacted['nested']['access_token'] === '[redacted]' && $redacted['nested']['safe'] === 'ok', 'Structured logging redacts credential-like fields');

    $commitPdo = new Phase3AFakePDO();
    $transactionResult = db_transaction(static fn (PDO $pdo): string => 'committed', $commitPdo);
    $assert($transactionResult === 'committed' && !$commitPdo->inTransaction(), 'Transaction helper commits successful callback work');

    $rollbackPdo = new Phase3AFakePDO();
    try {
        db_transaction(static function (PDO $pdo): void { throw new RuntimeException('test rollback'); }, $rollbackPdo);
    } catch (RuntimeException $e) {
        // Expected: helper should roll the transaction back before rethrowing.
    }
    $assert(!$rollbackPdo->inTransaction(), 'Transaction helper rolls back callback failures');

    $nestedPdo = new Phase3AFakePDO();
    $nestedPdo->transactionOpen = true;
    $nestedRejected = false;
    try {
        db_transaction(static fn (PDO $pdo): null => null, $nestedPdo);
    } catch (LogicException $e) {
        $nestedRejected = true;
    }
    $assert($nestedRejected && $nestedPdo->inTransaction(), 'Nested transaction attempts are rejected without altering the outer transaction');
} catch (Throwable $e) {
    $failed++;
    echo 'FAIL  Test runner exception: ' . get_class($e) . "\n";
}

echo "\nPhase 3A schema tests: {$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
