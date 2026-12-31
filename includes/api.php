<?php
declare(strict_types=1);

/** Request-scoped opaque identifier for correlating a client response with logs. */
function api_request_id(): string
{
    static $id = null;
    if ($id === null) {
        try {
            $id = bin2hex(random_bytes(12));
        } catch (Throwable $e) {
            $id = str_replace('.', '', uniqid('tg', true));
        }
    }
    return $id;
}

/** Send JSON with the application's common response headers. Does not exit. */
function api_send_json(array $payload, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        header('X-Request-ID: ' . api_request_id());
    }

    try {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        if (!headers_sent()) {
            http_response_code(500);
        }
        $json = '{"status":"error","message":"The response could not be encoded."}';
    }

    echo $json;
}

/** Standard success envelope for new API endpoints. */
function api_success(array $data = [], int $status = 200, array $meta = []): void
{
    api_send_json([
        'status' => 'success',
        'data' => $data,
        'meta' => array_merge(['request_id' => api_request_id()], $meta),
    ], $status);
    exit;
}

/** Standard error envelope for new API endpoints. Never pass internal exception text here. */
function api_error(string $code, string $message, int $status = 400, array $details = []): void
{
    $error = ['code' => $code, 'message' => $message];
    if ($details !== []) {
        $error['details'] = $details;
    }
    api_send_json([
        'status' => 'error',
        'error' => $error,
        'meta' => ['request_id' => api_request_id()],
    ], $status);
    exit;
}
