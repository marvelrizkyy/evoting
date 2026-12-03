<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_admin.php';

if (!load_composer_autoloader()) {
    set_flash('error', 'Dependency Excel belum terpasang.');
    redirect('admin/kandidat.php');
}

$rows = $pdo->query(
    'SELECT nomor_urut, nama, kelas, visi, misi
     FROM candidates ORDER BY nomor_urut ASC, id ASC'
)->fetchAll();

$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Data Kandidat');
$sheet->fromArray([['Nomor', 'Nama Kandidat', 'Kelas', 'Visi', 'Misi']], null, 'A1');
foreach ($rows as $i => $row) {
    $sheet->fromArray([[$row['nomor_urut'], $row['nama'], $row['kelas'], $row['visi'], $row['misi']]], null, 'A' . ($i + 2));
}
$sheet->getStyle('A1:E1')->getFont()->setBold(true);
$sheet->getStyle('A1:E' . (count($rows) + 1))->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);
foreach (range('A', 'E') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="data_kandidat.xlsx"');
header('Cache-Control: max-age=0');
(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
exit;
