<?php
define('PAGE_TITLE', 'Dashboard');
require_once __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/header.php';
?>

<!-- Live sorter: animates every new detection in real time -->
<section class="card live-card" id="live-card">
  <div class="scene" id="sorter-scene">
    <button type="button" class="scene-fs" id="scene-fs" aria-label="Full view" title="Full view">
      <span class="fs-max"><?= icon('maximize') ?></span><span class="fs-min"><?= icon('minimize') ?></span>
    </button>
    <div class="scene-stage" id="scene-stage" aria-hidden="true">
    <div class="scene-chute">
      <span class="sonar" aria-hidden="true"><i></i><i></i><i></i></span>
      <span class="chute-label">Drop zone</span>
      <div class="sensor"><span></span><span></span></div>
      <span class="chute-sub">U1 · water sensor</span>
    </div>
    <div class="scene-flap" id="scene-flap"></div>

    <div class="scene-bins">
      <div class="sbin wet" id="sbin-wet">
        <span class="sbin-led"></span>
        <div class="sbin-lid"></div>
        <div class="sbin-body">
          <?= icon('droplet') ?>
          <span class="sbin-count" id="sbin-wet-count">0</span>
        </div>
        <span class="sbin-name">Wet</span>
      </div>
      <div class="sbin dry" id="sbin-dry">
        <span class="sbin-led"></span>
        <div class="sbin-lid"></div>
        <div class="sbin-body">
          <?= icon('box') ?>
          <span class="sbin-count" id="sbin-dry-count">0</span>
        </div>
        <span class="sbin-name">Dry</span>
      </div>
    </div>

    <div class="drop-item" id="drop-item">
      <span class="di di-wet"><?= icon('droplet') ?></span>
      <span class="di di-dry"><?= icon('box') ?></span>
    </div>
    <span class="plus-one" id="plus-one">+1</span>
    <div class="burst" id="burst"></div>

    <!-- Big result shown after each item is sorted -->
    <div class="reveal" id="reveal" hidden>
      <div class="reveal-card">
        <span class="reveal-ico">
          <span class="ri-wet"><?= icon('droplet') ?></span>
          <span class="ri-dry"><?= icon('box') ?></span>
        </span>
        <span class="reveal-title" id="reveal-title">Wet waste</span>
        <span class="reveal-sub" id="reveal-sub">Sorted into the wet bin</span>
      </div>
    </div>
    </div>
  </div>

  <div class="live-side">
    <span class="label live-label"><span class="rec-dot"></span>Live sorter</span>

    <div class="now is-none" id="now-card">
      <p class="label">Latest detection</p>
      <p class="now-title" id="now-title">Waiting for waste…</p>
      <p class="now-meta" id="now-meta">No items sorted yet.</p>
    </div>

    <p class="scene-status" id="scene-status"><?= icon('clock') ?><span>Waiting for the next item</span></p>

    <div class="legend">
      <p class="label">Sorts automatically</p>
      <ul>
        <li><span class="led-dot wet"></span><span><b>Wet</b> — water detected, yellow LED, tilts <b>left</b></span></li>
        <li><span class="led-dot dry"></span><span><b>Dry</b> — no water, green LED, tilts <b>right</b></span></li>
      </ul>
      <p class="legend-note">Every item the bin sorts plays here instantly — no refresh needed.</p>
    </div>
  </div>
</section>

<div class="grid grid-hero">
  <!-- Today -->
  <section class="card today-card">
    <img class="today-art bins-flip" src="<?= BASE_URL ?>/assets/images/bin.png" alt="">
    <div class="card-head">
      <h2>Today</h2>
      <a class="link" href="analytics.php">Analytics <?= icon('arrow-right') ?></a>
    </div>
    <div class="today">
      <div class="today-stat">
        <span class="label">Total sorted</span>
        <span class="num" id="today-total">0</span>
      </div>
      <div class="today-stat wet">
        <span class="label"><span class="led-dot wet"></span>Wet</span>
        <span class="num" id="today-wet">0</span>
      </div>
      <div class="today-stat dry">
        <span class="label"><span class="led-dot dry"></span>Dry</span>
        <span class="num" id="today-dry">0</span>
      </div>
    </div>
    <div class="split-bar" id="today-bar" aria-hidden="true">
      <span class="split-wet" id="today-bar-wet"></span>
      <span class="split-dry" id="today-bar-dry"></span>
    </div>
  </section>

  <!-- Device -->
  <section class="card device-card">
    <div class="card-head">
      <h2>Device</h2>
      <span class="badge" id="device-badge">—</span>
    </div>
    <ul class="kv-list">
      <li><span><?= icon('cpu') ?>Arduino</span><strong id="dev-arduino">—</strong></li>
      <li><span><?= icon('wifi') ?>Data link</span><strong id="dev-link">—</strong></li>
      <li><span><?= icon('clock') ?>Last signal</span><strong id="dev-last">—</strong></li>
      <li><span><?= icon('scan') ?>U1 ultrasonic</span><strong id="dev-u1">—</strong></li>
      <li><span><?= icon('droplet') ?>W1 water sensor</span><strong id="dev-w1">—</strong></li>
    </ul>
  </section>
</div>

<!-- Recent activity -->
<section class="card">
  <div class="card-head">
    <h2>Recent activity</h2>
    <a class="link" href="history.php">View history <?= icon('arrow-right') ?></a>
  </div>
  <ul class="activity" id="recent-list"><li class="empty">Loading…</li></ul>
</section>

<!-- Bins -->
<div class="grid grid-2">
  <section class="card bin-card wet" id="bin-card-wet">
    <div class="bin-top">
      <span class="bin-ico"><?= icon('droplet') ?></span>
      <div class="led-state" id="led-yellow" data-on="0">
        <span class="led led-yellow"></span><span class="led-label">Yellow LED · <b>Off</b></span>
      </div>
    </div>
    <h3>Wet bin</h3>
    <p class="muted">Food scraps, peels, leftovers and other moist waste.</p>
    <div class="bin-count"><span class="num" id="bin-wet-count">0</span><span class="muted">items today</span></div>
  </section>

  <section class="card bin-card dry" id="bin-card-dry">
    <div class="bin-top">
      <span class="bin-ico"><?= icon('box') ?></span>
      <div class="led-state" id="led-green" data-on="0">
        <span class="led led-green"></span><span class="led-label">Green LED · <b>Off</b></span>
      </div>
    </div>
    <h3>Dry bin</h3>
    <p class="muted">Plastic, paper, cardboard, cans and other dry waste.</p>
    <div class="bin-count"><span class="num" id="bin-dry-count">0</span><span class="muted">items today</span></div>
  </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
