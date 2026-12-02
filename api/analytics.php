<?php
// GET /api/analytics?range=today|week|month — statistics & charts.
require_once __DIR__ . '/../includes/auth.php';

$pdo = db();
$range = $_GET['range'] ?? 'today';
if (!in_array($range, ['today', 'week', 'month'], true)) {
    $range = 'today';
}

$days  = ['today' => 1, 'week' => 7, 'month' => 30][$range];
$where = $range === 'today' ? 'date = CURDATE()' : 'date >= DATE_SUB(CURDATE(), INTERVAL ' . ($days - 1) . ' DAY)';

// Totals
$totals = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(classification = 'WET') AS wet,
            SUM(classification = 'DRY') AS dry
     FROM waste_records WHERE $where"
)->fetch();
$wet = (int)($totals['wet'] ?? 0);
$dry = (int)($totals['dry'] ?? 0);

// Trend: per hour for today, per day otherwise (empty buckets filled with 0)
$trend = [];
if ($range === 'today') {
    $rows = $pdo->query(
        "SELECT HOUR(time) AS k, SUM(classification = 'WET') AS wet, SUM(classification = 'DRY') AS dry
         FROM waste_records WHERE $where GROUP BY HOUR(time)"
    )->fetchAll(PDO::FETCH_UNIQUE);
    for ($h = 0; $h < 24; $h++) {
        $trend[] = [
            'label' => ($h % 12 ?: 12) . ($h < 12 ? ' AM' : ' PM'),
            'wet'   => (int)($rows[$h]['wet'] ?? 0),
            'dry'   => (int)($rows[$h]['dry'] ?? 0),
        ];
    }
} else {
    $rows = $pdo->query(
        "SELECT date AS k, SUM(classification = 'WET') AS wet, SUM(classification = 'DRY') AS dry
         FROM waste_records WHERE $where GROUP BY date"
    )->fetchAll(PDO::FETCH_UNIQUE);
    $today = new DateTime($pdo->query("SELECT CURDATE() AS d")->fetch()['d']);
    for ($i = $days - 1; $i >= 0; $i--) {
        $d   = (clone $today)->modify("-$i day");
        $key = $d->format('Y-m-d');
        $trend[] = [
            'label' => $range === 'week' ? $d->format('D') : $d->format('M j'),
            'wet'   => (int)($rows[$key]['wet'] ?? 0),
            'dry'   => (int)($rows[$key]['dry'] ?? 0),
        ];
    }
}

json_response([
    'range'  => $range,
    'totals' => ['total' => $wet + $dry, 'wet' => $wet, 'dry' => $dry],
    'trend'  => $trend,
]);
