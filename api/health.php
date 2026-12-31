<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/diagnostics.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    json_response(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}

$checks      = run_diagnostics();
$allOk       = diagnostics_all_ok($checks);
$showDetails = APP_ENV === 'local' && is_local_request();

// Public callers only get id / label / ok. Detail and hints are local-only.
$payloadChecks = array_map(
    static function (array $check) use ($showDetails): array {
        $out = ['id' => $check['id'], 'label' => $check['label'], 'ok' => $check['ok']];
        if ($showDetails) {
            $out['detail'] = $check['detail'];
            $out['hint']   = $check['hint'];
        }
        return $out;
    },
    $checks
);

$response = [
    'status'    => $allOk ? 'ok' : 'degraded',
    'app'       => APP_NAME,
    'version'   => APP_VERSION,
    'timestamp' => gmdate('c'),
    'checks'    => $payloadChecks,
];

if ($showDetails) {
    $response['environment'] = APP_ENV;
}

json_response($response, $allOk ? 200 : 503);