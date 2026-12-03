<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/functions.php';

start_secure_session();

if (($_SESSION['role'] ?? '') !== 'voter' || empty($_SESSION['voter_id'])) {
    set_flash('error', 'Silakan masuk menggunakan Token atau kartu RFID terlebih dahulu.');
    redirect('login_pemilih.php');
}

$currentVoter = get_voter_by_id($pdo, (int) $_SESSION['voter_id']);
if (!$currentVoter) {
    $_SESSION = [];
    session_destroy();
    start_secure_session();
    set_flash('error', 'Data pemilih tidak ditemukan. Silakan login kembali.');
    redirect('login_pemilih.php');
}
