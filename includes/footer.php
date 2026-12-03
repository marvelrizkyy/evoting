<?php
declare(strict_types=1);

/**
 * Footer layout bersama.
 * Variabel opsional sebelum include:
 * - string[] $pageScripts (relatif terhadap assets/js/)
 * - bool $closeAdminShell
 */
$pageScripts     = $pageScripts ?? [];
$closeAdminShell = $closeAdminShell ?? false;
?>
<?php if ($closeAdminShell): ?>
    </main>
  </div>
</div>
<?php endif; ?>

<script src="<?= e(app_url('assets/js/app.js')) ?>" defer></script>
<?php foreach ($pageScripts as $jsFile): ?>
  <script src="<?= e(app_url('assets/js/' . ltrim($jsFile, '/'))) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
