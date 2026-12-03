<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$search = trim((string) ($_GET['q'] ?? ''));
$totalAll = (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();

if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $pdo->prepare(
        'SELECT c.id, c.nomor_urut, c.nama, c.kelas, c.foto, c.visi, c.misi, c.slogan, c.program_kerja,
                (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) AS jumlah_suara
         FROM candidates c
         WHERE c.nama LIKE ? OR c.kelas LIKE ? OR CAST(c.nomor_urut AS CHAR) LIKE ?
         ORDER BY c.nomor_urut ASC, c.id ASC'
    );
    $stmt->execute([$like, $like, $like]);
    $candidates = $stmt->fetchAll();
} else {
    $candidates = $pdo->query(
        'SELECT c.id, c.nomor_urut, c.nama, c.kelas, c.foto, c.visi, c.misi, c.slogan, c.program_kerja,
                (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) AS jumlah_suara
         FROM candidates c
         ORDER BY c.nomor_urut ASC, c.id ASC'
    )->fetchAll();
}

$pageTitle       = 'Manajemen Kandidat';
$pageSubtitle    = 'Kelola profil lengkap calon ketua organisasi, foto, visi, misi, dan program kerja.';
$activeMenu      = 'kandidat';
$pageStyles      = ['admin.css'];
$closeAdminShell = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-toolbar">
  <search class="search-box">
    <form method="GET" action="<?= e(app_url('admin/kandidat.php')) ?>" class="search-form">
      <label for="search-kandidat" class="visually-hidden">Cari kandidat</label>
      <div class="search-input-wrap">
        <?= icon('search', 18) ?>
        <input
          type="search"
          id="search-kandidat"
          name="q"
          class="form-control"
          value="<?= e($search) ?>"
          placeholder="Cari nama, kelas, atau nomor urut..."
        >
      </div>
      <button type="submit" class="btn btn--surface">Cari</button>
      <?php if ($search !== ''): ?>
        <a href="<?= e(app_url('admin/kandidat.php')) ?>" class="btn btn--ghost">Reset</a>
      <?php endif; ?>
    </form>
  </search>

  <div class="toolbar-actions">
    <a href="<?= e(app_url('admin/export_kandidat.php')) ?>" class="btn btn--surface">
      <?= icon('download', 18) ?>
      <span>Export Excel</span>
    </a>
    <a href="<?= e(app_url('admin/tambah_kandidat.php')) ?>" class="btn btn--primary">
      <?= icon('plus', 18) ?>
      <span>Tambah Kandidat</span>
    </a>
  </div>
</div>

<?php if ($totalAll < 3): ?>
  <div class="alert alert--warning" role="status">
    <?= icon('alert', 18) ?>
    <span>Saat ini baru terdapat <strong><?= e($totalAll) ?> kandidat</strong>. Sesuai ketentuan pemilihan, disarankan minimal <strong>3 kandidat</strong> terdaftar.</span>
  </div>
<?php endif; ?>

<?php if (empty($candidates)): ?>
  <div class="panel-card">
    <div class="empty-state">
      <?= icon('award', 44) ?>
      <h3><?= $search !== '' ? 'Kandidat Tidak Ditemukan' : 'Belum Ada Data Kandidat' ?></h3>
      <p>
        <?= $search !== ''
          ? 'Tidak ada kandidat yang cocok dengan kata kunci "' . e($search) . '".'
          : 'Tambahkan minimal 3 kandidat ketua organisasi sebelum pemilihan dimulai.' ?>
      </p>
      <?php if ($search === ''): ?>
        <a href="<?= e(app_url('admin/tambah_kandidat.php')) ?>" class="btn btn--primary">
          <?= icon('plus', 18) ?>
          <span>Tambah Kandidat Pertama</span>
        </a>
      <?php endif; ?>
    </div>
  </div>
<?php else: ?>
  <div class="candidate-admin-grid">
    <?php foreach ($candidates as $cand): ?>
      <article class="candidate-admin-card">
        <div class="candidate-admin-card__media">
          <img
            src="<?= e(candidate_photo_url($cand['foto'])) ?>"
            alt="Foto <?= e($cand['nama']) ?>"
            loading="lazy"
          >
          <span class="candidate-number-pill">No. Urut <?= e($cand['nomor_urut']) ?></span>
        </div>

        <div class="candidate-admin-card__body">
          <div class="candidate-admin-card__head">
            <h3><?= e($cand['nama']) ?></h3>
            <span class="badge badge--neutral"><?= e($cand['kelas']) ?></span>
          </div>

          <?php if (!empty($cand['slogan'])): ?>
            <p class="candidate-slogan-quote">&ldquo;<?= e($cand['slogan']) ?>&rdquo;</p>
          <?php endif; ?>

          <div class="candidate-vision-block">
            <strong>Visi</strong>
            <p><?= nl2br(e($cand['visi'])) ?></p>
          </div>

          <div class="candidate-vision-block">
            <strong>Misi</strong>
            <p><?= nl2br(e($cand['misi'])) ?></p>
          </div>

          <?php if (!empty($cand['program_kerja'])): ?>
            <div class="candidate-vision-block">
              <strong>Program Kerja</strong>
              <p><?= nl2br(e($cand['program_kerja'])) ?></p>
            </div>
          <?php endif; ?>
        </div>

        <div class="candidate-admin-card__actions">
          <a href="<?= e(app_url('admin/edit_kandidat.php?id=' . (int) $cand['id'])) ?>" class="btn btn--surface btn--sm">
            <?= icon('edit', 16) ?>
            <span>Edit Profil</span>
          </a>

          <button
            type="button"
            class="btn btn--danger-outline btn--sm"
            data-confirm-delete
            data-dialog-id="dialog-hapus-kandidat"
            data-item-id="<?= (int) $cand['id'] ?>"
            data-item-name="No. <?= e($cand['nomor_urut']) ?> — <?= e($cand['nama']) ?>"
            data-has-votes="<?= (int) $cand['jumlah_suara'] > 0 ? '1' : '0' ?>"
          >
            <?= icon('trash', 16) ?>
            <span>Hapus</span>
          </button>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Dialog Konfirmasi Hapus Kandidat -->
<dialog id="dialog-hapus-kandidat" class="modal-dialog" aria-labelledby="hapus-kandidat-title" closedby="any">
  <div class="modal-card">
    <div class="modal-header">
      <span class="modal-icon modal-icon--danger"><?= icon('trash', 22) ?></span>
      <div>
        <h1 id="hapus-kandidat-title" class="modal-title">Hapus Kandidat?</h1>
        <p class="modal-subtitle">Tindakan ini akan menghapus data kandidat dan foto terkait secara permanen.</p>
      </div>
    </div>

    <p class="modal-body-text">
      Anda yakin ingin menghapus kandidat <strong data-confirm-name></strong>?
    </p>

    <form method="POST" action="<?= e(app_url('admin/hapus_kandidat.php')) ?>" class="modal-actions" data-submit-lock>
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="" data-confirm-id>
      <button type="button" class="btn btn--surface" data-dialog-close autofocus>Batalkan</button>
      <button type="submit" class="btn btn--danger">Ya, Hapus Kandidat</button>
    </form>
  </div>
</dialog>

<?php
require_once __DIR__ . '/../includes/footer.php';
