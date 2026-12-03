<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$settings = get_election_settings($pdo);
if ($settings['status_pemilihan'] !== 'ditutup') {
    set_flash('error', 'Laporan final hanya dapat dibuat setelah pemilihan ditutup.');
    redirect('admin/pengaturan.php');
}

$totalPemilih = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
$sudahMemilih = (int) $pdo->query(
    'SELECT COUNT(*) FROM voters v
     LEFT JOIN voter_participation vp ON vp.voter_id = v.id
     WHERE vp.id IS NOT NULL OR v.status_memilih = 1'
)->fetchColumn();
$belumMemilih = max(0, $totalPemilih - $sudahMemilih);
$partisipasi = $totalPemilih > 0 ? round(($sudahMemilih / $totalPemilih) * 100, 1) : 0.0;
$classStats = get_class_participation_stats($pdo);

$results = $pdo->query(
    'SELECT c.id, c.nomor_urut, c.nama, c.kelas, COUNT(v.id) AS jumlah_suara
     FROM candidates c LEFT JOIN votes v ON v.candidate_id = c.id
     GROUP BY c.id, c.nomor_urut, c.nama, c.kelas
     ORDER BY jumlah_suara DESC, c.nomor_urut ASC'
)->fetchAll();
$totalSuara = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();

$leaders = [];
$isTie = false;
$maxVotes = 0;
if (!empty($results) && $totalSuara > 0) {
    $maxVotes = (int) $results[0]['jumlah_suara'];
    foreach ($results as $row) {
        if ((int) $row['jumlah_suara'] === $maxVotes) $leaders[] = $row;
    }
    $isTie = count($leaders) > 1;
}

$reportDate = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('d M Y H:i') . ' WIB';

if (($_GET['download'] ?? '') === '1') {
    if (!load_composer_autoloader()) {
        set_flash('error', 'Dependency PDF (Dompdf) belum terpasang.');
        redirect('admin/laporan.php');
    }

    ob_start();
    ?>
    <!doctype html>
    <html lang="id"><head><meta charset="utf-8"><style>
      body{font-family:DejaVu Sans,sans-serif;color:#172033;font-size:11px}
      .header{text-align:center;border-bottom:3px solid #142B4A;padding-bottom:10px;margin-bottom:18px}
      .header h1{font-size:18px;margin:4px 0}.header h2{font-size:14px;margin:4px 0}
      table{width:100%;border-collapse:collapse;margin:8px 0 14px}th,td{border:1px solid #CBD5E1;padding:7px;text-align:left}
      th{background:#E8EEF6}td.num{text-align:right}.summary td{width:25%}.winner{background:#DCFCE7;border:1px solid #86EFAC;padding:10px;margin:10px 0}
      .tie{background:#FEF3C7;border:1px solid #FCD34D;padding:10px;margin:10px 0}.bar{height:12px;background:#E2E8F0;border-radius:6px}
      .bar span{display:block;height:12px;background:#2563EB;border-radius:6px}.footer{text-align:right;color:#64748B;margin-top:20px}
    </style></head><body>
      <div class="header"><h1><?= e(SCHOOL_NAME) ?></h1><h2>LAPORAN PEMILIHAN</h2><p>Tanggal mulai: <?= e(format_datetime_id($settings['waktu_mulai'])) ?> &nbsp; | &nbsp; Tanggal selesai: <?= e(format_datetime_id($settings['waktu_selesai'])) ?></p></div>
      <p><strong>Tanggal laporan:</strong> <?= e($reportDate) ?></p>
      <table class="summary"><tr><th>Total Pemilih</th><th>Sudah Memilih</th><th>Belum Memilih</th><th>Partisipasi</th></tr>
      <tr><td class="num"><?= e($totalPemilih) ?></td><td class="num"><?= e($sudahMemilih) ?></td><td class="num"><?= e($belumMemilih) ?></td><td class="num"><?= e(number_format($partisipasi,1)) ?>%</td></tr></table>

      <h3>Statistik Partisipasi Per Kelas</h3>
      <table><thead><tr><th>Kelas</th><th>Total</th><th>Sudah</th><th>Belum</th><th>Partisipasi</th></tr></thead><tbody>
      <?php foreach ($classStats as $row): ?>
        <tr><td><?= e($row['kelas']) ?></td><td class="num"><?= e($row['total_pemilih']) ?></td><td class="num"><?= e($row['sudah_memilih']) ?></td><td class="num"><?= e($row['belum_memilih']) ?></td><td><div class="bar"><span style="width:<?= e(min(100,$row['persentase'])) ?>%"></span></div><?= e(number_format($row['persentase'],1)) ?>%</td></tr>
      <?php endforeach; ?></tbody></table>

      <h3>Perolehan Suara Kandidat</h3>
      <table><thead><tr><th>No</th><th>Nama Kandidat</th><th>Kelas</th><th>Suara</th><th>Persentase</th></tr></thead><tbody>
      <?php foreach ($results as $row): ?>
        <?php $pct = $totalSuara > 0 ? (($row['jumlah_suara'] / $totalSuara) * 100) : 0; ?>
        <tr><td><?= e($row['nomor_urut']) ?></td><td><?= e($row['nama']) ?></td><td><?= e($row['kelas']) ?></td><td class="num"><?= e($row['jumlah_suara']) ?></td><td class="num"><?= e(number_format($pct,1)) ?>%</td></tr>
      <?php endforeach; ?></tbody></table>

      <?php if ($totalSuara === 0): ?>
        <div class="tie">Belum ada suara yang tercatat. Pemenang belum dapat ditetapkan.</div>
      <?php elseif ($isTie): ?>
        <div class="tie"><strong>Hasil Seri</strong><br><?= e(count($leaders)) ?> kandidat memperoleh suara tertinggi yang sama sebanyak <?= e($maxVotes) ?> suara.</div>
      <?php else: ?>
        <?php $winner = $leaders[0] ?? null; ?>
        <?php if ($winner): ?>
          <?php $winnerPct = $totalSuara > 0 ? (($winner['jumlah_suara'] / $totalSuara) * 100) : 0; ?>
          <div class="winner"><strong>Pemenang:</strong> No. <?= e($winner['nomor_urut']) ?> - <?= e($winner['nama']) ?> (<?= e($winner['jumlah_suara']) ?> suara, <?= e(number_format($winnerPct,1)) ?>%)</div>
        <?php endif; ?>
      <?php endif; ?>
      <div class="footer">Dokumen ini tidak memuat pilihan individu maupun nama siswa yang dipasangkan dengan kandidat.</div>
    </body></html>
    <?php
    $html = ob_get_clean();
    $dompdf = new \Dompdf\Dompdf();
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->render();
    $dompdf->stream('laporan_pemilihan.pdf', ['Attachment' => true]);
    exit;
}

$pageTitle = 'Laporan Pemilihan';
$pageSubtitle = 'Preview laporan final dan unduh PDF A4.';
$activeMenu = 'laporan';
$pageStyles = ['admin.css'];
$closeAdminShell = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-toolbar">
  <div class="schedule-meta-chips">
    <span class="badge badge--danger">Pemilihan Ditutup</span>
    <span class="badge badge--neutral">Mulai: <?= e(format_datetime_id($settings['waktu_mulai'])) ?></span>
    <span class="badge badge--neutral">Selesai: <?= e(format_datetime_id($settings['waktu_selesai'])) ?></span>
  </div>
  <a href="<?= e(app_url('admin/laporan.php?download=1')) ?>" class="btn btn--primary"><?= icon('printer',18) ?> <span>Unduh PDF</span></a>
</div>

<section class="panel-card">
  <div class="panel-card__header"><div><h2><?= e(SCHOOL_NAME) ?></h2><p>Laporan Pemilihan - <?= e($reportDate) ?></p></div></div>
  <section class="stats-grid stats-grid--3">
    <article class="stat-card"><div class="stat-card__head"><span class="stat-label">Total Pemilih</span></div><div class="stat-value"><?= e($totalPemilih) ?></div></article>
    <article class="stat-card"><div class="stat-card__head"><span class="stat-label">Sudah Memilih</span></div><div class="stat-value"><?= e($sudahMemilih) ?></div></article>
    <article class="stat-card"><div class="stat-card__head"><span class="stat-label">Partisipasi</span></div><div class="stat-value"><?= e(number_format($partisipasi,1)) ?>%</div></article>
  </section>
</section>

<section class="panel-card">
  <div class="panel-card__header"><div><h2>Statistik Per Kelas</h2></div></div>
  <div class="table-wrapper"><table class="data-table"><thead><tr><th>Kelas</th><th>Total</th><th>Sudah</th><th>Belum</th><th>Partisipasi</th></tr></thead><tbody>
  <?php foreach ($classStats as $row): ?><tr><td><?= e($row['kelas']) ?></td><td><?= e($row['total_pemilih']) ?></td><td><?= e($row['sudah_memilih']) ?></td><td><?= e($row['belum_memilih']) ?></td><td><?= e(number_format($row['persentase'],1)) ?>%</td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>

<section class="panel-card">
  <div class="panel-card__header"><div><h2>Perolehan Suara Kandidat</h2></div></div>
  <div class="table-wrapper"><table class="data-table"><thead><tr><th>No</th><th>Nama Kandidat</th><th>Kelas</th><th>Suara</th><th>Persentase</th></tr></thead><tbody>
  <?php foreach ($results as $row): $pct = $totalSuara > 0 ? (($row['jumlah_suara']/$totalSuara)*100) : 0; ?>
    <tr><td><?= e($row['nomor_urut']) ?></td><td><?= e($row['nama']) ?></td><td><?= e($row['kelas']) ?></td><td><?= e($row['jumlah_suara']) ?></td><td><?= e(number_format($pct,1)) ?>%</td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php if ($totalSuara === 0): ?><div class="alert alert--warning">Belum ada suara masuk.</div>
  <?php elseif ($isTie): ?><div class="alert alert--warning">Hasil seri antara <?= e(implode(', ', array_map(static fn($r) => $r['nama'], $leaders))) ?>.</div>
  <?php else: $winner=$leaders[0] ?? null; if($winner): ?><div class="alert alert--success">Pemenang: <?= e($winner['nama']) ?> (<?= e($winner['jumlah_suara']) ?> suara).</div><?php endif; endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
