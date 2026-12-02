<?php
// GET  /api/history — waste detection records (filters + pagination).
// POST /api/history — admin only:
//   { action: "delete", id, _token }  delete one record
//   { action: "clear", _token }       delete ALL records (clear history)
require_once __DIR__ . '/../includes/auth.php';

$pdo = db();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $data = body();
    if (!csrf_check($data['_token'] ?? null)) {
        json_response(['error' => 'Invalid session token. Please refresh the page.'], 403);
    }
    if (($_SESSION['role'] ?? '') !== 'admin') {
        json_response(['error' => 'Only admins can delete records.'], 403);
    }
    if (($data['action'] ?? '') === 'clear') {
        $n = (int)$pdo->query("SELECT COUNT(*) AS c FROM waste_records")->fetch()['c'];
        $pdo->exec("DELETE FROM waste_records");
        $pdo->exec("ALTER TABLE waste_records AUTO_INCREMENT = 1");
        $pdo->exec("UPDATE system_status SET current_classification = 'NONE' WHERE id = 1");
        json_response(['success' => true, 'deleted' => $n]);
    }
    if (($data['action'] ?? '') !== 'delete' || (int)($data['id'] ?? 0) <= 0) {
        json_response(['error' => 'Invalid request.'], 422);
    }
    $pdo->prepare("DELETE FROM waste_records WHERE id = ?")->execute([(int)$data['id']]);
    json_response(['success' => true]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

[$where, $params] = history_filters($_GET);

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(classification = 'WET'), 0) AS wet,
            COALESCE(SUM(classification = 'DRY'), 0) AS dry
     FROM waste_records $where"
);
$stmt->execute($params);
$summary = $stmt->fetch();
$total   = (int)$summary['total'];

$per   = max(10, min(100, (int)($_GET['per'] ?? 20)));
$pages = max(1, (int)ceil($total / $per));
$page  = max(1, min($pages, (int)($_GET['page'] ?? 1)));
$offset = ($page - 1) * $per;

$stmt = $pdo->prepare(
    "SELECT id, classification,
            DATE_FORMAT(date, '%b %e, %Y') AS date_label,
            DATE_FORMAT(date, '%a') AS weekday,
            DATE_FORMAT(time, '%l:%i %p') AS time_label,
            date = CURDATE() AS is_today
     FROM waste_records $where
     ORDER BY date DESC, time DESC, id DESC
     LIMIT $per OFFSET $offset"
);
$stmt->execute($params);

$records = array_map(fn($r) => [
    'id'             => (int)$r['id'],
    'classification' => $r['classification'],
    'date'           => $r['date_label'],
    'weekday'        => $r['weekday'],
    'time'           => trim($r['time_label']),
    'today'          => (bool)$r['is_today'],
], $stmt->fetchAll());

json_response([
    'records' => $records,
    'summary' => ['total' => $total, 'wet' => (int)$summary['wet'], 'dry' => (int)$summary['dry']],
    'page'    => $page,
    'pages'   => $pages,
    'per'     => $per,
    'max_id'  => (int)$pdo->query("SELECT COALESCE(MAX(id), 0) AS m FROM waste_records")->fetch()['m'],
    'can_delete' => ($_SESSION['role'] ?? '') === 'admin',
]);
