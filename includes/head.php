<?php
// Shared <head> contents. Expects $HEAD_TITLE.
$assetDir = __DIR__ . '/../assets';
?>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($HEAD_TITLE ?? APP_NAME) ?></title>
  <meta name="description" content="Smart dustbin that sorts wet and dry waste automatically and reports every detection to a live dashboard.">
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/smart_logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime($assetDir . '/css/style.css') ?>">
  <script>
    (function () {
      var t = null;
      try { t = localStorage.getItem('sd-theme'); } catch (e) {}
      var dark = t === 'dark' || ((!t || t === 'system') && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
      document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
    })();
  </script>
