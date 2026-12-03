<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Metode penghapusan tidak diizinkan.');
    redirect('admin/kandidat.php');
}

if (!verify_csrf_token()) {
    set_flash('error', 'Token keamanan tidak valid.');
    redirect('admin/kandidat.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    set_flash('error', 'ID kandidat tidak valid.');
    redirect('admin/kandidat.php');
}

$stmt = $pdo->prepare('SELECT id, nama, foto FROM candidates WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$candidate = $stmt->fetch();

if (!$candidate) {
    set_flash('error', 'Data kandidat tidak ditemukan.');
    redirect('admin/kandidat.php');
}

$voteCheck = $pdo->prepare('SELECT COUNT(*) FROM votes WHERE candidate_id = ?');
$voteCheck->execute([$id]);
if ((int) $voteCheck->fetchColumn() > 0) {
    set_flash('error', 'Kandidat "' . $candidate['nama'] . '" tidak dapat dihapus karena sudah memiliki suara masuk.');
    redirect('admin/kandidat.php');
}

$delStmt = $pdo->prepare('DELETE FROM candidates WHERE id = ?');
$delStmt->execute([$id]);

delete_candidate_photo_if_unused($pdo, $candidate['foto'], $id);

set_flash('success', 'Kandidat "' . $candidate['nama'] . '" berhasil dihapus.');
redirect('admin/kandidat.php');
