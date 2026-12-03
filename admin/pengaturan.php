<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('admin/pengaturan.php');
    }

    $action = (string) ($_POST['action'] ?? 'status');

    if ($action === 'schedule') {
        $tglMulai   = trim((string) ($_POST['tanggal_mulai'] ?? ''));
        $jamMulai   = trim((string) ($_POST['jam_mulai'] ?? ''));
        $tglSelesai = trim((string) ($_POST['tanggal_selesai'] ?? ''));
        $jamSelesai = trim((string) ($_POST['jam_selesai'] ?? ''));

        $tz = new DateTimeZone('Asia/Jakarta');
        $waktuMulai = null;
        $waktuSelesai = null;

        if ($tglMulai !== '' || $jamMulai !== '') {
            if ($tglMulai === '' || $jamMulai === '') {
                $errors[] = 'Tanggal mulai dan jam mulai harus diisi keduanya.';
            } else {
                $dtMulai = DateTimeImmutable::createFromFormat('Y-m-d H:i', $tglMulai . ' ' . $jamMulai, $tz);
                if (!$dtMulai) {
                    $errors[] = 'Format tanggal atau jam mulai tidak valid.';
                } else {
                    $waktuMulai = $dtMulai->format('Y-m-d H:i:s');
                }
            }
        }

        if ($tglSelesai !== '' || $jamSelesai !== '') {
            if ($tglSelesai === '' || $jamSelesai === '') {
                $errors[] = 'Tanggal selesai dan jam selesai harus diisi keduanya.';
            } else {
                $dtSelesai = DateTimeImmutable::createFromFormat('Y-m-d H:i', $tglSelesai . ' ' . $jamSelesai, $tz);
                if (!$dtSelesai) {
                    $errors[] = 'Format tanggal atau jam selesai tidak valid.';
                } else {
                    $waktuSelesai = $dtSelesai->format('Y-m-d H:i:s');
                }
            }
        }

        if (empty($errors) && $waktuMulai !== null && $waktuSelesai !== null) {
            if (new DateTimeImmutable($waktuSelesai, $tz) <= new DateTimeImmutable($waktuMulai, $tz)) {
                $errors[] = 'Waktu selesai pemilihan harus lebih akhir daripada waktu mulai pemilihan.';
            }
        }

        if (empty($errors)) {
            $exists = (int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn();
            if ($exists > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE settings SET waktu_mulai = ?, waktu_selesai = ?
                     WHERE id = (SELECT min_id FROM (SELECT MIN(id) AS min_id FROM settings) AS t)'
                );
                $stmt->execute([$waktuMulai, $waktuSelesai]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO settings (status_pemilihan, waktu_mulai, waktu_selesai) VALUES (\'ditutup\', ?, ?)');
                $stmt->execute([$waktuMulai, $waktuSelesai]);
            }

            set_flash('success', 'Jadwal pemilihan (WIB / Asia/Jakarta) berhasil disimpan.');
            redirect('admin/pengaturan.php');
        }
    } elseif ($action === 'clear_schedule') {
        $stmt = $pdo->prepare(
            'UPDATE settings SET waktu_mulai = NULL, waktu_selesai = NULL
             WHERE id = (SELECT min_id FROM (SELECT MIN(id) AS min_id FROM settings) AS t)'
        );
        $stmt->execute();
        set_flash('info', 'Jadwal mulai dan selesai dikosongkan (mengikuti status buka/tutup manual).');
        redirect('admin/pengaturan.php');
    } else {
        $newStatus = (string) ($_POST['status_pemilihan'] ?? '');
        if (!in_array($newStatus, ['dibuka', 'ditutup'], true)) {
            set_flash('error', 'Status pemilihan tidak valid.');
            redirect('admin/pengaturan.php');
        }

        $exists = (int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn();
        if ($exists > 0) {
            $stmt = $pdo->prepare('UPDATE settings SET status_pemilihan = ? WHERE id = (SELECT min_id FROM (SELECT MIN(id) AS min_id FROM settings) AS t)');
            $stmt->execute([$newStatus]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO settings (status_pemilihan) VALUES (?)');
            $stmt->execute([$newStatus]);
        }

        $msg = $newStatus === 'dibuka'
            ? 'Pemilihan resmi DIBUKA. Pemilih dapat memberikan suara sesuai jadwal aktif.'
            : 'Pemilihan resmi DITUTUP. Pengiriman suara dinonaktifkan dan halaman Hasil serta Laporan PDF kini dapat diakses.';
        set_flash('success', $msg);
        redirect('admin/pengaturan.php');
    }
}

$settings      = get_election_settings($pdo);
$electionState = evaluate_election_state($settings);
$statusPem     = $settings['status_pemilihan'];
$totalKandidat = (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();
$totalPemilih  = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
$totalSuara    = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();

$tz = new DateTimeZone('Asia/Jakarta');
$startDt = $settings['waktu_mulai'] ? new DateTimeImmutable($settings['waktu_mulai'], $tz) : null;
$endDt   = $settings['waktu_selesai'] ? new DateTimeImmutable($settings['waktu_selesai'], $tz) : null;

$formTglMulai   = $_POST['tanggal_mulai'] ?? ($startDt ? $startDt->format('Y-m-d') : '');
$formJamMulai   = $_POST['jam_mulai'] ?? ($startDt ? $startDt->format('H:i') : '');
$formTglSelesai = $_POST['tanggal_selesai'] ?? ($endDt ? $endDt->format('Y-m-d') : '');
$formJamSelesai = $_POST['jam_selesai'] ?? ($endDt ? $endDt->format('H:i') : '');

$pageTitle       = 'Pengaturan & Jadwal Pemilihan';
$pageSubtitle    = 'Atur status pemilihan serta jadwal mulai dan selesai (Zona Waktu: Asia/Jakarta).';
$activeMenu      = 'pengaturan';
$pageStyles      = ['admin.css'];
$closeAdminShell = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<?php if ($totalKandidat < 3): ?>
  <div class="alert alert--warning" role="status">
    <?= icon('alert', 18) ?>
    <span>Perhatian: Jumlah kandidat saat ini baru <strong><?= e($totalKandidat) ?></strong>. Disarankan memiliki minimal 3 kandidat sebelum membuka pemilihan.</span>
  </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert--danger" role="alert">
    <?= icon('alert', 18) ?>
    <div>
      <strong>Jadwal gagal disimpan:</strong>
      <ul class="error-list">
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
<?php endif; ?>

<div class="panel-card settings-panel">
  <div class="settings-status-hero <?= $electionState['can_vote'] ? 'is-open' : 'is-closed' ?>">
    <div class="settings-status-icon">
      <?= icon($electionState['can_vote'] ? 'unlock' : 'lock', 32) ?>
    </div>
    <div class="settings-status-copy">
      <span class="settings-eyebrow">Status Efektif Saat Ini (WIB / Asia/Jakarta)</span>
      <h2><?= e(strtoupper($electionState['label'])) ?></h2>
      <p><?= e($electionState['message']) ?></p>
      <div class="schedule-meta-chips">
        <span class="badge badge--neutral">Status Manual: <?= $statusPem === 'dibuka' ? 'Dibuka' : 'Ditutup' ?></span>
        <span class="badge badge--neutral">Mulai: <?= e(format_datetime_id($settings['waktu_mulai'])) ?></span>
        <span class="badge badge--neutral">Selesai: <?= e(format_datetime_id($settings['waktu_selesai'])) ?></span>
      </div>
    </div>
  </div>

  <div class="settings-metrics-bar">
    <div class="settings-metric">
      <span>Kandidat Terdaftar</span>
      <strong><?= e($totalKandidat) ?></strong>
    </div>
    <div class="settings-metric">
      <span>Total Pemilih (DPT)</span>
      <strong><?= e($totalPemilih) ?></strong>
    </div>
    <div class="settings-metric">
      <span>Total Suara Masuk</span>
      <strong><?= e($totalSuara) ?></strong>
    </div>
  </div>

  <div class="settings-controls">
    <div class="setting-action-card">
      <div>
        <h3>Buka Pemilihan</h3>
        <p>Mengizinkan pemilih memberikan suara selama berada di dalam rentang jadwal aktif.</p>
      </div>
      <button
        type="button"
        class="btn btn--success btn--lg"
        <?= $statusPem === 'dibuka' ? 'disabled' : '' ?>
        data-open-dialog="dialog-buka-pemilihan"
      >
        <?= icon('unlock', 18) ?>
        <span>Buka Pemilihan</span>
      </button>
    </div>

    <div class="setting-action-card">
      <div>
        <h3>Tutup Pemilihan</h3>
        <p>Menghentikan seluruh pemungutan suara secara manual dan membuka akses Hasil &amp; Laporan PDF.</p>
      </div>
      <button
        type="button"
        class="btn btn--danger btn--lg"
        <?= $statusPem === 'ditutup' ? 'disabled' : '' ?>
        data-open-dialog="dialog-tutup-pemilihan"
      >
        <?= icon('lock', 18) ?>
        <span>Tutup Pemilihan</span>
      </button>
    </div>
  </div>
</div>

<!-- Pengaturan Jadwal Pemilihan -->
<section class="panel-card">
  <div class="panel-card__header">
    <div>
      <h2>Jadwal Pemilihan (Asia/Jakarta - WIB)</h2>
      <p>Server akan memvalidasi waktu mulai dan waktu selesai pada setiap proses voting.</p>
    </div>
    <span class="badge badge--primary"><?= icon('calendar', 14) ?> Waktu Server: <?= e((new DateTimeImmutable('now', $tz))->format('d M Y H:i')) ?> WIB</span>
  </div>

  <form method="POST" action="<?= e(app_url('admin/pengaturan.php')) ?>" class="crud-form" data-submit-lock>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="schedule">

    <div class="form-row-2">
      <div class="form-group">
        <label for="tanggal_mulai">Tanggal Mulai Pemilihan</label>
        <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control" value="<?= e($formTglMulai) ?>">
      </div>

      <div class="form-group">
        <label for="jam_mulai">Jam Mulai Pemilihan (WIB)</label>
        <input type="time" id="jam_mulai" name="jam_mulai" class="form-control" value="<?= e($formJamMulai) ?>">
      </div>
    </div>

    <div class="form-row-2">
      <div class="form-group">
        <label for="tanggal_selesai">Tanggal Selesai Pemilihan</label>
        <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control" value="<?= e($formTglSelesai) ?>">
      </div>

      <div class="form-group">
        <label for="jam_selesai">Jam Selesai Pemilihan (WIB)</label>
        <input type="time" id="jam_selesai" name="jam_selesai" class="form-control" value="<?= e($formJamSelesai) ?>">
      </div>
    </div>

    <div class="form-actions">
      <?php if ($settings['waktu_mulai'] !== null || $settings['waktu_selesai'] !== null): ?>
        <button type="submit" form="form-clear-schedule" class="btn btn--surface">Kosongkan Jadwal</button>
      <?php endif; ?>
      <button type="submit" class="btn btn--primary">
        <?= icon('calendar', 18) ?>
        <span>Simpan Jadwal Pemilihan</span>
      </button>
    </div>
  </form>

  <form id="form-clear-schedule" method="POST" action="<?= e(app_url('admin/pengaturan.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="clear_schedule">
  </form>
</section>

<!-- Modal Konfirmasi Buka Pemilihan -->
<dialog id="dialog-buka-pemilihan" class="modal-dialog" aria-labelledby="buka-title" closedby="any">
  <div class="modal-card">
    <div class="modal-header">
      <span class="modal-icon modal-icon--success"><?= icon('unlock', 22) ?></span>
      <div>
        <h1 id="buka-title" class="modal-title">Buka Pemilihan Sekarang?</h1>
        <p class="modal-subtitle">Status akan berubah menjadi <strong>dibuka</strong>.</p>
      </div>
    </div>
    <p class="modal-body-text">
      Pemilih yang belum memilih akan diizinkan memberikan suara sesuai rentang jadwal yang ditetapkan, dan halaman Hasil/Laporan dikunci selama sesi berlangsung.
    </p>
    <form method="POST" action="<?= e(app_url('admin/pengaturan.php')) ?>" class="modal-actions" data-submit-lock>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="status">
      <input type="hidden" name="status_pemilihan" value="dibuka">
      <button type="button" class="btn btn--surface" data-dialog-close autofocus>Batalkan</button>
      <button type="submit" class="btn btn--success">Ya, Buka Pemilihan</button>
    </form>
  </div>
</dialog>

<!-- Modal Konfirmasi Tutup Pemilihan -->
<dialog id="dialog-tutup-pemilihan" class="modal-dialog" aria-labelledby="tutup-title" closedby="any">
  <div class="modal-card">
    <div class="modal-header">
      <span class="modal-icon modal-icon--danger"><?= icon('lock', 22) ?></span>
      <div>
        <h1 id="tutup-title" class="modal-title">Tutup Pemilihan Sekarang?</h1>
        <p class="modal-subtitle">Status akan berubah menjadi <strong>ditutup</strong>.</p>
      </div>
    </div>
    <p class="modal-body-text">
      Pemilih tidak lagi dapat mengirim suara setelah pemilihan ditutup, dan halaman Quick Count serta Laporan PDF akan dibuka untuk administrator.
    </p>
    <form method="POST" action="<?= e(app_url('admin/pengaturan.php')) ?>" class="modal-actions" data-submit-lock>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="status">
      <input type="hidden" name="status_pemilihan" value="ditutup">
      <button type="button" class="btn btn--surface" data-dialog-close autofocus>Batalkan</button>
      <button type="submit" class="btn btn--danger">Ya, Tutup Pemilihan</button>
    </form>
  </div>
</dialog>

<?php
require_once __DIR__ . '/../includes/footer.php';
