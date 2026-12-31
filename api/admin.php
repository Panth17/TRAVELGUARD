<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

tg_require_admin();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'POST') {
    tg_method('POST');
    tg_require_csrf();

    $data = tg_json_input();
    $action = (string)($data['action'] ?? '');
    $id = filter_var($data['user_id'] ?? null, FILTER_VALIDATE_INT);

    if (!$id) {
        api_error('invalid_user', 'A valid user ID is required.', 422);
    }

    if ($action === 'set_user_status') {
        $status = validate_enum(
            $data['account_status'] ?? null,
            ['active', 'suspended', 'deleted'],
            'Account status'
        );

        if (!$status['valid']) {
            api_error('invalid_status', 'Unsupported account status.', 422);
        }

        if ((int)$admin['id'] === $id) {
            api_error('self_change_denied', 'You cannot change your own account status.', 409);
        }

        db()->prepare(
            'UPDATE users SET account_status = :status WHERE id = :id'
        )->execute([
            ':status' => $status['value'],
            ':id' => $id
        ]);

        tg_audit('user.status', 'user', $id, 'Account status changed');
        api_success(['updated' => true]);
    }

    if ($action === 'set_user_role') {
        $role = validate_enum(
            $data['role'] ?? null,
            ['user', 'admin'],
            'Role'
        );

        if (!$role['valid']) {
            api_error('invalid_role', 'Unsupported role.', 422);
        }

        if ((int)$admin['id'] === $id) {
            api_error('self_change_denied', 'You cannot change your own role.', 409);
        }

        db()->prepare(
            'UPDATE users SET role = :role WHERE id = :id'
        )->execute([
            ':role' => $role['value'],
            ':id' => $id
        ]);

        tg_audit('user.role', 'user', $id, 'Account role changed');
        api_success(['updated' => true]);
    }

    api_error('unknown_action', 'Unsupported admin action.', 400);
}

if ($method !== 'GET') {
    api_error('method_not_allowed', 'Method not allowed.', 405);
}

$pdo = db();

$stats = [];

foreach (['users', 'destinations', 'risk_assessments', 'alerts', 'reports'] as $table) {
    $stats[$table] = (int)$pdo->query(
        "SELECT COUNT(*) FROM `$table`"
    )->fetchColumn();
}

$destinations = $pdo->query(
    'SELECT id,slug,city,country,status,is_featured,created_at
     FROM destinations
     ORDER BY created_at DESC LIMIT 300'
)->fetchAll();

$users = $pdo->query(
    'SELECT u.id,u.email,u.role,u.account_status,u.created_at,
            u.last_login_at,p.display_name
     FROM users u
     LEFT JOIN user_profiles p ON p.user_id = u.id
     ORDER BY u.created_at DESC LIMIT 200'
)->fetchAll();

$recent = $pdo->query(
    'SELECT id,actor_user_id,action_code,entity_type,entity_id,summary,created_at
     FROM admin_logs
     ORDER BY created_at DESC LIMIT 50'
)->fetchAll();

/* Existing provider registry. */
$sources = $pdo->query(
    'SELECT s.id,s.code,s.name,s.is_active,
            MAX(l.retrieved_at) AS last_retrieved,
            MAX(l.result_status) AS last_status
     FROM data_sources s
     LEFT JOIN data_source_logs l ON l.data_source_id = s.id
     GROUP BY s.id
     ORDER BY s.name'
)->fetchAll();

/* Add disaster provider sync information. */
$disasterSources = $pdo->query(
    'SELECT provider_code,last_attempt_at,last_success_at,
            last_error_code,last_error_summary,
            records_seen,records_imported
     FROM disaster_sync_state
     ORDER BY provider_code'
)->fetchAll();

$disasterNames = [
    'usgs' => 'USGS Earthquake Catalog',
    'eonet' => 'NASA EONET'
];

foreach ($disasterSources as $provider) {
    $code = (string)$provider['provider_code'];

    $sources[] = [
        'id' => 'disaster_' . $code,
        'code' => $code,
        'name' => $disasterNames[$code] ?? strtoupper($code),
        'is_active' => true,
        'last_retrieved' => $provider['last_success_at'],
        'last_status' => $provider['last_error_summary']
            ? 'Error: ' . $provider['last_error_summary']
            : (
                $provider['last_success_at']
                    ? 'Success · ' . (int)$provider['records_imported']
                      . ' imported / ' . (int)$provider['records_seen']
                      . ' seen'
                    : 'Never · No records'
            ),
        'records_seen' => (int)$provider['records_seen'],
        'records_imported' => (int)$provider['records_imported'],
        'last_attempt_at' => $provider['last_attempt_at']
    ];
}

api_success([
    'statistics' => $stats,
    'users' => $users,
    'destinations' => $destinations,
    'recent_admin_activity' => $recent,
    'data_sources' => $sources
]);
