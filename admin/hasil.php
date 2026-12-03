<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$settings      = get_election_settings($pdo);
$electionState = evaluate_election_state($settings);
$statusPem     = $settings['status_pemilihan'];

$pageTitle       = 'Quick Count & Hasil Pemilihan';
$pageSubtitle    = 'Rekapitulasi perolehan suara resmi secara agregat dan anonim.';
$activeMenu      = 'hasil';
$pageStyles      = ['admin.css'];
$useCharts       = ($statusPem === 'ditutup');
$closeAdminShell = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

if ($statusPem !== 'ditutup'):
?>
  <div class="panel-card locked-result-card">
    <div class="empty-state">
      <span class="locked-icon-circle"><?= icon('lock', 36) ?></span>
      <h2>Hasil Pemilihan Belum Dapat Diakses</h2>
      <p>
        Sesuai aturan integritas pemilihan, Quick Count dan perolehan suara kandidat hanya dapat dilihat oleh Administrator setelah status pemilihan resmi <strong>ditutup</strong>.
        <?php if ($electionState['phase'] === 'ended'): ?>
          Jadwal pemilihan sudah berakhir — silakan tutup pemilihan secara resmi di halaman Pengaturan untuk membuka hasil akhir.
        <?php endif; ?>
      </p>
      <a href="<?= e(app_url('admin/pengaturan.php')) ?>" class="btn btn--primary">
        <?= icon('settings', 18) ?>
        <span>Buka Pengaturan Pemilihan</span>
      </a>
    </div>
  </div>
<?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
endif;

// Hitung langsung dari tabel votes anonim (tidak ada keterkaitan ke pemilih)
$results = $pdo->query(
    'SELECT c.id, c.nomor_urut, c.nama, c.kelas, c.foto, COUNT(v.id) AS jumlah_suara
     FROM candidates c
     LEFT JOIN votes v ON v.candidate_id = c.id
     GROUP BY c.id, c.nomor_urut, c.nama, c.kelas, c.foto
     ORDER BY jumlah_suara DESC, c.nomor_urut ASC'
)->fetchAll();

$totalSuara   = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
$totalPemilih = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
$sudahMemilih = (int) $pdo->query(
    'SELECT COUNT(*) FROM voters v LEFT JOIN voter_participation vp ON vp.voter_id = v.id
     WHERE vp.id IS NOT NULL OR v.status_memilih = 1'
)->fetchColumn();
$partisipasi  = $totalPemilih > 0 ? round(($sudahMemilih / $totalPemilih) * 100, 1) : 0.0;

$leaders = [];
$isTie   = false;
$maxVotes = 0;

if ($totalSuara > 0 && !empty($results)) {
    $maxVotes = (int) $results[0]['jumlah_suara'];
    if ($maxVotes > 0) {
        foreach ($results as $row) {
            if ((int) $row['jumlah_suara'] === $maxVotes) {
                $leaders[] = $row;
            }
        }
        $isTie = count($leaders) > 1;
    }
}

$chartLabels = [];
$chartCounts = [];
foreach ($results as $row) {
    $chartLabels[] = 'No. ' . $row['nomor_urut'] . ' ' . $row['nama'];
    $chartCounts[] = (int) $row['jumlah_suara'];
}
?>

<div class="page-toolbar">
  <div class="schedule-meta-chips">
    <span class="badge badge--danger">Pemilihan Ditutup (Final)</span>
    <span class="badge badge--neutral">Mulai: <?= e(format_datetime_id($settings['waktu_mulai'])) ?></span>
    <span class="badge badge--neutral">Selesai: <?= e(format_datetime_id($settings['waktu_selesai'])) ?></span>
  </div>
  <a href="<?= e(app_url('admin/laporan.php')) ?>" class="btn btn--primary">
    <?= icon('printer', 18) ?>
    <span>Preview &amp; Cetak Laporan PDF</span>
  </a>
</div>

<section class="stats-grid stats-grid--3">
  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Total Suara Masuk</span>
      <span class="stat-icon stat-icon--blue"><?= icon('vote', 20) ?></span>
    </div>
    <div class="stat-value"><?= e($totalSuara) ?></div>
    <p class="stat-meta">Suara anonim sah pada kotak suara</p>
  </article>

  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Partisipasi Pemilih</span>
      <span class="stat-icon stat-icon--navy"><?= icon('users', 20) ?></span>
    </div>
    <div class="stat-value"><?= e($sudahMemilih) ?> / <?= e($totalPemilih) ?></div>
    <p class="stat-meta">Tingkat partisipasi <?= e(number_format($partisipasi, 1)) ?>%</p>
  </article>

  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Status Pemilihan</span>
      <span class="stat-icon stat-icon--danger"><?= icon('lock', 20) ?></span>
    </div>
    <div class="stat-value"><span class="badge badge--lg badge--danger">Ditutup (Final)</span></div>
    <p class="stat-meta">Data hasil bersifat agregat &amp; rahasia</p>
  </article>
</section>

<?php if ($totalSuara === 0): ?>
  <div class="panel-card">
    <div class="empty-state">
      <?= icon('chart', 42) ?>
      <h3>Belum Ada Suara Masuk</h3>
      <p>Pemilihan telah ditutup, namun belum terdapat suara yang tercatat pada tabel votes sehingga pemenang belum dapat ditetapkan.</p>
    </div>
  </div>
<?php else: ?>
  <?php if ($isTie): ?>
    <section class="panel-card tie-banner" aria-label="Hasil seri">
      <div class="tie-banner__icon"><?= icon('alert', 28) ?></div>
      <div>
        <span class="badge badge--warning">Perolehan Suara Seri (Draw)</span>
        <h2>Terdapat <?= count($leaders) ?> Kandidat dengan Suara Tertinggi yang Sama</h2>
        <p>
          Sistem tidak menentukan satu pemenang secara otomatis karena terdapat skor imbang sebanyak <strong><?= e($maxVotes) ?> suara</strong>
          (<?= e(number_format(($maxVotes / $totalSuara) * 100, 1)) ?>%) antara:
          <strong><?= e(implode(', ', array_map(static fn ($l) => 'No. ' . $l['nomor_urut'] . ' ' . $l['nama'], $leaders))) ?></strong>.
          Silakan lakukan mekanisme penentuan lanjutan sesuai tata tertib organisasi.
        </p>
      </div>
    </section>
  <?php elseif (!empty($leaders)): ?>
    <?php $winner = $leaders[0]; ?>
    <?php $winnerPct = ($winner['jumlah_suara'] / $totalSuara) * 100; ?>
    <section class="panel-card winner-spotlight" aria-label="Kandidat peraih suara terbanyak">
      <div class="winner-spotlight__media">
        <img src="<?= e(candidate_photo_url($winner['foto'])) ?>" alt="Foto <?= e($winner['nama']) ?>">
        <span class="winner-trophy-badge"><?= icon('trophy', 18) ?> Suara Terbanyak</span>
      </div>
      <div class="winner-spotlight__body">
        <span class="badge badge--success">Peraih Suara Tertinggi</span>
        <h2>No. Urut <?= e($winner['nomor_urut']) ?> — <?= e($winner['nama']) ?></h2>
        <p class="winner-class">Kelas <?= e($winner['kelas']) ?></p>
        <div class="winner-metrics">
          <div>
            <span>Jumlah Suara</span>
            <strong><?= e($winner['jumlah_suara']) ?> Suara</strong>
          </div>
          <div>
            <span>Persentase Perolehan</span>
            <strong><?= e(number_format($winnerPct, 1)) ?>%</strong>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <section class="dashboard-grid">
    <article class="panel-card">
      <div class="panel-card__header">
        <div>
          <h2>Grafik Perolehan Suara</h2>
          <p>Visualisasi suara per kandidat</p>
        </div>
      </div>
      <div class="chart-container">
        <canvas
          id="resultsBarChart"
          aria-label="Grafik perolehan suara kandidat"
          data-labels="<?= e(json_encode($chartLabels, JSON_UNESCAPED_UNICODE)) ?>"
          data-counts="<?= e(json_encode($chartCounts)) ?>"
        ></canvas>
      </div>
    </article>

    <article class="panel-card">
      <div class="panel-card__header">
        <div>
          <h2>Rincian Suara Kandidat</h2>
          <p>Rumus: (Suara Kandidat / Total Suara Masuk) &times; 100%</p>
        </div>
      </div>

      <div tabindex="0" role="region" aria-label="Tabel rincian perolehan suara kandidat" class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Kandidat</th>
              <th>Kelas</th>
              <th>Suara</th>
              <th>Persentase</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($results as $row): ?>
              <?php
                $count = (int) $row['jumlah_suara'];
                $pct   = $totalSuara > 0 ? ($count / $totalSuara) * 100 : 0.0;
                $isTop = $maxVotes > 0 && $count === $maxVotes;
              ?>
              <tr class="<?= $isTop ? 'row-highlight' : '' ?>">
                <td>
                  <div class="table-candidate-cell">
                    <img src="<?= e(candidate_photo_url($row['foto'])) ?>" alt="" class="table-avatar" width="38" height="38">
                    <div>
                      <strong>No. <?= e($row['nomor_urut']) ?> — <?= e($row['nama']) ?></strong>
                      <?php if ($isTop): ?>
                        <span class="badge <?= $isTie ? 'badge--warning' : 'badge--success' ?>">
                          <?= $isTie ? 'Seri Tertinggi' : 'Terbanyak' ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>
                </td>
                <td><?= e($row['kelas']) ?></td>
                <td><strong><?= e($count) ?></strong></td>
                <td>
                  <div class="pct-cell">
                    <span><?= e(number_format($pct, 1)) ?>%</span>
                    <div class="progress-bar progress-bar--sm" aria-hidden="true">
                      <div class="progress-bar__fill" style="width: <?= e(min(100, $pct)) ?>%"></div>
                    </div>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </article>
  </section>
<?php endif; ?>

<?php
require_once __DIR__ . '/../includes/footer.php';
