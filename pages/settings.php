<?php
define('PAGE_TITLE', 'Settings');
require_once __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/header.php';

$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$endpoint = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . '/api/arduino/data.php';
?>

<div class="settings">
  <section class="card" id="usb-card">
    <div class="card-head"><h2>Arduino (USB)</h2><span class="badge" id="usb-badge">Not connected</span></div>
    <p class="muted card-note" id="usb-note">Plug the Arduino into this computer, click <b>Connect Arduino</b> and pick its port (often “USB-SERIAL CH340” or “Arduino Uno”). After the first time it connects by itself whenever the cable is plugged in.</p>
    <div class="usb-actions">
      <button type="button" class="btn btn-primary btn-sm" id="usb-connect"><?= icon('cpu') ?> Connect Arduino</button>
      <button type="button" class="btn btn-ghost btn-sm" id="usb-test" disabled>Run self-test</button>
      <button type="button" class="btn btn-ghost btn-sm" id="usb-cal" disabled title="Learn the empty / dry readings again — keep the water sensor empty">Recalibrate</button>
      <button type="button" class="btn btn-ghost btn-sm" id="usb-open-wet" disabled><span class="led-dot wet"></span> Tilt left (wet)</button>
      <button type="button" class="btn btn-ghost btn-sm" id="usb-open-dry" disabled><span class="led-dot dry"></span> Tilt right (dry)</button>
      <button type="button" class="btn btn-ghost btn-sm" id="usb-sweep" disabled title="Slow full sweep 0° → 180° → 90°">Servo sweep</button>
      <button type="button" class="btn btn-ghost btn-sm danger" id="usb-disconnect" hidden>Disconnect</button>
    </div>
    <pre class="serial-log" id="usb-log" aria-live="polite">Messages from the Arduino will appear here.</pre>
    <details class="usb-help">
      <summary>“Port is busy” or nothing happens?</summary>
      <ol>
        <li><b>Uploading from the Arduino IDE?</b> Click <b>Disconnect</b> here first (or close every tab of this site) — while connected, this site holds the USB port and the IDE shows “Access is denied”.</li>
        <li>Close the <b>Arduino IDE completely</b> — not only the Serial Monitor. It keeps the port while open.</li>
        <li>Close other programs that use COM ports (Serial Plotter, PuTTY, Cura…).</li>
        <li><b>Unplug the USB cable, wait 3 seconds, plug it back in</b>, then click <b>Connect Arduino</b>.</li>
        <li>Use <b>Google Chrome or Microsoft Edge</b>. Only one tab holds the port; other tabs of this site show “Connected in another tab”.</li>
        <li>No port in the list? Install the <b>CH340 driver</b> (most clone Uno boards) and try a different USB cable — some cables only charge.</li>
      </ol>
    </details>
  </section>

  <section class="card">
    <div class="card-head"><h2>Device</h2><span class="badge" id="st-badge">—</span></div>
    <ul class="kv-list">
      <li><span><?= icon('cpu') ?>Arduino</span><strong id="st-arduino">—</strong></li>
      <li><span><?= icon('wifi') ?>Data link</span><strong id="st-comm">—</strong></li>
      <li><span><?= icon('clock') ?>Last signal</span><strong id="st-last">—</strong></li>
      <li><span><?= icon('signal') ?>WiFi endpoint (optional)</span><code class="endpoint"><?= e($endpoint) ?></code></li>
      <li><span><?= icon('info') ?>Version</span><strong><?= e(APP_VERSION) ?></strong></li>
    </ul>
  </section>

  <section class="card">
    <div class="card-head"><h2>Sensors</h2><span class="muted card-hint">1 ultrasonic · 1 water sensor · 1 servo</span></div>
    <div class="sensor-table">
      <table>
        <thead><tr><th>ID</th><th>Sensor</th><th>Mounted at</th><th>Job</th><th>Pins</th></tr></thead>
        <tbody>
          <tr><td><span class="sensor-id">U1</span></td><td>Ultrasonic HC-SR04</td><td>Facing the water sensor</td><td>Detects waste</td><td><code>TRIG D2 · ECHO D3</code></td></tr>
          <tr><td><span class="sensor-id">W1</span></td><td>Water sensor</td><td>Drop zone</td><td>Wet or dry</td><td><code>S / AO → A0</code></td></tr>
          <tr><td><span class="sensor-id">S1</span></td><td>Servo (MG996R)</td><td>Under the tray</td><td>Tilts left = wet, right = dry</td><td><code>SIGNAL D9</code></td></tr>
        </tbody>
      </table>
    </div>
    <p class="muted card-foot">To check the sensors, connect the Arduino above and click <b>Run self-test</b> (or type <code>TEST</code> in the Arduino Serial Monitor). Put something on the water sensor: the <b>U1</b> distance should drop, and <b>W1 water</b> should rise when the item is wet. Then the servo tilts left, then right.</p>
  </section>

  <section class="card">
    <div class="card-head">
      <h2>Arduino code</h2>
      <div class="code-actions">
        <button type="button" class="btn btn-ghost btn-sm" id="code-copy">Copy code</button>
        <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/hardware/smart_dustbin_usb/smart_dustbin_usb.ino" download>Download .ino</a>
      </div>
    </div>
    <p class="muted card-note">Paste into the Arduino IDE → Board: Arduino Uno → Upload. Then close the Serial Monitor and connect here. File: <code>hardware/smart_dustbin_usb/smart_dustbin_usb.ino</code></p>
    <details class="code-box">
      <summary>Show code</summary>
      <pre><code id="arduino-code"><?= e((string)@file_get_contents(__DIR__ . '/../hardware/smart_dustbin_usb/smart_dustbin_usb.ino')) ?></code></pre>
    </details>
  </section>

  <section class="card">
    <div class="card-head"><h2>Appearance</h2></div>
    <p class="muted card-note">Choose how the dashboard looks.</p>
    <div class="theme-options">
      <button type="button" class="theme-opt" data-theme-option="light"><?= icon('sun') ?><span>Light</span></button>
      <button type="button" class="theme-opt" data-theme-option="dark"><?= icon('moon') ?><span>Dark</span></button>
      <button type="button" class="theme-opt" data-theme-option="system"><?= icon('monitor') ?><span>System</span></button>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h2>Account</h2></div>
    <div class="account">
      <span class="avatar avatar-lg"><?= e(strtoupper(substr($CURRENT_USER['username'], 0, 1))) ?></span>
      <div>
        <strong><?= e($CURRENT_USER['username']) ?></strong>
        <span class="muted"><?= e(ucfirst($CURRENT_USER['role'])) ?></span>
      </div>
      <a class="btn btn-ghost btn-sm danger" href="<?= BASE_URL ?>/api/logout.php"><?= icon('logout') ?> Sign out</a>
    </div>
  </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
