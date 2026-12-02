<?php
require_once __DIR__ . '/includes/functions.php';
start_session();
bootstrap_admin();
require_once __DIR__ . '/includes/access.php';

// Already logged in? Go straight to dashboard.
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}
$HEAD_TITLE = 'Sign in · ' . APP_NAME;
$img = BASE_URL . '/assets/images';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/includes/head.php'; ?>
</head>
<body class="auth" style="--auth-img: url('<?= $img ?>/login_img.jpeg')">
  <header class="auth-top">
    <a class="auth-back" href="<?= BASE_URL ?>/landing.php"><?= icon('arrow-left') ?> Back to home</a>
    <button type="button" class="icon-btn theme-toggle" id="btn-theme" aria-label="Toggle dark mode">
      <?= icon('moon', 'i-moon') ?><?= icon('sun', 'i-sun') ?>
    </button>
  </header>

  <main class="auth-main">
    <div class="auth-card">
      <div class="auth-side">
        <img class="auth-logo" src="<?= $img ?>/smart_logo.png" alt="Smart Dustbin Monitoring System">
        <img class="auth-bins bins-flip" src="<?= $img ?>/bin.png" alt="Dry and wet waste bins">
        <div class="auth-legend">
          <span><span class="led-dot wet"></span>Wet bin</span>
          <span><span class="led-dot dry"></span>Dry bin</span>
        </div>
      </div>

      <div class="auth-form">
        <h1>Sign in</h1>
        <p class="auth-sub">Monitor your smart dustbin live.</p>

        <form id="login-form" novalidate>
          <label class="field">
            <span>Username</span>
            <input type="text" name="username" autocomplete="username" placeholder="admin" required autofocus>
          </label>
          <label class="field">
            <span>Password</span>
            <div class="field-pw">
              <input type="password" name="password" id="login-password" autocomplete="current-password" placeholder="••••••••" required>
              <button type="button" class="pw-toggle" id="pw-toggle" aria-label="Show password">Show</button>
            </div>
          </label>

          <div class="form-error" id="login-error" role="alert" hidden></div>

          <button type="submit" class="btn btn-primary btn-block btn-lg" id="login-btn">Sign in</button>
        </form>
      </div>
    </div>
  </main>

  <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
  <script src="<?= BASE_URL ?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
</body>
</html>
