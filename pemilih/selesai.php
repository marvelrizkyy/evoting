<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_pemilih.php';

// Jika belum memilih, kembalikan ke bilik suara
if ((int) $currentVoter['status_memilih'] !== 1) {
    redirect('pemilih/kandidat.php');
}

$pageTitle  = 'Terima Kasih Telah Memilih';
$pageStyles = ['pemilih.css'];
$bodyClass  = 'page-auth';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="auth-shell">
  <div class="auth-card auth-card--success">
    <div class="success-badge-circle">
      <?= icon('check-circle', 44) ?>
    </div>

    <h1>Terima Kasih, Suara Anda Berhasil Disimpan</h1>
    <p class="success-lead">
      Hak pilih atas nama <strong><?= e($currentVoter['nama']) ?></strong> (<?= e($currentVoter['kelas']) ?>) telah digunakan dan tercatat secara sah di dalam sistem.
    </p>

    <div class="alert alert--success" role="status">
      <?= icon('shield', 18) ?>
      <span>Satu siswa hanya memiliki satu hak suara. Akses untuk memilih kembali melalui Token maupun Kartu RFID kini telah dinonaktifkan secara permanen untuk sesi pemilihan ini.</span>
    </div>

    <form method="POST" action="<?= e(app_url('logout.php')) ?>" class="success-logout-form">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn--primary btn--block btn--lg">
        <?= icon('logout', 18) ?>
        <span>Logout &amp; Selesai</span>
      </button>
    </form>
  </div>
</main>
<?php
require_once __DIR__ . '/../includes/footer.php';
