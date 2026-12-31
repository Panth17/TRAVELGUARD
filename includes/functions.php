<?php
declare(strict_types=1);

/** Escape for HTML output (XSS protection). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an app-relative URL, e.g. url('api/health.php') => /TRAVELGUARD/api/health.php */
function url(string $path = ''): string
{
    return APP_BASE_PATH . '/' . ltrim($path, '/');
}

/** URL for a file under /assets with filemtime cache-busting. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = BASE_PATH . '/assets/' . $path;
    $v    = is_file($file) ? (string) filemtime($file) : APP_VERSION;

    return url('assets/' . $path) . '?v=' . $v;
}

/** True only for requests coming from this machine (REMOTE_ADDR; headers are never trusted). */
function is_local_request(): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return $ip === '127.0.0.1' || $ip === '::1';
}

/** Redact credential-like values from structured log context recursively. */
function app_log_redact_context(array $context): array
{
    $safe = [];
    foreach ($context as $key => $value) {
        $name = (string) $key;
        if (preg_match('/password|passwd|secret|token|authorization|cookie|api[_-]?key|db_pass/i', $name) === 1) {
            $safe[$name] = '[redacted]';
        } elseif (is_array($value)) {
            $safe[$name] = app_log_redact_context($value);
        } elseif (is_string($value)) {
            $safe[$name] = substr(str_replace(["\r", "\n", "\0"], ' ', $value), 0, 1000);
        } elseif (is_scalar($value) || $value === null) {
            $safe[$name] = $value;
        } else {
            $safe[$name] = '[' . get_debug_type($value) . ']';
        }
    }
    return $safe;
}

/** Append a line to storage/logs/app.log. Never throws. */
function app_log(string $level, string $message, array $context = []): void
{
    $dir = BASE_PATH . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $message = str_replace(["\r", "\n"], ' ', $message);
    $safeContext = app_log_redact_context($context);
    $extra   = $safeContext
        ? ' ' . json_encode($safeContext, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR)
        : '';

    @file_put_contents(
        $dir . '/app.log',
        sprintf("[%s UTC] %s: %s%s\n", gmdate('Y-m-d H:i:s'), strtoupper($level), $message, $extra),
        FILE_APPEND | LOCK_EX
    );
}

/** Send a JSON response and stop. Existing response bodies remain backward-compatible. */
function json_response(array $data, int $status = 200): void
{
    api_send_json($data, $status);
    exit;
}

/** Generic, information-free error page (JSON for /api/ requests). */
function render_error_page(int $status = 500): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Cache-Control: no-store');
    }

    if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
        json_response(['status' => 'error', 'message' => 'An unexpected error occurred.'], $status);
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>Something went wrong | TRAVELGUARD</title></head>'
        . '<body style="margin:0;min-height:100vh;display:grid;place-items:center;background:#080D1B;color:#F8FAFC;font-family:system-ui,Segoe UI,Arial,sans-serif;text-align:center;padding:1.5rem">'
        . '<main><h1 style="margin:0 0 .5rem;font-size:1.8rem">Something went wrong</h1>'
        . '<p style="margin:0 0 1.25rem;color:#94A3B8">We hit an unexpected problem. Please try again in a moment.</p>'
        . '<a href="' . e(url()) . '" style="color:#22D3EE">Back to home</a></main></body></html>';
    exit;
}