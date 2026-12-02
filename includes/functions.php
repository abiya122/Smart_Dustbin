<?php
// Shared helper functions
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/icons.php';

// Seconds without a signal before the device is considered offline.
// The Arduino sends a status line every 3 s over USB.
defined('DEVICE_TIMEOUT') or define('DEVICE_TIMEOUT', 20);

function bootstrap_admin(): void
{
    $pdo = db();
    try {
        $count = $pdo->query("SELECT COUNT(*) AS c FROM users")->fetch()['c'];
    } catch (PDOException $e) {
        http_response_code(500);
        die('Database tables not found. Import <code>database/smart_dustbin.sql</code> first: ' . htmlspecialchars($e->getMessage()));
    }
    if ((int)$count === 0) {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
        $stmt->execute(['admin', password_hash('admin123', PASSWORD_BCRYPT)]);
    }
}

function get_setting(string $key, string $default = ''): string
{
    $pdo  = db();
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

function update_setting(string $key, string $value): void
{
    $pdo = db();
    $stmt = $pdo->prepare(
        "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    $stmt->execute([$key, $value]);
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function body(): array
{
    // Supports JSON bodies, form posts, and GET (hardware) payloads.
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (is_array($json)) {
        return array_merge($_GET, $json);
    }
    return array_merge($_GET, $_POST);
}

// Every page of this app uses its own session cookie, so logging in or out
// here never touches other projects on the same localhost (they use PHPSESSID).
function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('SMARTDUSTBIN_SESSION');
        session_start();
    }
}

function require_login(): void
{
    start_session();
    if (empty($_SESSION['user_id'])) {
        if (strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false) {
            json_response(['error' => 'Session expired. Please sign in again.', 'redirect' => BASE_URL . '/login.php'], 401);
        }
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(?string $token): bool
{
    return !empty($token) && hash_equals($_SESSION['csrf'] ?? '', $token);
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return 'Never';
    }
    return ago((int)(time() - strtotime($datetime)));
}

// Human readable "x ago" from a number of seconds (computed in SQL so the
// PHP and MySQL time zones never disagree).
function ago(?int $seconds): string
{
    if ($seconds === null) return 'Never';
    $seconds = max(0, $seconds);
    if ($seconds < 60)    return 'Just now';
    if ($seconds < 3600)  return floor($seconds / 60) . ' min ago';
    if ($seconds < 86400) return floor($seconds / 3600) . ' hr ago';
    $days = (int)floor($seconds / 86400);
    return $days . ($days === 1 ? ' day ago' : ' days ago');
}

// Live device status row, with derived online flag.
function device_status(): array
{
    $pdo = db();
    $row = $pdo->query(
        "SELECT *, TIMESTAMPDIFF(SECOND, last_updated, NOW()) AS seconds_ago
         FROM system_status WHERE id = 1"
    )->fetch();
    if (!$row) {
        $pdo->exec("INSERT INTO system_status (id) VALUES (1)");
        return device_status();
    }
    $seconds = $row['seconds_ago'] === null ? null : (int)$row['seconds_ago'];
    $row['online'] = $row['arduino_status'] === 'online' && $seconds !== null && $seconds <= DEVICE_TIMEOUT;
    $row['last_seen_ago'] = ago($seconds);
    return $row;
}

// Bin fill state from the level the hardware reports (never shown as a number in the UI).
// 'unknown' until the bin's level sensor has sent a reading.
function bin_state(?float $level): string
{
    if ($level === null) {
        return 'unknown';
    }
    $warning  = (int)get_setting('warning_threshold', '85');
    $critical = (int)get_setting('critical_threshold', '95');
    if ($level >= $critical) return 'full';
    if ($level >= $warning)  return 'almost';
    return 'ok';
}

// Shared WHERE clause for the history list and CSV export.
function history_filters(array $q): array
{
    $where = [];
    $params = [];

    $range = $q['range'] ?? 'all';
    if ($range === 'today') {
        $where[] = 'date = CURDATE()';
    } elseif ($range === 'week') {
        $where[] = 'date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)';
    } elseif ($range === 'month') {
        $where[] = 'date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)';
    } elseif ($range === 'custom') {
        foreach (['from' => '>=', 'to' => '<='] as $key => $op) {
            $d = $q[$key] ?? '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                $where[] = "date $op ?";
                $params[] = $d;
            }
        }
    }

    $class = strtoupper($q['classification'] ?? '');
    if ($class === 'WET' || $class === 'DRY') {
        $where[] = 'classification = ?';
        $params[] = $class;
    }

    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
}
