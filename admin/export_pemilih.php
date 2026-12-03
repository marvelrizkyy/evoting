<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_admin.php';

if (!load_composer_autoloader()) {
    set_flash('error', 'Dependency Excel belum terpasang.');
    redirect('admin/pemilih.php');
}

$kelas = trim((string) ($_GET['kelas'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$where = [];
$params = [];
if ($kelas !== '') { $where[] = 'v.kelas = ?'; $params[] = $kelas; }
if ($status === 'sudah') { $where[] = '(vp.id IS NOT NULL OR v.status_memilih = 1)'; }
if ($status === 'belum') { $where[] = '(vp.id IS NULL AND v.status_memilih = 0)'; }

$sql = 'SELECT v.nama, v.kelas, v.token,
               CASE WHEN vp.id IS NOT NULL OR v.status_memilih = 1 THEN "Sudah Memilih" ELSE "Belum Memilih" END AS status_memilih
        FROM voters v LEFT JOIN voter_participation vp ON vp.voter_id = v.id';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY v.kelas ASC, v.nama ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Data Pemilih');
$sheet->fromArray([['Nomor', 'Nama', 'Kelas', 'Token', 'Status Memilih']], null, 'A1');
foreach ($rows as $i => $row) {
    $sheet->fromArray([[$i + 1, $row['nama'], $row['kelas'], $row['token'], $row['status_memilih']]], null, 'A' . ($i + 2));
}
$sheet->getStyle('A1:E1')->getFont()->setBold(true);
foreach (range('A', 'E') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="data_pemilih.xlsx"');
header('Cache-Control: max-age=0');
(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
exit;
