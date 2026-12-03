<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

$errors = [];
$preview = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'template') {
            if (!load_composer_autoloader()) {
                set_flash('error', 'Dependency Excel belum terpasang. Jalankan composer install.');
                redirect('admin/import_export.php');
            }

            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Template Pemilih');
            $sheet->fromArray([['Nama siswa', 'Kelas', 'Token', 'UID RFID (opsional)']], null, 'A1');
            $sheet->fromArray([['Contoh Nama', 'XI RPL 1', 'EV1234', 'A1B2C3D4']], null, 'A2');
            foreach (range('A', 'D') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            $sheet->getStyle('A1:D1')->getFont()->setBold(true);

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="template_import_pemilih.xlsx"');
            header('Cache-Control: max-age=0');
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
            exit;
        }

        if ($action === 'upload') {
            $file = $_FILES['excel'] ?? null;
            if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $errors[] = 'Pilih file Excel yang valid.';
            } elseif (($file['size'] ?? 0) > 5 * 1024 * 1024) {
                $errors[] = 'Ukuran file Excel maksimal 5 MB.';
            } elseif (!in_array(strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)), ['xlsx', 'xls'], true)) {
                $errors[] = 'File harus berformat .xlsx atau .xls.';
            } elseif (!load_composer_autoloader()) {
                $errors[] = 'Dependency PhpSpreadsheet belum terpasang.';
            } else {
                try {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file['tmp_name']);
                    $spreadsheet = $reader->load($file['tmp_name']);
                    $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
                    $preview = [];
                    $seenTokens = [];
                    $seenRfids = [];

                    foreach (array_slice($rows, 1) as $rowNumber => $row) {
                        $excelRow = $rowNumber + 2;
                        $nama = trim((string) ($row['A'] ?? ''));
                        $kelas = trim((string) ($row['B'] ?? ''));
                        $token = strtoupper(trim((string) ($row['C'] ?? '')));
                        $rfid = strtoupper(trim((string) ($row['D'] ?? '')));
                        $rowErrors = [];

                        if ($nama === '') $rowErrors[] = 'Nama kosong';
                        if ($kelas === '') $rowErrors[] = 'Kelas kosong';
                        if ($token === '') $rowErrors[] = 'Token kosong';
                        if ($token !== '') {
                            $stmt = $pdo->prepare('SELECT id FROM voters WHERE token = ? LIMIT 1');
                            $stmt->execute([$token]);
                            if ($stmt->fetch()) $rowErrors[] = 'Token sudah digunakan';
                            if (isset($seenTokens[$token])) $rowErrors[] = 'Token duplikat dalam file';
                            $seenTokens[$token] = true;
                        }
                        if ($rfid !== '') {
                            $stmt = $pdo->prepare('SELECT id FROM voters WHERE rfid_uid = ? LIMIT 1');
                            $stmt->execute([$rfid]);
                            if ($stmt->fetch()) $rowErrors[] = 'UID RFID sudah digunakan';
                            if (isset($seenRfids[$rfid])) $rowErrors[] = 'UID RFID duplikat dalam file';
                            $seenRfids[$rfid] = true;
                        }

                        $preview[] = [
                            'row' => $excelRow,
                            'nama' => $nama,
                            'kelas' => $kelas,
                            'token' => $token,
                            'rfid' => $rfid,
                            'valid' => empty($rowErrors),
                            'errors' => $rowErrors,
                        ];
                    }
                    $_SESSION['voter_import_preview'] = $preview;
                } catch (Throwable $e) {
                    $errors[] = 'File Excel tidak dapat dibaca: ' . $e->getMessage();
                }
            }
        }

        if ($action === 'confirm') {
            $preview = $_SESSION['voter_import_preview'] ?? null;
            if (!is_array($preview) || empty($preview)) {
                $errors[] = 'Preview import sudah tidak tersedia. Unggah kembali file Excel.';
            } else {
                $success = 0;
                $failed = 0;
                $pdo->beginTransaction();
                try {
                    $insert = $pdo->prepare(
                        'INSERT INTO voters (nama, kelas, token, rfid_uid, status_memilih)
                         VALUES (?, ?, ?, ?, 0)'
                    );
                    foreach ($preview as $row) {
                        if (!$row['valid']) {
                            $failed++;
                            continue;
                        }
                        try {
                            $insert->execute([
                                $row['nama'],
                                $row['kelas'],
                                $row['token'],
                                $row['rfid'] !== '' ? $row['rfid'] : null,
                            ]);
                            $success++;
                        } catch (PDOException) {
                            $failed++;
                        }
                    }
                    $pdo->commit();
                    unset($_SESSION['voter_import_preview']);
                    $filename = 'upload-import-pemilih.xlsx';
                    $log = $pdo->prepare(
                        'INSERT INTO import_logs (admin_id, filename, total_rows, success_count, failed_count)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $log->execute([(int) $currentAdmin['id'], $filename, count($preview), $success, $failed]);
                    set_flash('success', "Import selesai: {$success} berhasil, {$failed} gagal.");
                    redirect('admin/import_export.php');
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $errors[] = 'Import gagal diproses: ' . $e->getMessage();
                }
            }
        }
    }
}

$preview = $preview ?? ($_SESSION['voter_import_preview'] ?? null);
$importLogs = $pdo->query(
    'SELECT il.*, a.username AS admin_name
     FROM import_logs il LEFT JOIN admins a ON a.id = il.admin_id
     ORDER BY il.created_at DESC, il.id DESC LIMIT 10'
)->fetchAll();

$pageTitle = 'Import / Export Excel';
$pageSubtitle = 'Kelola pemilih dan kandidat menggunakan file Excel.';
$activeMenu = 'import_export';
$pageStyles = ['admin.css'];
$closeAdminShell = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-toolbar">
  <div class="toolbar-actions">
    <form method="POST" action="<?= e(app_url('admin/import_export.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="template">
      <button type="submit" class="btn btn--surface">
        <?= icon('download', 18) ?> <span>Unduh Template Pemilih</span>
      </button>
    </form>
  </div>
  <div class="toolbar-actions">
    <a href="<?= e(app_url('admin/export_pemilih.php')) ?>" class="btn btn--primary">
      <?= icon('download', 18) ?> <span>Export Pemilih</span>
    </a>
    <a href="<?= e(app_url('admin/export_kandidat.php')) ?>" class="btn btn--surface">
      <?= icon('download', 18) ?> <span>Export Kandidat</span>
    </a>
  </div>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert--danger"><?= icon('alert', 18) ?><div><?= implode('<br>', array_map('e', $errors)) ?></div></div>
<?php endif; ?>

<section class="panel-card">
  <div class="panel-card__header"><div><h2>Import Data Pemilih</h2><p>Unggah .xlsx atau .xls, lalu tinjau preview sebelum disimpan.</p></div></div>
  <form method="POST" enctype="multipart/form-data" action="<?= e(app_url('admin/import_export.php')) ?>" class="crud-form" data-submit-lock>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="upload">
    <div class="form-group">
      <label for="excel">File Excel Pemilih</label>
      <input id="excel" name="excel" type="file" class="form-control" accept=".xlsx,.xls" required>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn--primary"><?= icon('upload', 18) ?> <span>Baca &amp; Preview</span></button></div>
  </form>
</section>

<?php if (is_array($preview)): ?>
  <section class="panel-card">
    <div class="panel-card__header"><div><h2>Preview Import</h2><p>Baris tidak valid tidak akan disimpan.</p></div></div>
    <div class="table-wrapper" tabindex="0">
      <table class="data-table">
        <thead><tr><th>Baris</th><th>Nama</th><th>Kelas</th><th>Token</th><th>UID RFID</th><th>Status</th><th>Alasan</th></tr></thead>
        <tbody>
        <?php foreach ($preview as $row): ?>
          <tr>
            <td><?= e($row['row']) ?></td><td><?= e($row['nama']) ?></td><td><?= e($row['kelas']) ?></td><td><?= e($row['token']) ?></td><td><?= e($row['rfid'] ?: '-') ?></td>
            <td><span class="badge <?= $row['valid'] ? 'badge--success' : 'badge--danger' ?>"><?= $row['valid'] ? 'Valid' : 'Tidak Valid' ?></span></td>
            <td><?= e($row['valid'] ? '-' : implode(', ', $row['errors'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <form method="POST" action="<?= e(app_url('admin/import_export.php')) ?>" class="form-actions" data-submit-lock>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="confirm">
      <button type="submit" class="btn btn--primary">Konfirmasi &amp; Simpan Data Valid</button>
    </form>
  </section>
<?php endif; ?>

<section class="panel-card">
  <div class="panel-card__header"><div><h2>Riwayat Import Terakhir</h2></div></div>
  <div class="table-wrapper" tabindex="0">
    <table class="data-table"><thead><tr><th>Tanggal</th><th>Admin</th><th>Total</th><th>Berhasil</th><th>Gagal</th></tr></thead><tbody>
    <?php foreach ($importLogs as $log): ?>
      <tr><td><?= e(format_datetime_id($log['created_at'])) ?></td><td><?= e($log['admin_name'] ?? '-') ?></td><td><?= e($log['total_rows']) ?></td><td><?= e($log['success_count']) ?></td><td><?= e($log['failed_count']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
