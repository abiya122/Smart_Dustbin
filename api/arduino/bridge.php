<?php
// POST /api/arduino/bridge — the PC USB bridge (hardware/bridge/smart_dustbin_bridge.ps1).
// It reads the Arduino over USB and forwards every line here, so the dashboard
// works without the browser having to open the USB port.
//
// Body (JSON): { key, line }          one line printed by the Arduino
//              { key, idle: true }     nothing new (asks for a queued command)
//              { key, disconnect: true } the Arduino was unplugged
// Response:    { success, command }    command = text to send to the Arduino ("" = none)
require_once __DIR__ . '/../../includes/device.php';

define('DEVICE_KEY', 'SMARTDUSTBIN2026'); // must match the bridge

$data = body();
if (!hash_equals(DEVICE_KEY, trim((string)($data['key'] ?? '')))) {
    json_response(['error' => 'Unauthorized'], 401);
}

update_setting('bridge_seen', (string)time());

if (!empty($data['disconnect'])) {
    device_disconnect();
    json_response(['success' => true, 'command' => '']);
}

$line = trim((string)($data['line'] ?? ''));

if ($line !== '' && $line[0] === '{') {
    // JSON status / detection from the Arduino
    $m = json_decode($line, true);
    if (is_array($m) && in_array($m['t'] ?? '', ['status', 'detect'], true)) {
        foreach (['d' => 'u1', 'w' => 'w1', 'e' => 'u1_empty', 'z' => 'w1_dry'] as $src => $dst) {
            if (isset($m[$src]) && is_numeric($m[$src])) update_setting('last_' . $dst, (string)(int)$m[$src]);
        }
        try {
            device_ingest([
                'classification' => $m['t'] === 'detect' ? ($m['c'] ?? '') : '',
                'green_led'      => !empty($m['g']) ? 'on' : 'off',
                'yellow_led'     => !empty($m['y']) ? 'on' : 'off',
            ]);
        } catch (InvalidArgumentException $e) {
            // ignore malformed lines
        }
    }
} elseif ($line !== '') {
    // Human-readable "# ..." line: keep it for the Settings log
    $log = json_decode(get_setting('usb_log', '[]'), true) ?: [];
    $log[] = date('H:i:s') . '  ' . mb_substr($line, 0, 200);
    update_setting('usb_log', json_encode(array_slice($log, -60)));

    // Servo movements: let the dashboard move the flap at the same moment
    $side = null;
    if (preg_match('/Item detected by U1.*-> (WET|DRY)/', $line, $mm)) $side = strtolower($mm[1]);
    elseif (strpos($line, 'Servo tilts LEFT') !== false)  $side = 'wet';
    elseif (strpos($line, 'Servo tilts RIGHT') !== false) $side = 'dry';
    if ($side) {
        $seq = (int)explode(':', get_setting('servo_event', '0:'))[0] + 1;
        update_setting('servo_event', $seq . ':' . $side);
    }
}

// Hand over a queued command (Tilt / self-test buttons on the website)
$command = get_setting('pending_cmd', '');
if ($command !== '') update_setting('pending_cmd', '');

json_response(['success' => true, 'command' => $command]);
