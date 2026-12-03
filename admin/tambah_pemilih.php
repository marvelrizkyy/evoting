<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$errors = [];
$form = [
    'nama'     => '',
    'kelas'    => '',
    'token'    => generate_unique_token($pdo),
    'rfid_uid' => '',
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
        if ($form['token'] === '') {
            $form['token'] = generate_unique_token($pdo);
        } elseif (mb_strlen($form['token']) > 50) {
            $errors[] = 'Token maksimal 50 karakter.';
        }

        $rfidToSave = $form['rfid_uid'] !== '' ? $form['rfid_uid'] : null;
        if ($rfidToSave !== null && mb_strlen($rfidToSave) > 100) {
            $errors[] = 'UID RFID maksimal 100 karakter.';
        }

        if (empty($errors)) {
            $chkToken = $pdo->prepare('SELECT id FROM voters WHERE token = ? LIMIT 1');
            $chkToken->execute([$form['token']]);
            if ($chkToken->fetch()) {
                $errors[] = 'Token "' . $form['token'] . '" sudah digunakan oleh siswa lain.';
            }

            if ($rfidToSave !== null) {
                $chkRfid = $pdo->prepare('SELECT nama FROM voters WHERE rfid_uid = ? LIMIT 1');
                $chkRfid->execute([$rfidToSave]);
                $owner = $chkRfid->fetch();
                if ($owner) {
                    $errors[] = 'UID RFID "' . $rfidToSave . '" sudah terdaftar atas nama ' . $owner['nama'] . '.';
                }
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO voters (nama, kelas, token, rfid_uid, status_memilih)
                 VALUES (?, ?, ?, ?, 0)'
            );
            $stmt->execute([$form['nama'], $form['kelas'], $form['token'], $rfidToSave]);

            set_flash('success', 'Pemilih "' . $form['nama'] . '" berhasil ditambahkan dengan token ' . $form['token'] . '.');
            redirect('admin/pemilih.php');
        }
    }
}

$pageTitle       = 'Tambah Pemilih';
$pageSubtitle    = 'Daftarkan satu akun siswa pemilih yang mendukung login Token dan RFID.';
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
  <?php if (!empty($errors)): ?>
    <div class="alert alert--danger" role="alert">
      <?= icon('alert', 18) ?>
      <div>
        <strong>Gagal menyimpan data pemilih:</strong>
        <ul class="error-list">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= e(app_url('admin/tambah_pemilih.php')) ?>" class="crud-form" data-submit-lock>
    <?= csrf_field() ?>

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
          placeholder="Contoh: Ahmad Fauzan"
          required
          autofocus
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
          placeholder="Contoh: XII RPL 1"
          required
        >
      </div>
    </div>

    <div class="form-group">
      <label for="token">Token Pemilih (Unik) <span class="req" aria-hidden="true">*</span></label>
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
      <span class="form-hint">Token otomatis dibuat unik. Anda juga dapat mengklik Generate untuk membuat kode baru.</span>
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
        placeholder="Tempelkan kartu RFID atau kosongkan jika hanya pakai token"
      >
      <span class="form-hint">Boleh dikosongkan dan didaftarkan nanti melalui menu Pendaftaran RFID.</span>
    </div>

    <div class="form-actions">
      <a href="<?= e(app_url('admin/pemilih.php')) ?>" class="btn btn--surface">Batal</a>
      <button type="submit" class="btn btn--primary">
        <?= icon('check', 18) ?>
        <span>Simpan Pemilih</span>
      </button>
    </div>
  </form>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
