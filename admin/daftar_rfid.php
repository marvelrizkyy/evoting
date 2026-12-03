<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$selectedVoterId = filter_input(INPUT_GET, 'voter_id', FILTER_VALIDATE_INT) ?: 0;
$rfidInput       = '';
$errorMsg        = '';

// Endpoint cek cepat duplikasi UID (opsional via fetch)
if (($_GET['check_uid'] ?? '') !== '') {
    header('Content-Type: application/json; charset=utf-8');
    $uidToCheck = strtoupper(trim((string) $_GET['check_uid']));
    $excludeId  = filter_input(INPUT_GET, 'exclude_id', FILTER_VALIDATE_INT) ?: 0;
    $stmtChk = $pdo->prepare('SELECT id, nama, kelas FROM voters WHERE rfid_uid = ? AND id != ? LIMIT 1');
    $stmtChk->execute([$uidToCheck, $excludeId]);
    $owner = $stmtChk->fetch();
    echo json_encode([
        'used'  => (bool) $owner,
        'owner' => $owner ? ($owner['nama'] . ' (' . $owner['kelas'] . ')') : null,
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $action = (string) ($_POST['action'] ?? 'save');

        if ($action === 'unlink') {
            $unlinkId = filter_input(INPUT_POST, 'voter_id', FILTER_VALIDATE_INT) ?: 0;
            $voter = $unlinkId > 0 ? get_voter_by_id($pdo, $unlinkId) : null;
            if (!$voter) {
                $errorMsg = 'Data siswa tidak ditemukan.';
            } else {
                $stmt = $pdo->prepare('UPDATE voters SET rfid_uid = NULL WHERE id = ?');
                $stmt->execute([$unlinkId]);
                set_flash('info', 'Tautan kartu RFID untuk ' . $voter['nama'] . ' berhasil dilepas.');
                redirect('admin/daftar_rfid.php');
            }
        } else {
            $selectedVoterId = filter_input(INPUT_POST, 'voter_id', FILTER_VALIDATE_INT) ?: 0;
            $rfidInput       = strtoupper(trim((string) ($_POST['rfid_uid'] ?? '')));

            if ($selectedVoterId < 1) {
                $errorMsg = 'Silakan pilih siswa terlebih dahulu.';
            } elseif ($rfidInput === '') {
                $errorMsg = 'UID kartu RFID wajib diisi atau dipindai.';
            } elseif (mb_strlen($rfidInput) > 100) {
                $errorMsg = 'UID kartu RFID maksimal 100 karakter.';
            } else {
                $voter = get_voter_by_id($pdo, $selectedVoterId);
                if (!$voter) {
                    $errorMsg = 'Data siswa tidak ditemukan.';
                } else {
                    $chk = $pdo->prepare('SELECT id, nama, kelas FROM voters WHERE rfid_uid = ? AND id != ? LIMIT 1');
                    $chk->execute([$rfidInput, $selectedVoterId]);
                    $conflict = $chk->fetch();

                    if ($conflict) {
                        $errorMsg = 'UID RFID "' . $rfidInput . '" sudah digunakan oleh siswa lain: ' . $conflict['nama'] . ' (' . $conflict['kelas'] . ').';
                    } else {
                        $upd = $pdo->prepare('UPDATE voters SET rfid_uid = ? WHERE id = ?');
                        $upd->execute([$rfidInput, $selectedVoterId]);

                        set_flash('success', 'UID RFID ' . $rfidInput . ' berhasil dihubungkan dengan ' . $voter['nama'] . '.');
                        redirect('admin/daftar_rfid.php');
                    }
                }
            }
        }
    }
}

$voters = $pdo->query('SELECT id, nama, kelas, token, rfid_uid, status_memilih FROM voters ORDER BY kelas ASC, nama ASC')->fetchAll();

$pageTitle       = 'Pendaftaran Kartu RFID';
$pageSubtitle    = 'Hubungkan kartu RFID siswa dengan akun pemilih menggunakan USB reader atau mode simulasi.';
$activeMenu      = 'rfid';
$pageStyles      = ['admin.css'];
$closeAdminShell = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="dashboard-grid dashboard-grid--rfid">
  <!-- Panel Form Pendaftaran RFID -->
  <section class="panel-card">
    <div class="panel-card__header">
      <div>
        <h2>Registrasi UID Kartu RFID</h2>
        <p>Mendukung RFID Reader USB (Keyboard Wedge) dan input manual simulasi</p>
      </div>
    </div>

    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert--danger" role="alert">
        <?= icon('alert', 18) ?>
        <span><?= e($errorMsg) ?></span>
      </div>
    <?php endif; ?>

    <div class="rfid-reader-banner" id="admin-rfid-banner" data-state="idle">
      <div class="rfid-reader-banner__icon"><?= icon('wifi', 22) ?></div>
      <div>
        <strong id="admin-rfid-status-title">Mode Pembacaan Kartu Siap</strong>
        <p id="admin-rfid-status-desc">Pilih siswa, klik "Baca Kartu", lalu tempelkan kartu RFID pada reader (atau ketik UID secara manual).</p>
      </div>
    </div>

    <form method="POST" action="<?= e(app_url('admin/daftar_rfid.php')) ?>" class="crud-form" id="form-daftar-rfid" data-submit-lock>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">

      <div class="form-group">
        <label for="voter_id">Pilih Siswa Pemilih <span class="req" aria-hidden="true">*</span></label>
        <select id="voter_id" name="voter_id" class="form-control" required>
          <option value="">-- Pilih Siswa --</option>
          <?php foreach ($voters as $v): ?>
            <option
              value="<?= (int) $v['id'] ?>"
              <?= $selectedVoterId === (int) $v['id'] ? 'selected' : '' ?>
              data-current-uid="<?= e($v['rfid_uid'] ?? '') ?>"
            >
              <?= e($v['nama']) ?> — <?= e($v['kelas']) ?>
              <?= !empty($v['rfid_uid']) ? ' [UID: ' . e($v['rfid_uid']) . ']' : ' [Belum ada RFID]' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="rfid_uid_register">UID Kartu RFID <span class="req" aria-hidden="true">*</span></label>
        <div class="input-with-action">
          <input
            type="text"
            id="rfid_uid_register"
            name="rfid_uid"
            class="form-control form-control--mono"
            maxlength="100"
            value="<?= e($rfidInput) ?>"
            autocorrect="off"
            autocapitalize="characters"
            spellcheck="false"
            placeholder="Tempelkan kartu atau ketik UID manual..."
            data-check-endpoint="<?= e(app_url('admin/daftar_rfid.php')) ?>"
            required
          >
          <button type="button" class="btn btn--surface" id="btn-read-rfid">
            <?= icon('rfid', 16) ?>
            <span>Baca Kartu</span>
          </button>
        </div>
        <div id="rfid-live-feedback" class="rfid-live-feedback" aria-live="polite"></div>
      </div>

      <div class="rfid-sim-row">
        <span class="form-hint">Tidak ada perangkat RFID? Gunakan input manual di atas atau tombol simulasi:</span>
        <button type="button" class="btn btn--ghost btn--xs" id="btn-simulate-uid">
          Simulasi UID Acak
        </button>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn--primary btn--lg">
          <?= icon('check', 18) ?>
          <span>Simpan UID</span>
        </button>
      </div>
    </form>
  </section>

  <!-- Tabel Status RFID Siswa -->
  <section class="panel-card">
    <div class="panel-card__header">
      <div>
        <h2>Daftar Status Kartu RFID Siswa</h2>
        <p>Setiap kartu hanya dapat terhubung ke satu akun pemilih</p>
      </div>
    </div>

    <?php if (empty($voters)): ?>
      <div class="empty-state empty-state--compact">
        <?= icon('users', 32) ?>
        <p>Belum ada data pemilih terdaftar.</p>
      </div>
    <?php else: ?>
      <div tabindex="0" role="region" aria-label="Tabel status kartu RFID siswa" class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nama Siswa</th>
              <th>Kelas</th>
              <th>UID RFID</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($voters as $v): ?>
              <tr>
                <td><strong><?= e($v['nama']) ?></strong></td>
                <td><?= e($v['kelas']) ?></td>
                <td>
                  <?php if (!empty($v['rfid_uid'])): ?>
                    <code class="token-pill token-pill--green"><?= e($v['rfid_uid']) ?></code>
                  <?php else: ?>
                    <span class="badge badge--neutral">Belum Terdaftar</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="table-action-group">
                    <button
                      type="button"
                      class="btn btn--surface btn--xs"
                      data-select-voter="<?= (int) $v['id'] ?>"
                    >
                      Pilih
                    </button>
                    <?php if (!empty($v['rfid_uid'])): ?>
                      <form method="POST" action="<?= e(app_url('admin/daftar_rfid.php')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="unlink">
                        <input type="hidden" name="voter_id" value="<?= (int) $v['id'] ?>">
                        <button type="submit" class="btn btn--ghost btn--xs text-danger">Lepas</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
