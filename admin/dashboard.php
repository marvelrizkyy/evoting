<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$totalPemilih = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
$sudahMemilih = (int) $pdo->query(
    'SELECT COUNT(*) FROM voters v LEFT JOIN voter_participation vp ON vp.voter_id = v.id
     WHERE vp.id IS NOT NULL OR v.status_memilih = 1'
)->fetchColumn();
$belumMemilih = max(0, $totalPemilih - $sudahMemilih);
$totalSuara   = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
$partisipasi  = $totalPemilih > 0 ? round(($sudahMemilih / $totalPemilih) * 100, 1) : 0.0;

$settings      = get_election_settings($pdo);
$electionState = evaluate_election_state($settings);

$totalKandidat = (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();
$candidates    = $pdo->query('SELECT id, nomor_urut, nama, kelas, foto, slogan FROM candidates ORDER BY nomor_urut ASC, id ASC')->fetchAll();

// Aktivitas partisipasi terbaru diambil dari voter_participation (terpisah sepenuhnya dari tabel votes anonim)
$recentVotes = $pdo->query(
    'SELECT vt.nama, vt.kelas, vp.voted_at
     FROM voter_participation vp
     INNER JOIN voters vt ON vt.id = vp.voter_id
     ORDER BY vp.voted_at DESC, vp.id DESC
     LIMIT 8'
)->fetchAll();

// Statistik per kelas
$classStats = get_class_participation_stats($pdo);
$topClasses = [];
$highestPct = 0.0;
foreach ($classStats as $cs) {
    if ($cs['sudah_memilih'] > 0 && $cs['persentase'] > $highestPct) {
        $highestPct = $cs['persentase'];
    }
}
if ($highestPct > 0) {
    foreach ($classStats as $cs) {
        if ($cs['persentase'] === $highestPct && $cs['sudah_memilih'] > 0) {
            $topClasses[] = $cs['kelas'];
        }
    }
}

$pageTitle       = 'Dashboard Administrator';
$pageSubtitle    = 'Ringkasan statistik pemilih, partisipasi per kelas, dan jadwal pemilihan secara real-time.';
$activeMenu      = 'dashboard';
$pageStyles      = ['admin.css'];
$useCharts       = true;
$closeAdminShell = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<section class="stats-grid" aria-label="Statistik Pemilihan">
  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Total Pemilih</span>
      <span class="stat-icon stat-icon--navy"><?= icon('users', 20) ?></span>
    </div>
    <div class="stat-value"><?= e($totalPemilih) ?></div>
    <p class="stat-meta">Siswa terdaftar dalam DPT</p>
  </article>

  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Sudah Memilih</span>
      <span class="stat-icon stat-icon--success"><?= icon('user-check', 20) ?></span>
    </div>
    <div class="stat-value text-success"><?= e($sudahMemilih) ?></div>
    <p class="stat-meta">Tercatat pada partisipasi pemilih</p>
  </article>

  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Belum Memilih</span>
      <span class="stat-icon stat-icon--warning"><?= icon('clock', 20) ?></span>
    </div>
    <div class="stat-value"><?= e($belumMemilih) ?></div>
    <p class="stat-meta">Menunggu penyaluran hak pilih</p>
  </article>

  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Total Suara Anonim</span>
      <span class="stat-icon stat-icon--blue"><?= icon('vote', 20) ?></span>
    </div>
    <div class="stat-value"><?= e($totalSuara) ?></div>
    <p class="stat-meta">Tersimpan terpisah dari identitas pemilih</p>
  </article>

  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Persentase Partisipasi</span>
      <span class="stat-icon stat-icon--blue"><?= icon('chart', 20) ?></span>
    </div>
    <div class="stat-value"><?= e(number_format($partisipasi, 1)) ?>%</div>
    <div class="progress-bar" aria-hidden="true">
      <div class="progress-bar__fill" style="width: <?= e(min(100, $partisipasi)) ?>%"></div>
    </div>
  </article>

  <article class="stat-card">
    <div class="stat-card__head">
      <span class="stat-label">Status Efektif</span>
      <span class="stat-icon <?= $electionState['can_vote'] ? 'stat-icon--success' : 'stat-icon--danger' ?>">
        <?= icon($electionState['can_vote'] ? 'unlock' : 'lock', 20) ?>
      </span>
    </div>
    <div class="stat-value">
      <span class="badge badge--lg <?= e($electionState['badge_class']) ?>">
        <?= e($electionState['label']) ?>
      </span>
    </div>
    <p class="stat-meta">
      <a href="<?= e(app_url('admin/pengaturan.php')) ?>">Atur jadwal &amp; status &rarr;</a>
    </p>
  </article>
</section>

<section class="dashboard-grid">
  <!-- Grafik Partisipasi -->
  <article class="panel-card">
    <div class="panel-card__header">
      <div>
        <h2>Statistik Partisipasi Pemilih</h2>
        <p>Perbandingan siswa yang sudah memilih dan belum memilih</p>
      </div>
    </div>
    <div class="chart-container">
      <?php if ($totalPemilih === 0): ?>
        <div class="empty-state empty-state--compact">
          <?= icon('users', 32) ?>
          <p>Belum ada data pemilih untuk ditampilkan pada grafik.</p>
        </div>
      <?php else: ?>
        <canvas
          id="participationChart"
          aria-label="Grafik partisipasi pemilih"
          data-sudah="<?= e($sudahMemilih) ?>"
          data-belum="<?= e($belumMemilih) ?>"
        ></canvas>
      <?php endif; ?>
    </div>
  </article>

  <!-- Informasi Status & Jadwal Pemilihan -->
  <article class="panel-card">
    <div class="panel-card__header">
      <div>
        <h2>Informasi Status &amp; Jadwal Pemilihan</h2>
        <p>Zona Waktu: Asia/Jakarta (WIB)</p>
      </div>
    </div>
    <div class="status-overview">
      <div class="status-callout <?= $electionState['can_vote'] ? 'status-callout--open' : 'status-callout--closed' ?>">
        <div class="status-callout__icon">
          <?= icon($electionState['can_vote'] ? 'unlock' : 'lock', 22) ?>
        </div>
        <div>
          <strong><?= e($electionState['label']) ?></strong>
          <p><?= e($electionState['message']) ?></p>
        </div>
      </div>

      <div class="quick-metrics-list">
        <div class="quick-metric-row">
          <span>Jadwal Mulai</span>
          <strong><?= e(format_datetime_id($settings['waktu_mulai'])) ?></strong>
        </div>
        <div class="quick-metric-row">
          <span>Jadwal Selesai</span>
          <strong><?= e(format_datetime_id($settings['waktu_selesai'])) ?></strong>
        </div>
        <div class="quick-metric-row">
          <span>Jumlah Kandidat Terdaftar</span>
          <strong><?= e($totalKandidat) ?> Kandidat</strong>
        </div>
        <div class="quick-metric-row">
          <span>Kelas Partisipasi Tertinggi</span>
          <strong>
            <?= !empty($topClasses) ? e(implode(', ', $topClasses) . ' (' . number_format($highestPct, 1) . '%)') : 'Belum ada suara' ?>
          </strong>
        </div>
      </div>

      <div class="quick-actions-row">
        <a href="<?= e(app_url('admin/pengaturan.php')) ?>" class="btn btn--primary btn--sm">
          <?= icon('settings', 16) ?>
          <span>Pengaturan &amp; Jadwal</span>
        </a>
        <a href="<?= e(app_url('admin/import_export.php')) ?>" class="btn btn--surface btn--sm">
          <?= icon('file-spreadsheet', 16) ?>
          <span>Import / Export Excel</span>
        </a>
        <?php if ($settings['status_pemilihan'] === 'ditutup'): ?>
          <a href="<?= e(app_url('admin/laporan.php')) ?>" class="btn btn--outline btn--sm">
            <?= icon('printer', 16) ?>
            <span>Laporan PDF</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </article>
</section>

<!-- Ringkasan Statistik Per Kelas di Dashboard -->
<section class="panel-card">
  <div class="panel-card__header">
    <div>
      <h2>Statistik Partisipasi Per Kelas</h2>
      <p>Ringkasan tingkat keikutsertaan pemilih tiap kelas (tidak menampilkan pilihan kandidat)</p>
    </div>
    <a href="<?= e(app_url('admin/statistik_kelas.php')) ?>" class="btn btn--surface btn--sm">
      <?= icon('bar-chart', 16) ?>
      <span>Detail &amp; Grafik Kelas</span>
    </a>
  </div>

  <?php if (empty($classStats)): ?>
    <div class="empty-state empty-state--compact">
      <?= icon('users', 32) ?>
      <p>Belum ada data pemilih per kelas.</p>
    </div>
  <?php else: ?>
    <div tabindex="0" role="region" aria-label="Tabel ringkasan partisipasi per kelas" class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr>
            <th>Kelas</th>
            <th>Total Pemilih</th>
            <th>Sudah Memilih</th>
            <th>Belum Memilih</th>
            <th>Partisipasi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($classStats as $cs): ?>
            <tr>
              <td><strong><?= e($cs['kelas']) ?></strong></td>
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
  <?php endif; ?>
</section>

<section class="dashboard-grid">
  <!-- Aktivitas Partisipasi Terbaru -->
  <article class="panel-card">
    <div class="panel-card__header">
      <div>
        <h2>Aktivitas Partisipasi Terbaru</h2>
        <p>Dicatat dari tabel voter_participation (tanpa keterkaitan kandidat)</p>
      </div>
      <a href="<?= e(app_url('admin/pemilih.php')) ?>" class="btn btn--ghost btn--sm">Lihat Semua Pemilih</a>
    </div>

    <?php if (empty($recentVotes)): ?>
      <div class="empty-state empty-state--compact">
        <?= icon('clock', 32) ?>
        <p>Belum ada aktivitas partisipasi pemilih saat ini.</p>
      </div>
    <?php else: ?>
      <div tabindex="0" role="region" aria-label="Tabel aktivitas partisipasi pemilih" class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nama Siswa</th>
              <th>Kelas</th>
              <th>Waktu Memilih</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentVotes as $rv): ?>
              <tr>
                <td><strong><?= e($rv['nama']) ?></strong></td>
                <td><?= e($rv['kelas']) ?></td>
                <td><?= e(date('d M Y, H:i:s', strtotime($rv['voted_at']))) ?></td>
                <td><span class="badge badge--success">Sudah Memilih</span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </article>

  <!-- Ringkasan Kandidat -->
  <article class="panel-card">
    <div class="panel-card__header">
      <div>
        <h2>Ringkasan Kandidat</h2>
        <p>Daftar calon ketua organisasi yang terdaftar</p>
      </div>
      <a href="<?= e(app_url('admin/kandidat.php')) ?>" class="btn btn--ghost btn--sm">Kelola Kandidat</a>
    </div>

    <?php if (empty($candidates)): ?>
      <div class="empty-state empty-state--compact">
        <?= icon('award', 32) ?>
        <p>Belum ada kandidat terdaftar.</p>
      </div>
    <?php else: ?>
      <ul class="candidate-mini-list">
        <?php foreach ($candidates as $cand): ?>
          <li class="candidate-mini-item">
            <img
              src="<?= e(candidate_photo_url($cand['foto'])) ?>"
              alt="Foto <?= e($cand['nama']) ?>"
              class="candidate-mini-avatar"
              width="48"
              height="48"
            >
            <div class="candidate-mini-info">
              <strong>No. <?= e($cand['nomor_urut']) ?> — <?= e($cand['nama']) ?></strong>
              <span><?= e($cand['kelas']) ?><?= !empty($cand['slogan']) ? ' • ' . e($cand['slogan']) : '' ?></span>
            </div>
            <a href="<?= e(app_url('admin/edit_kandidat.php?id=' . (int) $cand['id'])) ?>" class="btn btn--ghost btn--sm">
              Edit
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </article>
</section>

<?php
require_once __DIR__ . '/../includes/footer.php';
