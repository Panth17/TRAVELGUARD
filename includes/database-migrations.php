<?php
declare(strict_types=1);

/** Return sorted, validated SQL migration files. */
function migration_files(?string $directory = null): array
{
    $directory = $directory ?? (BASE_PATH . '/database/migrations');
    if (!is_dir($directory) || !is_readable($directory)) {
        throw new RuntimeException('Migration directory is missing or unreadable.');
    }

    $paths = glob(rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.sql') ?: [];
    sort($paths, SORT_STRING);

    $files = [];
    foreach ($paths as $path) {
        $name = basename($path);
        if (preg_match('/^[0-9]{3}_[a-z0-9_]+\.sql$/D', $name) !== 1 || !is_file($path) || !is_readable($path)) {
            throw new RuntimeException('A migration file has an invalid name or cannot be read.');
        }
        $files[] = ['name' => substr($name, 0, -4), 'path' => $path];
    }

    return $files;
}

/**
 * Split ordinary MySQL DDL/DML scripts into statements without breaking
 * semicolons inside quoted strings, identifiers or SQL comments.
 */
function split_sql_statements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $quote = null;
    $lineComment = false;
    $blockComment = false;
    $length = strlen($sql);

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';

        if ($lineComment) {
            $buffer .= $char;
            if ($char === "\n") {
                $lineComment = false;
            }
            continue;
        }

        if ($blockComment) {
            $buffer .= $char;
            if ($char === '*' && $next === '/') {
                $buffer .= '/';
                $i++;
                $blockComment = false;
            }
            continue;
        }

        if ($quote !== null) {
            $buffer .= $char;
            if ($char === '\\' && $quote !== '`' && $i + 1 < $length) {
                $buffer .= $sql[++$i];
                continue;
            }
            if ($char === $quote) {
                if ($next === $quote) {
                    $buffer .= $sql[++$i];
                } else {
                    $quote = null;
                }
            }
            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $buffer .= $char;
            continue;
        }
        if ($char === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) {
            $lineComment = true;
            $buffer .= '--';
            $i++;
            continue;
        }
        if ($char === '#') {
            $lineComment = true;
            $buffer .= $char;
            continue;
        }
        if ($char === '/' && $next === '*') {
            $blockComment = true;
            $buffer .= '/*';
            $i++;
            continue;
        }
        if ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '' && preg_match('/\b(?:CREATE|ALTER|DROP|INSERT|UPDATE|DELETE|REPLACE|SET|USE|GRANT|REVOKE)\b/i', preg_replace('/--[^\r\n]*|#[^\r\n]*|\/\*.*?\*\//s', '', $statement) ?? '') === 1) {
                $statements[] = $statement;
            }
            $buffer = '';
            continue;
        }
        $buffer .= $char;
    }

    if ($quote !== null || $blockComment) {
        throw new RuntimeException('A migration contains an unterminated SQL quote or block comment.');
    }

    $statement = trim($buffer);
    if ($statement !== '' && preg_match('/\b(?:CREATE|ALTER|DROP|INSERT|UPDATE|DELETE|REPLACE|SET|USE|GRANT|REVOKE)\b/i', preg_replace('/--[^\r\n]*|#[^\r\n]*|\/\*.*?\*\//s', '', $statement) ?? '') === 1) {
        $statements[] = $statement;
    }

    return $statements;
}

/** Apply unapplied migrations under a MySQL advisory lock. */
function apply_database_migrations(PDO $pdo, ?string $directory = null): array
{
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
        throw new RuntimeException('The migration runner requires the PDO MySQL driver.');
    }

    if (!db_table_exists('schema_migrations', $pdo)) {
        throw new RuntimeException('Migration tracking is missing. Import database/schema.sql first.');
    }

    $lockName = 'travelguard_schema_migrations';
    $lock = $pdo->prepare('SELECT GET_LOCK(:lock_name, 10)');
    $lock->execute([':lock_name' => $lockName]);
    if ((int) $lock->fetchColumn() !== 1) {
        throw new RuntimeException('Could not obtain the database migration lock. Try again.');
    }

    $appliedNow = [];
    try {
        $files = migration_files($directory);
        $existing = $pdo->query('SELECT `migration` FROM `schema_migrations`')->fetchAll(PDO::FETCH_COLUMN);
        $applied = array_fill_keys(array_map('strval', $existing), true);

        foreach ($files as $file) {
            if (isset($applied[$file['name']])) {
                continue;
            }

            $sql = file_get_contents($file['path']);
            if ($sql === false || trim($sql) === '') {
                throw new RuntimeException('A migration file is empty or unreadable.');
            }

            $description = $file['name'];
            if (preg_match('/^\s*--\s*Description:\s*(.+)$/mi', $sql, $match) === 1) {
                $description = trim($match[1]);
            }

            $statements = split_sql_statements($sql);
            if ($statements === []) {
                throw new RuntimeException('A migration contains no executable SQL statements.');
            }

            // MySQL/MariaDB DDL implicitly commits; all DDL is idempotent so an
            // interrupted migration can safely be rerun before it is recorded.
            foreach ($statements as $statement) {
                $pdo->exec($statement);
            }

            $record = $pdo->prepare(
                'INSERT INTO `schema_migrations` (`migration`,`description`) VALUES (:migration,:description)'
            );
            $record->execute([
                ':migration' => $file['name'],
                ':description' => substr($description, 0, 255),
            ]);
            $applied[$file['name']] = true;
            $appliedNow[] = $file['name'];
        }
    } finally {
        $release = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)');
        $release->execute([':lock_name' => $lockName]);
    }

    return ['applied' => $appliedNow, 'count' => count($appliedNow)];
}
