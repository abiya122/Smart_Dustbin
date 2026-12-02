<?php
// Common layout: top app bar + Classroom-style navigation drawer.
// Expects $CURRENT_USER and $ACTIVE_PAGE.
require_once __DIR__ . '/access.php';

$HEAD_TITLE  = ($PAGE_TITLE ?? 'Dashboard') . ' · ' . APP_NAME;
$unreadCount = (int)db()->query("SELECT COUNT(*) AS c FROM alerts WHERE status = 'unread'")->fetch()['c'];
$todayCounts = db()->query(
    "SELECT SUM(classification = 'WET') AS wet, SUM(classification = 'DRY') AS dry
     FROM waste_records WHERE date = CURDATE()"
)->fetch();

$P = BASE_URL . '/pages';
$initial = e(strtoupper(substr($CURRENT_USER['username'], 0, 1)));

function nav_item(string $key, string $label, string $ico, string $active, string $extra = ''): string
{
    $isActive = $active === $key;
    return '<a href="' . BASE_URL . '/pages/' . $key . '.php" class="nav-link' . ($isActive ? ' active' : '') . '"'
        . ($isActive ? ' aria-current="page"' : '') . ' title="' . $label . '">'
        . '<span class="nav-ico">' . icon($ico) . '</span><span class="nav-text">' . $label . '</span>' . $extra . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/head.php'; ?>
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <script>
    (function () {
      try { if (localStorage.getItem('sd-nav') === 'mini') document.documentElement.classList.add('nav-mini'); } catch (e) {}
    })();
  </script>
</head>
<body class="app page-<?= e($ACTIVE_PAGE ?? 'dashboard') ?>">

<header class="appbar">
  <button type="button" class="icon-btn appbar-menu" id="nav-toggle" aria-label="Main menu" aria-controls="sidebar"><?= icon('menu') ?></button>
  <h1 class="appbar-title"><?= e($PAGE_TITLE ?? 'Dashboard') ?></h1>

  <div class="appbar-actions">
    <button type="button" class="status-pill" id="live-pill"><span class="status-dot"></span><span id="live-text">Checking…</span></button>
    <div class="bell" id="bell">
      <button type="button" class="icon-btn bell-btn" id="bell-btn" aria-label="Alerts" aria-haspopup="true" aria-expanded="false">
        <?= icon('bell') ?>
        <span class="bell-badge" id="bell-badge"<?= $unreadCount ? '' : ' hidden' ?>><?= $unreadCount ?></span>
      </button>
      <div class="bell-pop" id="bell-pop" hidden>
        <div class="bell-head">
          <strong>Alerts</strong>
          <button type="button" class="link-btn" id="bell-mark">Mark all read</button>
        </div>
        <ul class="bell-list" id="bell-list"><li class="empty">Loading…</li></ul>
        <a class="bell-all" href="<?= BASE_URL ?>/pages/alerts.php">View all alerts <?= icon('arrow-right') ?></a>
      </div>
    </div>
    <button type="button" class="icon-btn theme-toggle" id="btn-theme" aria-label="Toggle dark mode">
      <?= icon('moon', 'i-moon') ?><?= icon('sun', 'i-sun') ?>
    </button>
    <details class="account-menu">
      <summary class="avatar" aria-label="Account"><?= $initial ?></summary>
      <div class="account-pop">
        <span class="avatar avatar-lg"><?= $initial ?></span>
        <strong><?= e($CURRENT_USER['username']) ?></strong>
        <small><?= e(ucfirst($CURRENT_USER['role'])) ?></small>
        <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/api/logout.php"><?= icon('logout') ?> Sign out</a>
      </div>
    </details>
  </div>
</header>

<aside class="sidebar" id="sidebar">
  <a class="side-logo" href="<?= BASE_URL ?>/landing.php" title="Home">
    <img src="<?= BASE_URL ?>/assets/images/smart_logo.png" alt="Smart Dustbin Monitoring System">
  </a>
  <nav class="nav" aria-label="Main">
    <?= nav_item('dashboard', 'Dashboard', 'grid', $ACTIVE_PAGE) ?>
    <?= nav_item('history', 'History', 'clock', $ACTIVE_PAGE) ?>
    <?= nav_item('analytics', 'Analytics', 'chart', $ACTIVE_PAGE) ?>

    <hr class="nav-divider">
    <span class="nav-section">Bins</span>
    <a href="<?= $P ?>/dashboard.php#bin-card-wet" class="nav-link nav-bin" id="nav-bin-wet" title="Wet bin">
      <span class="nav-ico"><span class="bin-avatar wet">W</span></span>
      <span class="nav-text"><strong>Wet bin</strong><small><span id="nav-wet-count"><?= (int)($todayCounts['wet'] ?? 0) ?></span> today · <span id="nav-wet-state">Yellow LED</span></small></span>
    </a>
    <a href="<?= $P ?>/dashboard.php#bin-card-dry" class="nav-link nav-bin" id="nav-bin-dry" title="Dry bin">
      <span class="nav-ico"><span class="bin-avatar dry">D</span></span>
      <span class="nav-text"><strong>Dry bin</strong><small><span id="nav-dry-count"><?= (int)($todayCounts['dry'] ?? 0) ?></span> today · <span id="nav-dry-state">Green LED</span></small></span>
    </a>

    <hr class="nav-divider">
    <?= nav_item('settings', 'Settings', 'sliders', $ACTIVE_PAGE) ?>
    <a href="<?= BASE_URL ?>/api/logout.php" class="nav-link" title="Sign out">
      <span class="nav-ico"><?= icon('logout') ?></span><span class="nav-text">Sign out</span>
    </a>
  </nav>

  <div class="side-device" id="side-device" title="Device status">
    <span class="nav-ico"><span class="status-dot"></span></span>
    <span class="nav-text"><strong id="side-dev-text">Checking…</strong><small id="side-dev-last">Last signal: —</small></span>
  </div>
</aside>
<div class="sidebar-backdrop" id="sidebar-backdrop" hidden></div>
<div class="toasts" id="toasts" aria-live="polite"></div>

<main class="main">
  <div class="content">
