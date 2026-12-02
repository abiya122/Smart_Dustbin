<?php
// POST /api/device-usb — lines the browser reads from the Arduino's USB port.
// Body: { kind: "status" | "detect" | "disconnect", classification, wet_capacity,
//         dry_capacity, green_led, yellow_led, _token }
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/device.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

$data = body();
if (!csrf_check($data['_token'] ?? null)) {
    json_response(['error' => 'Invalid session token. Please refresh the page.'], 403);
}

$kind = $data['kind'] ?? '';
if ($kind === 'cmd') {
    // A tab that does not hold the USB port asks the tab that does to send a command
    $cmd = strtoupper(trim((string)($data['cmd'] ?? '')));
    if (!in_array($cmd, ['TEST', 'CAL', 'SENSORS', 'PING', 'SWEEP', 'LEFT', 'RIGHT', 'OPEN WET', 'OPEN DRY', 'TILT WET', 'TILT DRY'], true)) {
        json_response(['error' => 'Unknown command.'], 422);
    }
    update_setting('pending_cmd', $cmd);
    json_response(['success' => true, 'queued' => $cmd]);
}
if ($kind === 'log') {
    // Keep the last 60 lines the Arduino printed (troubleshooting)
    $line = mb_substr(trim((string)($data['line'] ?? '')), 0, 200);
    if ($line !== '') {
        $log = json_decode(get_setting('usb_log', '[]'), true) ?: [];
        $log[] = date('H:i:s') . '  ' . $line;
        update_setting('usb_log', json_encode(array_slice($log, -60)));
    }
    json_response(['success' => true]);
}
if ($kind === 'disconnect') {
    device_disconnect();
    json_response(['success' => true]);
}
if (!in_array($kind, ['status', 'detect'], true)) {
    json_response(['error' => 'Unknown message.'], 422);
}
if ($kind === 'status') {
    $data['classification'] = '';
}

// Keep the latest raw sensor readings for troubleshooting (Settings / support)
foreach (['u1', 'w1', 'u1_empty', 'w1_dry'] as $k) {
    if (isset($data[$k]) && is_numeric($data[$k])) {
        update_setting('last_' . $k, (string)(int)$data[$k]);
    }
}

try {
    json_response(device_ingest($data));
} catch (InvalidArgumentException $e) {
    json_response(['error' => $e->getMessage()], 422);
}
