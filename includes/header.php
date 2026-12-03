<?php
declare(strict_types=1);

/**
 * Header layout bersama.
 * Variabel opsional sebelum include:
 * - string $pageTitle
 * - string[] $pageStyles (relatif terhadap assets/css/, mis. ['admin.css'])
 * - bool $useCharts
 * - string $bodyClass
 */
$pageTitle  = $pageTitle ?? APP_NAME;
$pageStyles = $pageStyles ?? [];
$useCharts  = $useCharts ?? false;
$bodyClass  = $bodyClass ?? '';
$flashes    = consume_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(app_url('assets/img/favicon.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
  <?php foreach ($pageStyles as $cssFile): ?>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/' . ltrim($cssFile, '/'))) ?>">
  <?php endforeach; ?>
  <?php if ($useCharts): ?>
    <script src="<?= e(app_url('assets/js/chart.umd.min.js')) ?>" defer></script>
  <?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">

<!-- Wilayah Toast Notification -->
<div class="toast-region" id="toast-region" role="region" aria-label="Notifikasi" aria-live="polite">
  <?php foreach ($flashes as $idx => $flash): ?>
    <div class="toast toast--<?= e($flash['type']) ?>" role="status" data-auto-dismiss="5000">
      <span class="toast__icon">
        <?php if ($flash['type'] === 'success'): ?>
          <?= icon('check-circle', 18) ?>
        <?php elseif ($flash['type'] === 'error'): ?>
          <?= icon('alert', 18) ?>
        <?php else: ?>
          <?= icon('shield', 18) ?>
        <?php endif; ?>
      </span>
      <div class="toast__body"><?= e($flash['message']) ?></div>
      <button type="button" class="toast__close" aria-label="Tutup notifikasi" data-toast-close>
        <?= icon('close', 16) ?>
      </button>
    </div>
  <?php endforeach; ?>
</div>
