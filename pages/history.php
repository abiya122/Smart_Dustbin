<?php
define('PAGE_TITLE', 'History');
require_once __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="history-filters card">
  <div class="seg" role="tablist" aria-label="Range" id="h-range">
    <button class="seg-btn active" data-range="all">All</button>
    <button class="seg-btn" data-range="today">Today</button>
    <button class="seg-btn" data-range="week">7 Days</button>
    <button class="seg-btn" data-range="month">30 Days</button>
    <button class="seg-btn" data-range="custom">Custom</button>
  </div>

  <div class="h-dates" id="h-dates" hidden>
    <label><span>From</span><input type="date" class="input" id="h-from"></label>
    <label><span>To</span><input type="date" class="input" id="h-to"></label>
  </div>

  <div class="h-row">
    <div class="chip-group" id="h-class" role="radiogroup" aria-label="Classification">
      <button class="chip active" data-class="all">All waste</button>
      <button class="chip chip-wet" data-class="WET"><span class="led-dot wet"></span>Wet</button>
      <button class="chip chip-dry" data-class="DRY"><span class="led-dot dry"></span>Dry</button>
    </div>
    <a class="btn btn-ghost btn-sm h-export" id="h-export" href="#" download><?= icon('arrow-right') ?> Export CSV</a>
    <?php if (($CURRENT_USER['role'] ?? '') === 'admin'): ?>
      <button type="button" class="btn btn-ghost btn-sm danger" id="h-clear"><?= icon('x') ?> Clear all history</button>
    <?php endif; ?>
  </div>
</div>

<div class="stats stats-3">
  <div class="card stat"><span class="label">Records</span><span class="num" id="h-total">0</span></div>
  <div class="card stat wet"><span class="label"><span class="led-dot wet"></span>Wet</span><span class="num" id="h-wet">0</span></div>
  <div class="card stat dry"><span class="label"><span class="led-dot dry"></span>Dry</span><span class="num" id="h-dry">0</span></div>
</div>

<section class="card card-flush">
  <div class="h-table-wrap">
    <table class="h-table">
      <thead>
        <tr><th>#</th><th>Date</th><th>Time</th><th>Type</th><th class="h-act-col"></th></tr>
      </thead>
      <tbody id="h-body">
        <tr><td colspan="5" class="empty">Loading…</td></tr>
      </tbody>
    </table>
  </div>
  <div class="h-foot">
    <span class="muted" id="h-range-text">—</span>
    <div class="pager">
      <button type="button" class="icon-btn" id="h-prev" aria-label="Previous page"><?= icon('arrow-left') ?></button>
      <span id="h-page">1 / 1</span>
      <button type="button" class="icon-btn" id="h-next" aria-label="Next page"><?= icon('arrow-right') ?></button>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
