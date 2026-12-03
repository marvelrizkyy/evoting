<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$search      = trim((string) ($_GET['q'] ?? ''));
$filterKelas = trim((string) ($_GET['kelas'] ?? ''));
$filterStatus = (string) ($_GET['status'] ?? '');
if (!in_array($filterStatus, ['', 'sudah', 'belum'], true)) {
    $filterStatus = '';
}

$kelasList = $pdo->query('SELECT DISTINCT kelas FROM voters ORDER BY kelas ASC')->fetchAll(PDO::FETCH_COLUMN);

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(nama LIKE ? OR token LIKE ? OR rfid_uid LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($filterKelas !== '') {
    $where[]  = 'kelas = ?';
    $params[] = $filterKelas;
}

if ($filterStatus === 'sudah') {
    $where[] = '(status_memilih = 1 OR EXISTS (SELECT 1 FROM voter_participation vp WHERE vp.voter_id = voters.id))';
} elseif ($filterStatus === 'belum') {
    $where[] = '(status_memilih = 0 AND NOT EXISTS (SELECT 1 FROM voter_participation vp WHERE vp.voter_id = voters.id))';
}

$sql = 'SELECT id, nama, kelas, token, rfid_uid, status_memilih FROM voters';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY kelas ASC, nama ASC, id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$voters = $stmt->fetchAll();

$pageTitle       = 'Manajemen Data Pemilih';
$pageSubtitle    = 'Kelola daftar pemilih tetap (DPT), token unik, status RFID, dan status memilih.';
$activeMenu      = 'pemilih';
$pageStyles      = ['admin.css'];
$closeAdminShell = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-toolbar page-toolbar--wrap">
  <search class="search-box search-box--grow">
    <form method="GET" action="<?= e(app_url('admin/pemilih.php')) ?>" class="search-form search-form--wrap">
      <label for="search-pemilih" class="visually-hidden">Cari siswa pemilih</label>
      <div class="search-input-wrap">
        <?= icon('search', 18) ?>
        <input
          type="search"
          id="search-pemilih"
          name="q"
          class="form-control"
          value="<?= e($search) ?>"
          placeholder="Cari nama, token, atau UID RFID..."
        >
      </div>

      <label for="filter-kelas" class="visually-hidden">Filter berdasarkan kelas</label>
      <select id="filter-kelas" name="kelas" class="form-control form-control--select">
        <option value="">Semua Kelas</option>
        <?php foreach ($kelasList as $kls): ?>
          <option value="<?= e($kls) ?>" <?= $filterKelas === $kls ? 'selected' : '' ?>>
            <?= e($kls) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label for="filter-status" class="visually-hidden">Filter status memilih</label>
      <select id="filter-status" name="status" class="form-control form-control--select">
        <option value="">Semua Status</option>
        <option value="sudah" <?= $filterStatus === 'sudah' ? 'selected' : '' ?>>Sudah Memilih</option>
        <option value="belum" <?= $filterStatus === 'belum' ? 'selected' : '' ?>>Belum Memilih</option>
      </select>

      <button type="submit" class="btn btn--surface">Filter</button>
      <?php if ($search !== '' || $filterKelas !== '' || $filterStatus !== ''): ?>
        <a href="<?= e(app_url('admin/pemilih.php')) ?>" class="btn btn--ghost">Reset</a>
      <?php endif; ?>
    </form>
  </search>

  <div class="toolbar-actions">
    <a href="<?= e(app_url('admin/import_export.php')) ?>" class="btn btn--surface">
      <?= icon('upload', 18) ?>
      <span>Import Excel</span>
    </a>
    <a href="<?= e(app_url('admin/export_pemilih.php?' . http_build_query(array_filter([
      'kelas' => $filterKelas,
      'status' => $filterStatus,
    ], static fn ($value) => $value !== '')))) ?>" class="btn btn--surface">
      <?= icon('download', 18) ?>
      <span>Export Excel</span>
    </a>
    <a href="<?= e(app_url('admin/daftar_rfid.php')) ?>" class="btn btn--surface">
      <?= icon('rfid', 18) ?>
      <span>Daftar RFID</span>
    </a>
    <a href="<?= e(app_url('admin/tambah_pemilih.php')) ?>" class="btn btn--primary">
      <?= icon('plus', 18) ?>
      <span>Tambah Siswa</span>
    </a>
  </div>
</div>

<div class="panel-card">
  <?php if (empty($voters)): ?>
    <div class="empty-state">
      <?= icon('users', 44) ?>
      <h3><?= ($search !== '' || $filterKelas !== '') ? 'Pemilih Tidak Ditemukan' : 'Belum Ada Data Pemilih' ?></h3>
      <p>
        <?= ($search !== '' || $filterKelas !== '')
          ? 'Coba ubah kata kunci pencarian atau pilih filter kelas lain.'
          : 'Tambahkan data siswa pemilih beserta token unik dan opsional kartu RFID.' ?>
      </p>
      <?php if ($search === '' && $filterKelas === ''): ?>
        <a href="<?= e(app_url('admin/tambah_pemilih.php')) ?>" class="btn btn--primary">
          <?= icon('plus', 18) ?>
          <span>Tambah Siswa Pertama</span>
        </a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div tabindex="0" role="region" aria-label="Tabel data siswa pemilih" class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Siswa</th>
            <th>Kelas</th>
            <th>Token</th>
            <th>Status RFID</th>
            <th>Status Memilih</th>
            <th class="col-actions">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($voters as $idx => $voter): ?>
            <?php $hasRfid = !empty($voter['rfid_uid']); ?>
            <?php $hasVoted = (int) $voter['status_memilih'] === 1; ?>
            <tr>
              <td><?= e($idx + 1) ?></td>
              <td><strong><?= e($voter['nama']) ?></strong></td>
              <td><?= e($voter['kelas']) ?></td>
              <td>
                <code class="token-pill"><?= e($voter['token']) ?></code>
              </td>
              <td>
                <?php if ($hasRfid): ?>
                  <span class="badge badge--success">Terdaftar</span>
                  <small class="uid-subtext"><?= e($voter['rfid_uid']) ?></small>
                <?php else: ?>
                  <span class="badge badge--neutral">Belum Terdaftar</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($hasVoted): ?>
                  <span class="badge badge--success">Sudah Memilih</span>
                <?php else: ?>
                  <span class="badge badge--warning">Belum Memilih</span>
                <?php endif; ?>
              </td>
              <td class="col-actions">
                <div class="table-action-group">
                  <form method="POST" action="<?= e(app_url('admin/buat_token.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="voter_id" value="<?= (int) $voter['id'] ?>">
                    <button
                      type="submit"
                      class="btn btn--ghost btn--xs"
                      title="Generate token baru untuk <?= e($voter['nama']) ?>"
                    >
                      <?= icon('refresh', 14) ?>
                      <span>Token Baru</span>
                    </button>
                  </form>

                  <a
                    href="<?= e(app_url('admin/daftar_rfid.php?voter_id=' . (int) $voter['id'])) ?>"
                    class="btn btn--ghost btn--xs"
                    title="Daftarkan atau ubah RFID"
                  >
                    <?= icon('rfid', 14) ?>
                    <span>RFID</span>
                  </a>

                  <a
                    href="<?= e(app_url('admin/edit_pemilih.php?id=' . (int) $voter['id'])) ?>"
                    class="btn btn--surface btn--xs"
                  >
                    <?= icon('edit', 14) ?>
                    <span>Edit</span>
                  </a>

                  <button
                    type="button"
                    class="btn btn--danger-outline btn--xs"
                    data-confirm-delete
                    data-dialog-id="dialog-hapus-pemilih"
                    data-item-id="<?= (int) $voter['id'] ?>"
                    data-item-name="<?= e($voter['nama']) ?> (<?= e($voter['kelas']) ?>)"
                  >
                    <?= icon('trash', 14) ?>
                    <span>Hapus</span>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Dialog Konfirmasi Hapus Pemilih -->
<dialog id="dialog-hapus-pemilih" class="modal-dialog" aria-labelledby="hapus-pemilih-title" closedby="any">
  <div class="modal-card">
    <div class="modal-header">
      <span class="modal-icon modal-icon--danger"><?= icon('trash', 22) ?></span>
      <div>
        <h1 id="hapus-pemilih-title" class="modal-title">Hapus Data Pemilih?</h1>
        <p class="modal-subtitle">Pastikan siswa ini memang perlu dihapus dari daftar pemilih.</p>
      </div>
    </div>

    <p class="modal-body-text">
      Anda yakin ingin menghapus data pemilih <strong data-confirm-name></strong>?
    </p>

    <form method="POST" action="<?= e(app_url('admin/hapus_pemilih.php')) ?>" class="modal-actions" data-submit-lock>
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="" data-confirm-id>
      <button type="button" class="btn btn--surface" data-dialog-close autofocus>Batalkan</button>
      <button type="submit" class="btn btn--danger">Ya, Hapus Pemilih</button>
    </form>
  </div>
</dialog>

<?php
require_once __DIR__ . '/../includes/footer.php';
