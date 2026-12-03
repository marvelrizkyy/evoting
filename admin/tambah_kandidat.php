<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$errors = [];
$nextNumber = (int) $pdo->query('SELECT COALESCE(MAX(nomor_urut), 0) + 1 FROM candidates')->fetchColumn();

$form = [
    'nomor_urut'            => (string) $nextNumber,
    'nama'                  => '',
    'kelas'                 => '',
    'slogan'                => '',
    'biodata'               => '',
    'visi'                  => '',
    'misi'                  => '',
    'pengalaman_organisasi' => '',
    'prestasi'              => '',
    'program_kerja'         => '',
    'video_url'             => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        foreach (array_keys($form) as $field) {
            $form[$field] = trim((string) ($_POST[$field] ?? ''));
        }

        $nomorUrut = filter_var($form['nomor_urut'], FILTER_VALIDATE_INT);
        if ($nomorUrut === false || $nomorUrut < 1) {
            $errors[] = 'Nomor urut harus berupa bilangan bulat positif (minimal 1).';
        }
        if ($form['nama'] === '' || mb_strlen($form['nama']) > 100) {
            $errors[] = 'Nama kandidat wajib diisi (maksimal 100 karakter).';
        }
        if ($form['kelas'] === '' || mb_strlen($form['kelas']) > 30) {
            $errors[] = 'Kelas kandidat wajib diisi (maksimal 30 karakter).';
        }
        if (mb_strlen($form['slogan']) > 255) {
            $errors[] = 'Slogan maksimal 255 karakter.';
        }
        if ($form['visi'] === '') {
            $errors[] = 'Visi kandidat wajib diisi.';
        }
        if ($form['misi'] === '') {
            $errors[] = 'Misi kandidat wajib diisi.';
        }
        if ($form['video_url'] !== '') {
            if (mb_strlen($form['video_url']) > 500 || !filter_var($form['video_url'], FILTER_VALIDATE_URL)) {
                $errors[] = 'Tautan video perkenalan harus berupa URL yang valid (https://...).';
            } else {
                $scheme = strtolower((string) parse_url($form['video_url'], PHP_URL_SCHEME));
                if (!in_array($scheme, ['http', 'https'], true)) {
                    $errors[] = 'Tautan video harus menggunakan protokol http atau https.';
                }
            }
        }

        if (empty($errors)) {
            $checkNum = $pdo->prepare('SELECT id FROM candidates WHERE nomor_urut = ? LIMIT 1');
            $checkNum->execute([$nomorUrut]);
            if ($checkNum->fetch()) {
                $errors[] = 'Nomor urut ' . $nomorUrut . ' sudah digunakan oleh kandidat lain.';
            }
        }

        $uploadedFilename = null;
        if (empty($errors)) {
            if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $upload = upload_candidate_photo($_FILES['foto']);
                if (!$upload['ok']) {
                    $errors[] = $upload['error'] ?? 'Gagal mengunggah foto.';
                } else {
                    $uploadedFilename = $upload['filename'];
                }
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO candidates
                 (nomor_urut, nama, kelas, foto, visi, misi, biodata, pengalaman_organisasi, prestasi, program_kerja, slogan, video_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $nomorUrut,
                $form['nama'],
                $form['kelas'],
                $uploadedFilename,
                $form['visi'],
                $form['misi'],
                $form['biodata'] !== '' ? $form['biodata'] : null,
                $form['pengalaman_organisasi'] !== '' ? $form['pengalaman_organisasi'] : null,
                $form['prestasi'] !== '' ? $form['prestasi'] : null,
                $form['program_kerja'] !== '' ? $form['program_kerja'] : null,
                $form['slogan'] !== '' ? $form['slogan'] : null,
                $form['video_url'] !== '' ? $form['video_url'] : null,
            ]);

            set_flash('success', 'Kandidat "' . $form['nama'] . '" beserta profil lengkapnya berhasil ditambahkan.');
            redirect('admin/kandidat.php');
        }
    }
}

$pageTitle       = 'Tambah Kandidat';
$pageSubtitle    = 'Daftarkan calon ketua organisasi lengkap dengan profil, program kerja, dan foto.';
$activeMenu      = 'kandidat';
$pageStyles      = ['admin.css'];
$closeAdminShell = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="form-page-header">
  <a href="<?= e(app_url('admin/kandidat.php')) ?>" class="btn btn--surface btn--sm">
    <?= icon('arrow-left', 16) ?>
    <span>Kembali ke Daftar Kandidat</span>
  </a>
</div>

<div class="panel-card form-panel">
  <?php if (!empty($errors)): ?>
    <div class="alert alert--danger" role="alert">
      <?= icon('alert', 18) ?>
      <div>
        <strong>Gagal menyimpan kandidat:</strong>
        <ul class="error-list">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= e(app_url('admin/tambah_kandidat.php')) ?>" enctype="multipart/form-data" class="crud-form" data-submit-lock>
    <?= csrf_field() ?>

    <div class="form-split">
      <div class="form-main-fields">
        <div class="form-row-2">
          <div class="form-group">
            <label for="nomor_urut">Nomor Urut <span class="req" aria-hidden="true">*</span></label>
            <input type="number" id="nomor_urut" name="nomor_urut" class="form-control" min="1" value="<?= e($form['nomor_urut']) ?>" required>
          </div>

          <div class="form-group">
            <label for="kelas">Kelas <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="kelas" name="kelas" class="form-control" maxlength="30" value="<?= e($form['kelas']) ?>" placeholder="Contoh: XI RPL 1" required>
          </div>
        </div>

        <div class="form-group">
          <label for="nama">Nama Lengkap Kandidat <span class="req" aria-hidden="true">*</span></label>
          <input type="text" id="nama" name="nama" class="form-control" maxlength="100" value="<?= e($form['nama']) ?>" placeholder="Masukkan nama lengkap kandidat" required>
        </div>

        <div class="form-group">
          <label for="slogan">Slogan / Tagline <span class="optional-tag">(Opsional)</span></label>
          <input type="text" id="slogan" name="slogan" class="form-control" maxlength="255" value="<?= e($form['slogan']) ?>" placeholder="Contoh: Bersama Membangun Organisasi Inovatif">
        </div>

        <div class="form-group">
          <label for="biodata">Biodata Singkat</label>
          <textarea id="biodata" name="biodata" class="form-control" rows="3" placeholder="Latar belakang singkat, minat, dan kepribadian kandidat..."><?= e($form['biodata']) ?></textarea>
        </div>

        <div class="form-row-2">
          <div class="form-group">
            <label for="visi">Visi <span class="req" aria-hidden="true">*</span></label>
            <textarea id="visi" name="visi" class="form-control" rows="4" placeholder="Tuliskan visi kandidat..." required><?= e($form['visi']) ?></textarea>
          </div>

          <div class="form-group">
            <label for="misi">Misi <span class="req" aria-hidden="true">*</span></label>
            <textarea id="misi" name="misi" class="form-control" rows="4" placeholder="Tuliskan poin-poin misi kandidat..." required><?= e($form['misi']) ?></textarea>
          </div>
        </div>

        <div class="form-group">
          <label for="program_kerja">Program Kerja Unggulan</label>
          <textarea id="program_kerja" name="program_kerja" class="form-control" rows="4" placeholder="Daftar program kerja unggulan yang ditawarkan..."><?= e($form['program_kerja']) ?></textarea>
        </div>

        <div class="form-row-2">
          <div class="form-group">
            <label for="pengalaman_organisasi">Pengalaman Organisasi</label>
            <textarea id="pengalaman_organisasi" name="pengalaman_organisasi" class="form-control" rows="3" placeholder="Riwayat kepengurusan atau keaktifan organisasi..."><?= e($form['pengalaman_organisasi']) ?></textarea>
          </div>

          <div class="form-group">
            <label for="prestasi">Prestasi</label>
            <textarea id="prestasi" name="prestasi" class="form-control" rows="3" placeholder="Daftar penghargaan atau prestasi akademik/non-akademik..."><?= e($form['prestasi']) ?></textarea>
          </div>
        </div>

        <div class="form-group">
          <label for="video_url">Tautan Video Perkenalan <span class="optional-tag">(Opsional)</span></label>
          <input type="url" id="video_url" name="video_url" class="form-control" maxlength="500" value="<?= e($form['video_url']) ?>" placeholder="https://www.youtube.com/watch?v=...">
          <span class="form-hint">Masukkan link YouTube atau URL video perkenalan kandidat.</span>
        </div>
      </div>

      <div class="form-side-upload">
        <div class="form-group">
          <label for="foto">Foto Kandidat</label>
          <div class="photo-preview-box">
            <img id="photo-preview" src="<?= e(app_url('assets/img/default-candidate.svg')) ?>" alt="Preview foto kandidat">
          </div>
          <input type="file" id="foto" name="foto" class="form-control form-control--file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-photo-input="#photo-preview" aria-describedby="foto-help">
          <span id="foto-help" class="form-hint">Format yang didukung: JPG, JPEG, atau PNG (maksimal 2 MB).</span>
        </div>
      </div>
    </div>

    <div class="form-actions">
      <a href="<?= e(app_url('admin/kandidat.php')) ?>" class="btn btn--surface">Batal</a>
      <button type="submit" class="btn btn--primary">
        <?= icon('check', 18) ?>
        <span>Simpan Kandidat</span>
      </button>
    </div>
  </form>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
