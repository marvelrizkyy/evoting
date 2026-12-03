<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$id || $id < 1) {
    set_flash('error', 'ID pemilih tidak valid.');
    redirect('admin/pemilih.php');
}

$voter = get_voter_by_id($pdo, $id);
if (!$voter) {
    set_flash('error', 'Data pemilih tidak ditemukan.');
    redirect('admin/pemilih.php');
}

$errors = [];
$form = [
    'nama'     => $voter['nama'],
    'kelas'    => $voter['kelas'],
    'token'    => $voter['token'],
    'rfid_uid' => (string) ($voter['rfid_uid'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $form['nama']     = trim((string) ($_POST['nama'] ?? ''));
        $form['kelas']    = trim((string) ($_POST['kelas'] ?? ''));
        $form['token']    = strtoupper(trim((string) ($_POST['token'] ?? '')));
        $form['rfid_uid'] = strtoupper(trim((string) ($_POST['rfid_uid'] ?? '')));

        if ($form['nama'] === '' || mb_strlen($form['nama']) > 100) {
            $errors[] = 'Nama siswa wajib diisi (maksimal 100 karakter).';
        }
        if ($form['kelas'] === '' || mb_strlen($form['kelas']) > 30) {
            $errors[] = 'Kelas siswa wajib diisi (maksimal 30 karakter).';
        }
        if ($form['token'] === '' || mb_strlen($form['token']) > 50) {
            $errors[] = 'Token wajib diisi (maksimal 50 karakter).';
        }

        $rfidToSave = $form['rfid_uid'] !== '' ? $form['rfid_uid'] : null;
        if ($rfidToSave !== null && mb_strlen($rfidToSave) > 100) {
            $errors[] = 'UID RFID maksimal 100 karakter.';
        }

        if (empty($errors)) {
            $chkToken = $pdo->prepare('SELECT id FROM voters WHERE token = ? AND id != ? LIMIT 1');
            $chkToken->execute([$form['token'], $id]);
            if ($chkToken->fetch()) {
                $errors[] = 'Token "' . $form['token'] . '" sudah digunakan oleh pemilih lain.';
            }

            if ($rfidToSave !== null) {
                $chkRfid = $pdo->prepare('SELECT nama FROM voters WHERE rfid_uid = ? AND id != ? LIMIT 1');
                $chkRfid->execute([$rfidToSave, $id]);
                $owner = $chkRfid->fetch();
                if ($owner) {
                    $errors[] = 'UID RFID "' . $rfidToSave . '" sudah digunakan oleh ' . $owner['nama'] . '.';
                }
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'UPDATE voters
                 SET nama = ?, kelas = ?, token = ?, rfid_uid = ?
                 WHERE id = ?'
            );
            $stmt->execute([$form['nama'], $form['kelas'], $form['token'], $rfidToSave, $id]);

            set_flash('success', 'Data pemilih "' . $form['nama'] . '" berhasil diperbarui.');
            redirect('admin/pemilih.php');
        }
    }
}

$pageTitle       = 'Edit Data Pemilih';
$pageSubtitle    = 'Perbarui identitas, token, atau UID kartu RFID siswa.';
$activeMenu      = 'pemilih';
$pageStyles      = ['admin.css'];
$closeAdminShell = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="form-page-header">
  <a href="<?= e(app_url('admin/pemilih.php')) ?>" class="btn btn--surface btn--sm">
    <?= icon('arrow-left', 16) ?>
    <span>Kembali ke Data Pemilih</span>
  </a>
</div>

<div class="panel-card form-panel form-panel--narrow">
  <div class="voter-status-strip">
    <span>Status Hak Pilih Saat Ini:</span>
    <?php if ((int) $voter['status_memilih'] === 1): ?>
      <span class="badge badge--success">Sudah Memilih</span>
    <?php else: ?>
      <span class="badge badge--warning">Belum Memilih</span>
    <?php endif; ?>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert--danger" role="alert">
      <?= icon('alert', 18) ?>
      <div>
        <strong>Gagal memperbarui data pemilih:</strong>
        <ul class="error-list">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= e(app_url('admin/edit_pemilih.php?id=' . $id)) ?>" class="crud-form" data-submit-lock>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="form-row-2">
      <div class="form-group">
        <label for="nama">Nama Lengkap Siswa <span class="req" aria-hidden="true">*</span></label>
        <input
          type="text"
          id="nama"
          name="nama"
          class="form-control"
          maxlength="100"
          value="<?= e($form['nama']) ?>"
          required
        >
      </div>

      <div class="form-group">
        <label for="kelas">Kelas <span class="req" aria-hidden="true">*</span></label>
        <input
          type="text"
          id="kelas"
          name="kelas"
          class="form-control"
          maxlength="30"
          value="<?= e($form['kelas']) ?>"
          required
        >
      </div>
    </div>

    <div class="form-group">
      <label for="token">Token Pemilih <span class="req" aria-hidden="true">*</span></label>
      <div class="input-with-action">
        <input
          type="text"
          id="token"
          name="token"
          class="form-control form-control--mono"
          maxlength="50"
          value="<?= e($form['token']) ?>"
          autocorrect="off"
          autocapitalize="characters"
          spellcheck="false"
          required
        >
        <button
          type="button"
          class="btn btn--surface"
          data-generate-token="#token"
          data-endpoint="<?= e(app_url('admin/buat_token.php?format=json')) ?>"
        >
          <?= icon('refresh', 16) ?>
          <span>Generate</span>
        </button>
      </div>
    </div>

    <div class="form-group">
      <label for="rfid_uid">UID Kartu RFID <span class="optional-tag">(Opsional)</span></label>
      <input
        type="text"
        id="rfid_uid"
        name="rfid_uid"
        class="form-control form-control--mono"
        maxlength="100"
        value="<?= e($form['rfid_uid']) ?>"
        autocorrect="off"
        autocapitalize="characters"
        spellcheck="false"
        placeholder="Kosongkan untuk menghapus tautan kartu RFID"
      >
    </div>

    <div class="form-actions">
      <a href="<?= e(app_url('admin/pemilih.php')) ?>" class="btn btn--surface">Batal</a>
      <button type="submit" class="btn btn--primary">
        <?= icon('check', 18) ?>
        <span>Simpan Perubahan</span>
      </button>
    </div>
  </form>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
