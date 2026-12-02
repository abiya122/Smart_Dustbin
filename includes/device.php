<?php
// Shared device ingestion — used by the USB bridge (api/device-usb.php)
// and the HTTP endpoint for WiFi modules (api/arduino/data.php).
require_once __DIR__ . '/functions.php';

/**
 * Save one message from the bin.
 *   classification : "WET" | "DRY" for a sorted item, "" for a status update
 *   wet_capacity / dry_capacity : 0..100 fill from U2 / U3 (missing or < 0 = no reading)
 *   green_led / yellow_led : "on" | "off"
 */
function device_ingest(array $data): array
{
    $classification = strtoupper(trim((string)($data['classification'] ?? '')));
    if ($classification !== '' && !in_array($classification, ['WET', 'DRY'], true)) {
        throw new InvalidArgumentException('classification must be WET, DRY or empty');
    }
    $isDetection = $classification !== '';

    $capacity = function (string $field) use ($data): ?float {
        $v = $data[$field] ?? null;
        if ($v === null || $v === '' || !is_numeric($v) || (float)$v < 0) {
            return null;
        }
        return min(100, round((float)$v, 1));
    };
    $wetCap    = $capacity('wet_capacity');
    $dryCap    = $capacity('dry_capacity');
    $greenLed  = ($data['green_led'] ?? '') === 'on' ? 'on' : 'off';
    $yellowLed = ($data['yellow_led'] ?? '') === 'on' ? 'on' : 'off';

    $pdo       = db();
    $before    = device_status();
    $level     = fn($v) => $v === null ? null : (float)$v;
    $prevState = ['Wet' => bin_state($level($before['wet_capacity'])), 'Dry' => bin_state($level($before['dry_capacity']))];

    // 1. Save the sorted item (status updates only refresh the live status)
    $recordId = null;
    if ($isDetection) {
        $pdo->prepare(
            "INSERT INTO waste_records (classification, wet_capacity, dry_capacity, date, time)
             VALUES (?, ?, ?, CURDATE(), CURTIME())"
        )->execute([$classification, $wetCap, $dryCap]);
        $recordId = (int)$pdo->lastInsertId();
    }

    // 2. Live status
    $pdo->prepare(
        "UPDATE system_status SET
            arduino_status = 'online',
            communication_status = 'connected',
            wet_capacity = COALESCE(?, wet_capacity),
            dry_capacity = COALESCE(?, dry_capacity),
            current_classification = COALESCE(?, current_classification),
            green_led = ?,
            yellow_led = ?,
            last_updated = NOW(),
            status_count = status_count + 1
         WHERE id = 1"
    )->execute([$wetCap, $dryCap, $isDetection ? $classification : null, $greenLed, $yellowLed]);

    // 3. Alerts — only when a bin changes state (online/offline is shown in the
    //    status pill, so plugging the cable in and out does not flood the bell)
    $alerts = [];
    foreach (['Wet' => $wetCap, 'Dry' => $dryCap] as $bin => $lvl) {
        if ($lvl === null) continue;
        $prev = $prevState[$bin];
        $now  = bin_state($lvl);
        if ($now === $prev) continue;
        if ($now === 'full') {
            $alerts[] = ['critical', "$bin bin is full. Please empty it."];
        } elseif ($now === 'almost' && $prev !== 'full') {
            $alerts[] = ['warning', "$bin bin is almost full."];
        } elseif ($now === 'ok' && in_array($prev, ['almost', 'full'], true)) {
            $alerts[] = ['info', "$bin bin was emptied."];
        }
    }
    foreach ($alerts as [$type, $message]) {
        $pdo->prepare("INSERT INTO alerts (type, message) VALUES (?, ?)")->execute([$type, $message]);
    }

    return [
        'success'        => true,
        'type'           => $isDetection ? 'detection' : 'status',
        'record_id'      => $recordId,
        'alerts_created' => count($alerts),
    ];
}

// The USB cable was unplugged: show the bin offline right away.
function device_disconnect(): void
{
    $pdo = db();
    if (!device_status()['online']) {
        return;
    }
    $pdo->exec("UPDATE system_status SET arduino_status = 'offline', communication_status = 'disconnected',
                green_led = 'off', yellow_led = 'off' WHERE id = 1");
}
