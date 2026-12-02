<?php
// GET /api/dashboard — live monitoring data.
require_once __DIR__ . '/../includes/auth.php';

$pdo    = db();
$status = device_status();

// Latest detection
$latest = $pdo->query(
    "SELECT id, classification,
            TIMESTAMPDIFF(SECOND, TIMESTAMP(date, time), NOW()) AS seconds_ago
     FROM waste_records
     ORDER BY created_at DESC, id DESC
     LIMIT 1"
)->fetch();

// Today's detections
$todayStats = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(classification = 'WET') AS wet,
            SUM(classification = 'DRY') AS dry
     FROM waste_records WHERE date = CURDATE()"
)->fetch();

// Detections newer than the last one the browser has seen (drives the live animation)
$new = [];
if (isset($_GET['since']) && is_numeric($_GET['since'])) {
    $stmt = $pdo->prepare(
        "SELECT id, classification
         FROM waste_records WHERE id > ? ORDER BY id ASC LIMIT 5"
    );
    $stmt->execute([(int)$_GET['since']]);
    $new = array_map(fn($r) => ['id' => (int)$r['id'], 'classification' => $r['classification']], $stmt->fetchAll());
}

$unreadAlerts = (int)$pdo->query("SELECT COUNT(*) AS c FROM alerts WHERE status = 'unread'")->fetch()['c'];
$recent = array_map(fn($r) => [
    'id' => (int)$r['id'], 'classification' => $r['classification'],
    'ago' => ago((int)$r['seconds_ago']),
], $pdo->query(
    "SELECT id, classification, TIMESTAMPDIFF(SECOND, TIMESTAMP(date, time), NOW()) AS seconds_ago
     FROM waste_records ORDER BY id DESC LIMIT 6"
)->fetchAll());

$latestAlert  = $pdo->query("SELECT id, type, message FROM alerts ORDER BY id DESC LIMIT 1")->fetch();

$level = fn($v) => $v === null ? null : (float)$v;

// Queued command for the Arduino (troubleshooting). Only the tab that holds the
// USB port asks for it (?usb=1), and it is handed out once.
$command = '';
if (!empty($_GET['usb'])) {
    $command = get_setting('pending_cmd', '');
    if ($command !== '') update_setting('pending_cmd', '');
}

// PC USB bridge (hardware/bridge): when it is running the browser leaves the USB
// port to it, and the live readings / servo moves / log come from here instead.
$bridge = (time() - (int)get_setting('bridge_seen', '0')) <= 8;

json_response([
    'command' => $command,
    'bridge'  => $bridge,
    'sensors' => $bridge ? [
        'd' => (int)get_setting('last_u1', '0'),  'w' => (int)get_setting('last_w1', '0'),
        'e' => (int)get_setting('last_u1_empty', '0'), 'z' => (int)get_setting('last_w1_dry', '0'),
    ] : null,
    'servo_event' => get_setting('servo_event', '0:'),
    'log' => (!empty($_GET['log']) && $bridge) ? (json_decode(get_setting('usb_log', '[]'), true) ?: []) : null,
    'system' => [
        'online'        => $status['online'],
        'connected'     => $status['online'] && $status['communication_status'] === 'connected',
        'last_seen_ago' => $status['last_seen_ago'],
        'green_led'     => $status['online'] ? $status['green_led'] : 'off',
        'yellow_led'    => $status['online'] ? $status['yellow_led'] : 'off',
    ],
    'latest' => $latest ? [
        'id'             => (int)$latest['id'],
        'classification' => $latest['classification'],
        'ago'            => ago($latest['seconds_ago'] === null ? null : (int)$latest['seconds_ago']),
    ] : null,
    'today' => [
        'total' => (int)($todayStats['total'] ?? 0),
        'wet'   => (int)($todayStats['wet'] ?? 0),
        'dry'   => (int)($todayStats['dry'] ?? 0),
    ],
    'bins' => [
        'wet' => bin_state($level($status['wet_capacity'])),
        'dry' => bin_state($level($status['dry_capacity'])),
    ],
    'recent'        => $recent,
    'new'           => $new,
    'latest_alert'  => $latestAlert ? ['id' => (int)$latestAlert['id'], 'type' => $latestAlert['type'], 'message' => $latestAlert['message']] : null,
    'unread_alerts' => $unreadAlerts,
]);
