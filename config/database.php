<?php
declare(strict_types=1);

/**
 * Carries a MySQL driver error code but never a raw driver message,
 * so it is safe to bubble up to the generic error handler.
 */
final class DatabaseException extends RuntimeException
{
    private int $driverCode;

    public function __construct(string $message, int $driverCode = 0)
    {
        parent::__construct($message);
        $this->driverCode = $driverCode;
    }

    public function getDriverCode(): int
    {
        return $this->driverCode;
    }
}

function db_config(): array
{
    $user = env('DB_USER');
    if ($user === null || trim($user) === '') {
        throw new DatabaseException('Database user is not configured.');
    }

    $host = (string) env('DB_HOST', '127.0.0.1');
    $port = filter_var(env('DB_PORT', '3306'), FILTER_VALIDATE_INT);
    $name = (string) env('DB_NAME', 'travelguard');

    // These values are interpolated into a PDO DSN, so constrain them before use.
    if (preg_match('/^[A-Za-z0-9][A-Za-z0-9.-]{0,252}$/D', $host) !== 1) {
        throw new DatabaseException('Database host configuration is invalid.');
    }
    if ($port === false || $port < 1 || $port > 65535) {
        throw new DatabaseException('Database port configuration is invalid.');
    }
    if (preg_match('/^[A-Za-z0-9_]{1,64}$/D', $name) !== 1) {
        throw new DatabaseException('Database name configuration is invalid.');
    }

    return [
        'host'    => $host,
        'port'    => $port,
        'name'    => $name,
        'user'    => $user,
        'pass'    => (string) env('DB_PASS', ''),
        'charset' => 'utf8mb4',
    ];
}

function db_options(): array
{
    return [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements
    ];
}

/**
 * Shared PDO connection (lazy, one per request).
 * @throws DatabaseException with a generic message; details go to the log only.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c   = db_config();
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);

    try {
        $connection = new PDO($dsn, $c['user'], $c['pass'], db_options());
        $connection->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
        $connection->exec("SET time_zone = '+00:00'"); // store timestamps in UTC
    } catch (PDOException $e) {
        $code = (int) $e->getCode();
        app_log('error', 'Database connection failed', ['code' => $code, 'exception' => get_class($e)]);
        throw new DatabaseException('Database connection unavailable.', $code);
    }

    $pdo = $connection;
    return $pdo;
}

/**
 * Non-throwing, staged connectivity check used by diagnostics and the health endpoint.
 */
function db_health(): array
{
    $result = [
        'server'          => false,
        'database_exists' => false,
        'connected'       => false,
        'version'         => null,
        'latency_ms'      => null,
        'error_code'      => 0,
    ];

    // Stage 1: can we reach the MySQL server and does the database exist?
    try {
        $c      = db_config();
        $server = new PDO(
            sprintf('mysql:host=%s;port=%d;charset=%s', $c['host'], $c['port'], $c['charset']),
            $c['user'],
            $c['pass'],
            db_options()
        );
        $result['server'] = true;

        $stmt = $server->prepare('SELECT 1 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = :name LIMIT 1');
        $stmt->execute([':name' => $c['name']]);
        $result['database_exists'] = $stmt->fetchColumn() !== false;
        $server = null;
    } catch (Throwable $e) {
        $result['error_code'] = $e instanceof PDOException ? (int) $e->getCode() : 0;
        app_log('error', 'Database server check failed', ['code' => $result['error_code'], 'exception' => get_class($e)]);
        return $result;
    }

    if (!$result['database_exists']) {
        $result['error_code'] = 1049; // "Unknown database"
        return $result;
    }

    // Stage 2: connect to the database itself and run a test query.
    try {
        $start   = microtime(true);
        $pdo     = db();
        $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();

        $result['latency_ms'] = round((microtime(true) - $start) * 1000, 1);
        $result['version']    = $version;
        $result['connected']  = true;
    } catch (Throwable $e) {
        $result['error_code'] = $e instanceof DatabaseException ? $e->getDriverCode() : 0;
        app_log('error', 'Database test query failed', ['code' => $result['error_code'], 'exception' => get_class($e)]);
    }

    return $result;
}
/** Execute related database work atomically and roll back on every throwable. */
function db_transaction(callable $callback, ?PDO $connection = null): mixed
{
    $pdo = $connection ?? db();
    if ($pdo->inTransaction()) {
        throw new LogicException('Nested transactions are not supported by db_transaction().');
    }

    $pdo->beginTransaction();
    try {
        $result = $callback($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Check a table name without interpolating untrusted identifiers into SQL. */
function db_table_exists(string $table, ?PDO $connection = null): bool
{
    if (preg_match('/^[A-Za-z0-9_]{1,64}$/D', $table) !== 1) {
        throw new InvalidArgumentException('Invalid database table identifier.');
    }
    $pdo = $connection ?? db();
    $statement = $pdo->prepare(
        'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table LIMIT 1'
    );
    $statement->execute([':table' => $table]);
    return $statement->fetchColumn() !== false;
}
