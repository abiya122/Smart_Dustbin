<?php
// Public landing page — displayed before the login page.
require_once __DIR__ . '/includes/functions.php';
start_session();
require_once __DIR__ . '/includes/access.php';

$isLoggedIn = !empty($_SESSION['user_id']);
$ctaUrl     = $isLoggedIn ? BASE_URL . '/pages/dashboard.php' : BASE_URL . '/login.php';
$ctaLabel   = $isLoggedIn ? 'Open dashboard' : 'Sign in';
$HEAD_TITLE = 'Smart Dustbin — Wet & Dry Waste Sorting';
$img        = BASE_URL . '/assets/images';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/includes/head.php'; ?>
</head>
<body class="landing">
  <header class="lp-nav">
    <div class="lp-wrap lp-nav-inner">
      <a class="lp-brand" href="<?= BASE_URL ?>/landing.php">
        <img src="<?= $img ?>/smart_logo.png" alt="Smart Dustbin Monitoring System">
      </a>
      <nav class="lp-links" aria-label="Sections">
        <a href="#problem">Why sort</a>
        <a href="#sorting">Wet &amp; Dry</a>
        <a href="#how">How it works</a>
        <a href="#hardware">Hardware</a>
      </nav>
      <div class="lp-actions">
        <button type="button" class="icon-btn theme-toggle" id="btn-theme" aria-label="Toggle dark mode">
          <?= icon('moon', 'i-moon') ?><?= icon('sun', 'i-sun') ?>
        </button>
        <a class="btn nav-cta" href="<?= e($ctaUrl) ?>">
          <span class="nav-cta-ico"><?= icon($isLoggedIn ? 'grid' : 'user') ?></span>
          <span><?= e($ctaLabel) ?></span>
          <?= icon('arrow-right', 'nav-cta-arrow') ?>
        </a>
      </div>
    </div>
  </header>

  <main>
    <!-- Hero -->
    <section class="hero" style="--hero-img: url('<?= $img ?>/landing.jpeg')">
      <div class="lp-wrap hero-inner">
        <div class="hero-text">
          <span class="hero-tag"><span class="led-dot dry"></span>Arduino-powered waste sorter</span>
          <h1>The bin that knows <em class="t-wet">wet</em> from <em class="t-dry">dry</em>.</h1>
          <p>Drop your trash in. A water sensor checks it, a servo sends it to the right
             compartment, and the result shows up on your dashboard in seconds.</p>
          <div class="hero-cta">
            <a class="btn btn-primary btn-lg" href="<?= e($ctaUrl) ?>"><?= $isLoggedIn ? 'Open dashboard' : 'Go to dashboard' ?> <?= icon('arrow-right') ?></a>
            <a class="btn btn-outline btn-lg" href="#how">How it works</a>
          </div>
        </div>
      </div>
    </section>

    <section class="lp-wrap">
      <dl class="facts">
        <div><dt>2</dt><dd>Compartments — one for wet, one for dry</dd></div>
        <div><dt>1</dt><dd>Water sensor reading decides where each item goes</dd></div>
        <div><dt>5s</dt><dd>Dashboard refresh — see every item as it lands</dd></div>
      </dl>
    </section>

    <!-- Problem -->
    <section class="lp-wrap lp-section split" id="problem">
      <figure class="split-media media-paper">
        <img src="<?= $img ?>/landing_bg.png" alt="Overflowing pile of mixed garbage">
      </figure>
      <div class="split-text">
        <span class="kicker">Why sort</span>
        <h2>Mixed trash ends up as one big pile.</h2>
        <p>When food scraps and plastics share one bin, recyclables get dirty and compost gets
           contaminated — so most of it goes straight to the landfill.</p>
        <p>Separating <strong class="t-wet">wet</strong> and <strong class="t-dry">dry</strong> waste
           right where it’s thrown away keeps both streams clean. This bin does it for you.</p>
      </div>
    </section>

    <!-- Wet vs Dry -->
    <section class="lp-wrap lp-section" id="sorting">
      <div class="sec-head">
        <span class="kicker">Wet &amp; Dry</span>
        <h2>One simple rule: if it’s moist, it’s wet.</h2>
      </div>

      <div class="sorter">
        <article class="sort-col wet">
          <header>
            <span class="sort-ico"><?= icon('droplet') ?></span>
            <div><h3>Wet waste</h3><span>Left bin · Yellow LED</span></div>
          </header>
          <p>Moist, biodegradable waste that can be composted.</p>
          <ul>
            <li>Food scraps &amp; leftovers</li>
            <li>Fruit and vegetable peels</li>
            <li>Cooked rice</li>
            <li>Coffee grounds &amp; tea bags</li>
          </ul>
        </article>

        <figure class="sort-media">
          <img class="bins-flip" src="<?= $img ?>/bin.png" alt="Green dry waste bin beside a yellow wet waste bin">
        </figure>

        <article class="sort-col dry">
          <header>
            <span class="sort-ico"><?= icon('box') ?></span>
            <div><h3>Dry waste</h3><span>Right bin · Green LED</span></div>
          </header>
          <p>Items without moisture — most of them recyclable.</p>
          <ul>
            <li>Plastic bottles &amp; cups</li>
            <li>Paper and cardboard</li>
            <li>Cans</li>
            <li>Wrappers &amp; packaging</li>
          </ul>
        </article>
      </div>
    </section>

    <!-- How it works -->
    <section class="lp-wrap lp-section" id="how">
      <div class="sec-head">
        <span class="kicker">How it works</span>
        <h2>From drop to dashboard.</h2>
      </div>

      <ol class="timeline">
        <li>
          <span class="tl-num">1</span>
          <div><h3><?= icon('scan') ?>Detect</h3><p>The ultrasonic sensor notices waste placed on the water sensor.</p></div>
        </li>
        <li>
          <span class="tl-num">2</span>
          <div><h3><?= icon('droplet') ?>Sense</h3><p>The water sensor checks the item — wet or dry.</p></div>
        </li>
        <li>
          <span class="tl-num">3</span>
          <div><h3><?= icon('rotate') ?>Sort</h3><p>One servo tilts the tray left (wet) or right (dry) and the matching LED lights up.</p></div>
        </li>
        <li>
          <span class="tl-num">4</span>
          <div><h3><?= icon('wifi') ?>Sync</h3><p>The Arduino sends the result to the dashboard.</p></div>
        </li>
      </ol>
    </section>

    <!-- Hardware + dashboard -->
    <section class="lp-wrap lp-section hw" id="hardware">
      <div class="hw-intro">
        <span class="kicker">Hardware</span>
        <h2>Built from parts you can find in any electronics shop.</h2>
        <p>And a web dashboard that shows the device status, today’s wet and dry counts
           and trends over time — live.</p>
        <a class="link" href="<?= e($ctaUrl) ?>">Open the dashboard <?= icon('arrow-right') ?></a>
      </div>
      <table class="parts">
        <tbody>
          <tr><th><?= icon('cpu') ?>Arduino Uno</th><td>Main controller</td></tr>
          <tr><th><?= icon('scan') ?>HC-SR04 ultrasonic sensor</th><td>Detects waste on the water sensor</td></tr>
          <tr><th><?= icon('droplet') ?>Water sensor</th><td>Tells wet from dry</td></tr>
          <tr><th><?= icon('rotate') ?>Servo motor (MG996R)</th><td>Tilts left (wet) or right (dry)</td></tr>
          <tr><th><?= icon('bulb') ?>Yellow &amp; green LEDs</th><td>Show the result</td></tr>
          <tr><th><?= icon('wifi') ?>USB cable</th><td>Sends every result to the website</td></tr>
        </tbody>
      </table>
    </section>

  </main>

  <footer class="lp-wrap lp-foot">
    <img src="<?= $img ?>/smart_logo.png" alt="">
    <span>© <?= date('Y') ?> <?= e(APP_NAME) ?></span>
  </footer>

  <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
  <script src="<?= BASE_URL ?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
</body>
</html>
