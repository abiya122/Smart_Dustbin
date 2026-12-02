<?php
// GET /api/history-export — download the filtered history as CSV.
require_once __DIR__ . '/../includes/auth.php';

[$where, $params] = history_filters($_GET);

$stmt = db()->prepare(
    "SELECT id, date, TIME_FORMAT(time, '%H:%i:%s') AS time, classification
     FROM waste_records $where
     ORDER BY date DESC, time DESC, id DESC"
);
$stmt->execute($params);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="waste-history-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens it correctly
fputcsv($out, ['ID', 'Date', 'Time', 'Classification']);
while ($r = $stmt->fetch()) {
    fputcsv($out, [$r['id'], $r['date'], $r['time'], $r['classification']]);
}
fclose($out);
