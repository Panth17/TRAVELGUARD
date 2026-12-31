<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once BASE_PATH . '/includes/disaster.php';

tg_require_admin();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = db();

/**
 * Calculate distance between two coordinates in kilometres.
 */
function tg_admin_disaster_distance(
    float $lat1,
    float $lon1,
    float $lat2,
    float $lon2
): float {
    $earthRadius = 6371.0;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) ** 2
       + cos(deg2rad($lat1))
       * cos(deg2rad($lat2))
       * sin($dLon / 2) ** 2;

    return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

/* GET: List events, destinations and provider status. */
if ($method === 'GET') {
    $rows = $pdo->query("
        SELECT e.*,
        GROUP_CONCAT(
            CONCAT(
                d.city, ', ', d.country,
                ' (', m.distance_km, ' km; ',
                m.relevance_status, ')'
            )
            ORDER BY d.city SEPARATOR '; '
        ) AS destinations
        FROM disaster_events e
        LEFT JOIN disaster_event_destinations m
            ON m.event_id = e.id
        LEFT JOIN destinations d
            ON d.id = m.destination_id
        GROUP BY e.id
        ORDER BY e.retrieved_at DESC
        LIMIT 500
    ")->fetchAll();

    $destinations = $pdo->query("
        SELECT id, city, country, latitude, longitude
        FROM destinations
        WHERE status = 'published'
        ORDER BY country, city
    ")->fetchAll();

    $sync = $pdo->query("
        SELECT *
        FROM disaster_sync_state
        ORDER BY provider_code
    ")->fetchAll();

    api_success([
        'events' => $rows,
        'destinations' => $destinations,
        'sync' => $sync
    ]);
}

/* Only GET and POST are supported. */
if ($method !== 'POST') {
    header('Allow: GET, POST');
    api_error('method_not_allowed', 'Method not allowed.', 405);
}

tg_require_csrf();
tg_rate_limit('disaster_admin_write', 40, 3600);

$in = tg_json_input();

$id = filter_var(
    $in['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    api_error('validation_error', 'Valid event ID is required.', 422);
}

$action = (string)($in['action'] ?? '');

/* Confirm that the event exists. */
$eventQuery = $pdo->prepare("
    SELECT id, event_title, latitude, longitude
    FROM disaster_events
    WHERE id = :id
    LIMIT 1
");

$eventQuery->execute([':id' => $id]);
$event = $eventQuery->fetch();

if (!$event) {
    api_error('event_not_found', 'Disaster event was not found.', 404);
}

/* Archive event. */
if ($action === 'archive') {
    $pdo->prepare("
        UPDATE disaster_events
        SET publication_status = 'archived'
        WHERE id = :id
    ")->execute([':id' => $id]);

    tg_audit(
        'disaster_event_archive',
        'disaster_event',
        $id,
        'Natural event archived'
    );

    api_success(['id' => $id, 'status' => 'archived']);
}

/* Verify event source. */
if ($action === 'verify') {
    $pdo->prepare("
        UPDATE disaster_events
        SET verification_status = 'verified'
        WHERE id = :id
    ")->execute([':id' => $id]);

    tg_audit(
        'disaster_event_verify',
        'disaster_event',
        $id,
        'Natural event source verified'
    );

    api_success(['id' => $id, 'status' => 'verified']);
}

/*
 * Associate an event with a published destination.
 *
 * New associations are always created as candidates.
 * They must be verified separately before publishing.
 */
if ($action === 'manual_associate') {
    $destinationId = filter_var(
        $in['destination_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$destinationId || $destinationId < 1) {
        api_error(
            'validation_error',
            'Valid destination ID is required.',
            422
        );
    }

    if (
        $event['latitude'] === null ||
        $event['longitude'] === null
    ) {
        api_error(
            'missing_event_coordinates',
            'This event has no coordinates. Geographic distance cannot be calculated.',
            422
        );
    }

    $destinationQuery = $pdo->prepare("
        SELECT id, city, country, latitude, longitude
        FROM destinations
        WHERE id = :id
          AND status = 'published'
        LIMIT 1
    ");

    $destinationQuery->execute([
        ':id' => $destinationId
    ]);

    $destination = $destinationQuery->fetch();

    if (!$destination) {
        api_error(
            'destination_not_found',
            'Published destination was not found.',
            404
        );
    }

    if (
        $destination['latitude'] === null ||
        $destination['longitude'] === null
    ) {
        api_error(
            'missing_destination_coordinates',
            'Destination coordinates are missing.',
            422
        );
    }

    $distance = tg_admin_disaster_distance(
        (float)$event['latitude'],
        (float)$event['longitude'],
        (float)$destination['latitude'],
        (float)$destination['longitude']
    );

    $insert = $pdo->prepare("
        INSERT IGNORE INTO disaster_event_destinations
            (event_id, destination_id, distance_km, relevance_status)
        VALUES
            (:event_id, :destination_id, :distance, 'candidate')
    ");

    $insert->execute([
        ':event_id' => $id,
        ':destination_id' => $destinationId,
        ':distance' => round($distance, 2)
    ]);

    $check = $pdo->prepare("
        SELECT relevance_status
        FROM disaster_event_destinations
        WHERE event_id = :event_id
          AND destination_id = :destination_id
    ");

    $check->execute([
        ':event_id' => $id,
        ':destination_id' => $destinationId
    ]);

    $association = $check->fetch();

    tg_audit(
        'disaster_event_manual_association',
        'disaster_event',
        $id,
        'Destination association reviewed for ' .
        $destination['city'] . ', ' .
        $destination['country'] .
        '; distance ' . round($distance, 2) . ' km'
    );

    api_success([
        'id' => $id,
        'destination_id' => $destinationId,
        'distance_km' => round($distance, 2),
        'relevance_status' => $association['relevance_status'],
        'warning' => $distance > 100
            ? 'Event is more than 100 km away. Carefully review geographic relevance.'
            : null,
        'message' => 'Destination association is available for administrator review.'
    ]);
}

/* Verify, reject or return an existing association to candidate. */
if ($action === 'associate') {
    $destinationId = filter_var(
        $in['destination_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $decision = (string)($in['relevance_status'] ?? 'candidate');

    if (
        !$destinationId ||
        !in_array($decision, ['verified', 'rejected', 'candidate'], true)
    ) {
        api_error(
            'validation_error',
            'Destination and valid relevance decision are required.',
            422
        );
    }

    $query = $pdo->prepare("
        UPDATE disaster_event_destinations
        SET relevance_status = :status
        WHERE event_id = :event
          AND destination_id = :destination
    ");

    $query->execute([
        ':status' => $decision,
        ':event' => $id,
        ':destination' => $destinationId
    ]);

    $check = $pdo->prepare("
        SELECT COUNT(*)
        FROM disaster_event_destinations
        WHERE event_id = :event
          AND destination_id = :destination
    ");

    $check->execute([
        ':event' => $id,
        ':destination' => $destinationId
    ]);

    if ((int)$check->fetchColumn() < 1) {
        api_error(
            'association_not_found',
            'Destination association was not found.',
            404
        );
    }

    tg_audit(
        'disaster_event_association',
        'disaster_event',
        $id,
        'Destination relevance set to ' . $decision
    );

    api_success([
        'id' => $id,
        'destination_id' => $destinationId,
        'relevance_status' => $decision
    ]);
}

/* Publish only after geographic association verification. */
if ($action === 'publish') {
    $query = $pdo->prepare("
        SELECT COUNT(*)
        FROM disaster_event_destinations
        WHERE event_id = :id
          AND relevance_status = 'verified'
    ");

    $query->execute([':id' => $id]);

    if ((int)$query->fetchColumn() < 1) {
        api_error(
            'review_required',
            'Verify at least one destination association before publishing.',
            422
        );
    }

    $pdo->prepare("
        UPDATE disaster_events
        SET verification_status = 'verified',
            publication_status = 'published'
        WHERE id = :id
    ")->execute([':id' => $id]);

    tg_audit(
        'disaster_event_publish',
        'disaster_event',
        $id,
        'Natural event published after geographic review'
    );

    api_success([
        'id' => $id,
        'status' => 'published'
    ]);
}

api_error(
    'invalid_action',
    'Unsupported disaster action.',
    400
);
