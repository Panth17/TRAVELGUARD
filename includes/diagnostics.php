<?php
declare(strict_types=1);

/**
 * Shared environment checks used by api/health.php and tests/db-test.php.
 * Check details and hints must never contain credentials or raw database errors.
 */
function diagnostics_check(string $id, string $label, bool $ok, string $detail = '', string $hint = ''): array
{
    return [
        'id' => $id,
        'label' => $label,
        'ok' => $ok,
        'detail' => $detail,
        'hint' => $ok ? '' : $hint,
    ];
}

function db_error_hint(int $code): string
{
    return match ($code) {
        1045 => 'Access denied. Check DB_USER and DB_PASS in .env.',
        1049 => 'Database not found. Import database/schema.sql in phpMyAdmin.',
        2002, 2003, 2006 => 'MySQL is not reachable. Start MySQL in Laragon and check DB_HOST / DB_PORT.',
        default => 'Check the required PHP extensions and review storage/logs/app.log for the safe technical diagnostic.',
    };
}

function diagnostics_all_ok(array $checks): bool
{
    foreach ($checks as $check) {
        if (empty($check['ok'])) {
            return false;
        }
    }
    return true;
}

/** Validate the central risk model without creating a second source of truth. */
function diagnostics_risk_model_ok(array $risk): bool
{
    $expectedWeights = [
        'weather' => 0.30,
        'health' => 0.25,
        'political' => 0.25,
        'disaster' => 0.20,
    ];
    $expectedLevels = [
        ['key' => 'low', 'label' => 'Low', 'min' => 0, 'max' => 25],
        ['key' => 'moderate', 'label' => 'Moderate', 'min' => 26, 'max' => 50],
        ['key' => 'high', 'label' => 'High', 'min' => 51, 'max' => 75],
        ['key' => 'critical', 'label' => 'Critical', 'min' => 76, 'max' => 100],
    ];

    if (!isset($risk['weights'], $risk['levels']) || $risk['weights'] !== $expectedWeights) {
        return false;
    }

    return $risk['levels'] === $expectedLevels && abs(array_sum($risk['weights']) - 1.0) < 0.000001;
}

function run_diagnostics(): array
{
    $checks = [];

    $checks[] = diagnostics_check(
        'php_version',
        'PHP 8.0+ runtime',
        PHP_VERSION_ID >= 80000,
        'PHP ' . PHP_VERSION,
        'Install a XAMPP build that ships PHP 8.0 or newer.'
    );

    $missing = array_values(array_filter(
        REQUIRED_PHP_EXTENSIONS,
        static fn (string $ext): bool => !extension_loaded($ext)
    ));
    $checks[] = diagnostics_check(
        'php_extensions',
        'Required PHP extensions',
        $missing === [],
        $missing === [] ? 'All required extensions are loaded.' : 'Missing: ' . implode(', ', $missing),
        'In XAMPP, open Apache > Config > php.ini, enable the missing extensions and restart Apache.'
    );

    $checks[] = diagnostics_check(
        'env_file',
        'Environment file (.env) loaded',
        Env::isLoaded(),
        Env::isLoaded() ? '.env found and loaded.' : '.env not found or unreadable.',
        'Copy .env.example to .env in the project root and set the local database values.'
    );

    $risk = require BASE_PATH . '/config/risk.php';
    $riskOk = diagnostics_risk_model_ok($risk);
    $checks[] = diagnostics_check(
        'risk_config',
        'Approved risk weights and thresholds unchanged',
        $riskOk,
        $riskOk ? 'Weights total 100%; all four approved bands match the project model.' : 'The central risk model differs from the approved configuration.',
        'Restore the approved weights and thresholds in config/risk.php.'
    );

    $db = db_health();
    $dbName = (string) env('DB_NAME', 'travelguard');
    $dbHost = (string) env('DB_HOST', '127.0.0.1') . ':' . (string) env('DB_PORT', '3306');
    $hint = db_error_hint((int) $db['error_code']);
    $checks[] = diagnostics_check('db_server', 'MySQL server reachable', $db['server'], $dbHost, $hint);
    $checks[] = diagnostics_check(
        'db_exists',
        'Database configured and present',
        $db['database_exists'],
        $db['database_exists'] ? 'Database found.' : 'Database not found.',
        $db['server'] ? 'Import database/schema.sql in phpMyAdmin.' : 'Resolve the MySQL server connection first.'
    );
    $checks[] = diagnostics_check(
        'db_pdo',
        'PDO connection and test query',
        $db['connected'],
        $db['connected'] ? 'MySQL ' . $db['version'] . ' | ' . $db['latency_ms'] . ' ms' : 'Database connection unavailable.',
        $hint
    );

    $schemaOk = false;
    $schemaDetail = 'Not checked (no database connection).';
    $referenceOk = false;
    $referenceDetail = 'Not checked (no database connection).';
    if ($db['connected']) {
        try {
            $pdo = db();
            $requiredTables = [
                'users', 'user_profiles', 'user_preferences', 'destinations',
                'destination_categories', 'destination_category_map', 'risk_categories',
                'risk_assessments', 'risk_assessment_details', 'data_sources',
                'data_source_logs', 'risk_assessment_detail_sources', 'saved_destinations',
                'trips', 'trip_destinations', 'alerts', 'user_notifications', 'reports', 'admin_logs',
                'password_reset_tokens', 'user_activity', 'provider_cache',
            ];
            $placeholders = implode(',', array_fill(0, count($requiredTables), '?'));
            $tableStatement = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (' . $placeholders . ')'
            );
            $tableStatement->execute($requiredTables);
            $foundTables = (int) $tableStatement->fetchColumn();

            $trackingExists = db_table_exists('schema_migrations', $pdo);
            $expectedMigrations = [
                '001_phase1_init',
                '002_phase3a_core_tables',
                '003_phase3a_reference_data',
                '004_phase3b_auth_and_activity',
                '005_phase3d_provider_registry',
                '006_phase3d_provider_cache',
                '007_phase3b_session_version',
            ];
            $appliedMigrations = [];
            if ($trackingExists) {
                $migrationStatement = $pdo->prepare(
                    'SELECT `migration` FROM `schema_migrations` WHERE `migration` IN (' .
                    implode(',', array_fill(0, count($expectedMigrations), '?')) . ')'
                );
                $migrationStatement->execute($expectedMigrations);
                $appliedMigrations = array_map('strval', $migrationStatement->fetchAll(PDO::FETCH_COLUMN));
            }
            $missingMigrations = array_values(array_diff($expectedMigrations, $appliedMigrations));
            $migrationsOk = $trackingExists && $missingMigrations === [];
            $schemaOk = $migrationsOk && $foundTables === count($requiredTables);
            $schemaDetail = $foundTables . '/' . count($requiredTables) . ' application tables present; migration tracker ' .
                ($trackingExists ? 'present' : 'missing') . '; migrations ' .
                count($appliedMigrations) . '/' . count($expectedMigrations) . ' recorded' .
                ($missingMigrations ? '; missing: ' . implode(', ', $missingMigrations) : '') . '.';

            if ($schemaOk) {
                $codes = $pdo->query('SELECT `code` FROM `risk_categories` ORDER BY `display_order`')->fetchAll(PDO::FETCH_COLUMN);
                $expectedCodes = ['weather', 'health', 'political', 'disaster'];
                sort($codes);
                sort($expectedCodes);
                $referenceOk = $codes === $expectedCodes;
                $referenceDetail = $referenceOk ? 'All four approved risk categories are seeded.' : 'Risk category reference rows are missing or do not match the approved model.';
            } else {
                $referenceDetail = 'Apply Phase 3A migrations before checking reference records.';
            }
        } catch (Throwable $e) {
            app_log('warning', 'Database schema diagnostics could not be completed', ['exception' => get_class($e)]);
            $schemaDetail = 'Schema diagnostic query unavailable.';
            $referenceDetail = 'Risk-category reference data could not be checked.';
        }
    }

    $checks[] = diagnostics_check(
        'db_schema',
        'Application schema and migrations 001–007 installed',
        $schemaOk,
        $schemaDetail,
        'Run php database/migrate.php from the project directory after importing database/schema.sql.'
    );
    $checks[] = diagnostics_check(
        'db_reference_data',
        'Four risk category reference records',
        $referenceOk,
        $referenceDetail,
        'Run php database/migrate.php to apply the reference-data migration.'
    );

    $charsetOk = false;
    $charsetDetail = 'Not checked (no database connection).';
    if ($db['connected']) {
        try {
            $charsetStatement = db()->prepare(
                'SELECT DEFAULT_CHARACTER_SET_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = :name'
            );
            $charsetStatement->execute([':name' => $dbName]);
            $charset = (string) $charsetStatement->fetchColumn();
            $charsetOk = strtolower($charset) === 'utf8mb4';
            $charsetDetail = $charset !== '' ? $charset : 'Unknown charset.';
        } catch (Throwable $e) {
            app_log('warning', 'Database charset diagnostics could not be completed', ['exception' => get_class($e)]);
            $charsetDetail = 'Charset diagnostic query unavailable.';
        }
    }
    $checks[] = diagnostics_check(
        'db_charset',
        'Database default charset is utf8mb4',
        $charsetOk,
        $charsetDetail,
        'Create the database with utf8mb4 using database/schema.sql.'
    );

    $notWritable = [];
    foreach (['logs', 'uploads', 'cache'] as $dir) {
        $path = BASE_PATH . '/storage/' . $dir;
        if (!is_dir($path) || !is_writable($path)) {
            $notWritable[] = $dir;
        }
    }
    $checks[] = diagnostics_check(
        'storage',
        'Writable storage folders',
        $notWritable === [],
        $notWritable === [] ? 'logs, uploads and cache are writable.' : 'Not writable: ' . implode(', ', $notWritable),
        'Create the storage subfolders and grant the Apache/PHP process write access.'
    );

    return $checks;
}
