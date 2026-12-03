<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$filterKelas = trim((string) ($_GET['kelas'] ?? ''));
$allKelas    = $pdo->query('SELECT DISTINCT kelas FROM voters ORDER BY kelas ASC')->fetchAll(PDO::FETCH_COLUMN);

$classStats    = get_class_participation_stats($pdo, $filterKelas);
$allClassStats = $filterKelas !== '' ? get_class_participation_stats($pdo) : $classStats;

$totalAll     = 0;
$totalSudah   = 0;
$highestPct   = 0.0;
$topClasses   = [];

foreach ($allClassStats as $row) {
    $totalAll   += $row['total_pemilih'];
    $totalSudah += $row['sudah_memilih'];
    if ($row['sudah_memilih'] > 0 && $row['persentase'] > $highestPct) {
        $highestPct = $row['persentase'];
    }
}

if ($highestPct > 0) {
    foreach ($allClassStats as $row) {
        if ($row['sudah_memilih'] > 0 && $row['persentase'] === $highestPct) {
            $topClasses[] = $row['kelas'];
        }
    }
}

$overallPct = $totalAll > 0 ? round(($totalSudah / $totalAll) * 100, 1) : 0.0;

$chartLabels = array_map(static fn ($r) => $r['kelas'], $classStats);
$chartSudah  = array_map(static fn ($r) => $r['sudah_memilih'], $classStats);
$chartBelum  = array_map(static fn ($r) => $r['belum_memilih'], $classStats);
$chartPct    = array_map(static fn ($r) => $r['persentase'], $classStats);

$pageTitle       = 'Statistik Partisipasi Per Kelas';
$pageSubtitle    = 'Pantau keikutsertaan pemilih setiap kelas berdasarkan data DPT dan partisipasi.';
$activeMenu      = 'statistik_kelas';
$pageStyles      = ['admin.css'];
$useCharts       = true;
$closeAdminShell = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-toolbar">
  <search class="search-box">
    <form method="GET" action="<?= e(app_url('admin/statistik_kelas.php')) ?>" class="search-form">
      <label for="filter-kelas-stat" class="visually-hidden">Filter kelas</label>
      <select id="filter-kelas-stat" name="kelas" class="form-control form-control--select">
        <option value="">Semua Kelas</option>
        <?php foreach ($allKelas as $kls): ?>
          <option value="<?= e($kls) ?>" <?= $filterKelas === $kls ? 'selected' : '' ?>>
            <?= e($kls) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn--surface">Terapkan Filter</button>
      <?php if ($filterKelas !== ''): ?>
        <a href="<?= e(app_url('admin/statistik_kelas.php')) ?>" class="btn btn--ghost">Reset</a>
      <?php endif; ?>
    </form>
  </search>

  <a href="<?= e(app_url('admin/pemilih.php')) ?>" class="btn btn--surface">
    <?= icon('users', 18) ?>
    <span>Lihat Data Pemilih</span>
  </a>
</div>

<section class="stats-grid stats-grid--3">
  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Partisipasi Keseluruhan</span>
      <span class="stat-icon stat-icon--blue"><?= icon('chart', 20) ?></span>
    </div>
    <div class="stat-value"><?= e(number_format($overallPct, 1)) ?>%</div>
    <p class="stat-meta"><?= e($totalSudah) ?> dari <?= e($totalAll) ?> siswa telah memilih</p>
  </article>

  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Jumlah Kelas Terdaftar</span>
      <span class="stat-icon stat-icon--navy"><?= icon('users', 20) ?></span>
    </div>
    <div class="stat-value"><?= e(count($allClassStats)) ?></div>
    <p class="stat-meta">Rombongan belajar dalam DPT</p>
  </article>

  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Kelas Partisipasi Tertinggi</span>
      <span class="stat-icon stat-icon--success"><?= icon('trophy', 20) ?></span>
    </div>
    <div class="stat-value stat-value--sm">
      <?= !empty($topClasses) ? e(implode(', ', $topClasses)) : 'Belum Ada' ?>
    </div>
    <p class="stat-meta">
      <?= !empty($topClasses) ? e(number_format($highestPct, 1)) . '% partisipasi' : 'Menunggu suara pertama masuk' ?>
    </p>
  </article>
</section>

<?php if (empty($classStats)): ?>
  <div class="panel-card">
    <div class="empty-state">
      <?= icon('bar-chart', 42) ?>
      <h3>Belum Ada Data Kelas</h3>
      <p>Tambahkan atau import data siswa pemilih terlebih dahulu untuk melihat statistik per kelas.</p>
    </div>
  </div>
<?php else: ?>
  <section class="panel-card">
    <div class="panel-card__header">
      <div>
        <h2>Grafik Batang Partisipasi Per Kelas</h2>
        <p>Perbandingan siswa yang sudah memilih dan belum memilih di setiap kelas</p>
      </div>
    </div>
    <div class="chart-container chart-container--tall">
      <canvas
        id="classParticipationChart"
        aria-label="Grafik batang partisipasi pemilih per kelas"
        data-labels="<?= e(json_encode($chartLabels, JSON_UNESCAPED_UNICODE)) ?>"
        data-sudah="<?= e(json_encode($chartSudah)) ?>"
        data-belum="<?= e(json_encode($chartBelum)) ?>"
        data-pct="<?= e(json_encode($chartPct)) ?>"
      ></canvas>
    </div>
  </section>

  <section class="panel-card">
    <div class="panel-card__header">
      <div>
        <h2>Tabel Rincian Statistik Per Kelas</h2>
        <p>Rumus: (Jumlah Sudah Memilih / Total Pemilih) &times; 100% — Tidak menampilkan pilihan kandidat</p>
      </div>
    </div>

    <div tabindex="0" role="region" aria-label="Tabel rincian statistik per kelas" class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Kelas</th>
            <th>Total Pemilih</th>
            <th>Sudah Memilih</th>
            <th>Belum Memilih</th>
            <th>Persentase Partisipasi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($classStats as $idx => $cs): ?>
            <?php $isTop = !empty($topClasses) && in_array($cs['kelas'], $topClasses, true); ?>
            <tr class="<?= $isTop ? 'row-highlight' : '' ?>">
              <td><?= e($idx + 1) ?></td>
              <td>
                <strong><?= e($cs['kelas']) ?></strong>
                <?php if ($isTop): ?>
                  <span class="badge badge--success">Tertinggi</span>
                <?php endif; ?>
              </td>
              <td><?= e($cs['total_pemilih']) ?></td>
              <td class="text-success"><strong><?= e($cs['sudah_memilih']) ?></strong></td>
              <td><?= e($cs['belum_memilih']) ?></td>
              <td>
                <div class="pct-cell">
                  <span><?= e(number_format($cs['persentase'], 1)) ?>%</span>
                  <div class="progress-bar progress-bar--sm" aria-hidden="true">
                    <div class="progress-bar__fill" style="width: <?= e(min(100, $cs['persentase'])) ?>%"></div>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php
require_once __DIR__ . '/../includes/footer.php';
