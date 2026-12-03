<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_admin.php';

// Endpoint JSON untuk tombol Generate di halaman tambah/edit pemilih
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['token' => generate_unique_token($pdo)]);
    exit;
}

// Proses POST untuk membuat ulang token seorang pemilih dari tabel pemilih
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('admin/pemilih.php');
    }

    $voterId = filter_input(INPUT_POST, 'voter_id', FILTER_VALIDATE_INT);
    if (!$voterId || $voterId < 1) {
        set_flash('error', 'ID pemilih tidak valid.');
        redirect('admin/pemilih.php');
    }

    $voter = get_voter_by_id($pdo, $voterId);
    if (!$voter) {
        set_flash('error', 'Data pemilih tidak ditemukan.');
        redirect('admin/pemilih.php');
    }

    $newToken = generate_unique_token($pdo);
    $stmt = $pdo->prepare('UPDATE voters SET token = ? WHERE id = ?');
    $stmt->execute([$newToken, $voterId]);

    set_flash('success', 'Token baru untuk ' . $voter['nama'] . ' berhasil dibuat: ' . $newToken);
    redirect('admin/pemilih.php');
}

// Jika diakses via GET, alihkan ke halaman data pemilih
redirect('admin/pemilih.php');
