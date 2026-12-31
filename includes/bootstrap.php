<?php
declare(strict_types=1);

if (PHP_VERSION_ID < 80000) {
    http_response_code(500);
    exit('TRAVELGUARD requires PHP 8.0 or newer.');
}

// Load once per request.
if (defined('BASE_PATH')) {
    return;
}

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/config/env.php';
Env::load(BASE_PATH . '/.env');

require_once BASE_PATH . '/config/app.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/api.php';
require_once BASE_PATH . '/includes/validation.php';
require_once BASE_PATH . '/includes/security.php';
require_once BASE_PATH . '/config/database.php';

// ---- Runtime hardening: never display errors, always log them -------------
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

date_default_timezone_set(APP_TIMEZONE);
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}
if (!headers_sent()) {
    header_remove('X-Powered-By');
}

// Uncaught exceptions: log details, show a generic page.
set_exception_handler(static function (Throwable $e): void {
    app_log('critical', 'Uncaught exception', [
        'exception' => get_class($e),
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
    ]);
    render_error_page($e instanceof DatabaseException ? 503 : 500);
});

// Fatal errors (they bypass exception handlers).
register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        app_log('critical', 'Fatal PHP error', [
            'file' => basename($error['file']),
            'line' => $error['line'],
            'type' => $error['type'],
        ]);
        if (!headers_sent()) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            render_error_page(500);
        }
    }
});