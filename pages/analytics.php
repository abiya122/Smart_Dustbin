<?php
define('PAGE_TITLE', 'Analytics');
require_once __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <div class="seg" role="tablist" aria-label="Range">
    <button class="seg-btn active" data-range="today">Today</button>
    <button class="seg-btn" data-range="week">7 Days</button>
    <button class="seg-btn" data-range="month">30 Days</button>
  </div>
</div>

<div class="stats">
  <div class="card stat">
    <span class="label">Total sorted</span>
    <span class="num" id="an-total">0</span>
  </div>
  <div class="card stat wet">
    <span class="label"><span class="led-dot wet"></span>Wet</span>
    <span class="num" id="an-wet">0</span>
  </div>
  <div class="card stat dry">
    <span class="label"><span class="led-dot dry"></span>Dry</span>
    <span class="num" id="an-dry">0</span>
  </div>
  <div class="card stat">
    <span class="label" id="an-peak-label">Busiest hour</span>
    <span class="num num-sm" id="an-peak">—</span>
  </div>
</div>

<div class="grid grid-chart">
  <section class="card">
    <div class="card-head"><h2>Wet vs Dry</h2></div>
    <div class="chart-box chart-donut">
      <canvas id="chart-distribution" aria-label="Wet versus dry waste"></canvas>
      <p class="chart-empty" id="dist-empty" hidden>No data for this range.</p>
    </div>
  </section>
  <section class="card">
    <div class="card-head"><h2 id="trend-title">Activity by hour</h2></div>
    <div class="chart-box"><canvas id="chart-trend" aria-label="Waste activity over time"></canvas></div>
  </section>
</div>


<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
