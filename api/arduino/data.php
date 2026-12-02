<?php
// GET/POST /api/arduino/data — HTTP entry point for a WiFi module (ESP8266 / NodeMCU).
// The USB cable path goes through api/device-usb.php instead.
//
// Payload (query string, form post or JSON):
//   key             : device key (must match DEVICE_KEY)
//   classification  : "WET" | "DRY"  — leave empty for a status update
//   wet_capacity    : optional wet bin fill (0 - 100) from U2
//   dry_capacity    : optional dry bin fill (0 - 100) from U3
//   green_led       : "on" | "off"
//   yellow_led      : "on" | "off"
//
// Hardware can't keep session cookies, so it authenticates with a shared key.
require_once __DIR__ . '/../../includes/device.php';

define('DEVICE_KEY', 'SMARTDUSTBIN2026'); // must match the device

$data = body();

$key = trim((string)($data['key'] ?? $_POST['key'] ?? ''));
if (!hash_equals(DEVICE_KEY, $key)) {
    json_response(['error' => 'Unauthorized'], 401);
}

try {
    json_response(device_ingest($data));
} catch (InvalidArgumentException $e) {
    json_response(['error' => $e->getMessage()], 422);
}
