<?php
// GET /api/settings — device / system information.
require_once __DIR__ . '/../includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

$status = device_status();

json_response([
    'system' => [
        'online'        => $status['online'],
        'connected'     => $status['online'] && $status['communication_status'] === 'connected',
        'last_seen_ago' => $status['last_seen_ago'],
        'version'       => APP_VERSION,
    ],
    'user' => ['id' => $_SESSION['user_id'], 'username' => $_SESSION['username'], 'role' => $_SESSION['role']],
]);
