<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Metode penghapusan tidak diizinkan.');
    redirect('admin/pemilih.php');
}

if (!verify_csrf_token()) {
    set_flash('error', 'Token keamanan tidak valid.');
    redirect('admin/pemilih.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    set_flash('error', 'ID pemilih tidak valid.');
    redirect('admin/pemilih.php');
}

$voter = get_voter_by_id($pdo, $id);
if (!$voter) {
    set_flash('error', 'Data pemilih tidak ditemukan.');
    redirect('admin/pemilih.php');
}

if ((int) $voter['status_memilih'] === 1) {
    set_flash('error', 'Pemilih "' . $voter['nama'] . '" sudah memberikan suara sehingga datanya dijaga untuk integritas hasil pemilihan.');
    redirect('admin/pemilih.php');
}

$stmt = $pdo->prepare('DELETE FROM voters WHERE id = ? AND status_memilih = 0');
$stmt->execute([$id]);

set_flash('success', 'Data pemilih "' . $voter['nama'] . '" berhasil dihapus.');
redirect('admin/pemilih.php');
