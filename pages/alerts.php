<?php
define('PAGE_TITLE', 'Alerts');
require_once __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <div class="seg" role="tablist" aria-label="Filter">
    <button class="seg-btn active" data-status="all">All</button>
    <button class="seg-btn" data-status="unread">Unread</button>
    <button class="seg-btn" data-status="read">Read</button>
  </div>
  <button class="btn btn-ghost btn-sm" id="mark-all"><?= icon('check') ?> Mark all as read</button>
</div>

<section class="card card-flush">
  <ul id="alerts-list" class="alert-list">
    <li class="empty">Loading…</li>
  </ul>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
