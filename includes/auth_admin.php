<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/functions.php';

start_secure_session();

if (($_SESSION['role'] ?? '') !== 'admin' || empty($_SESSION['admin_id'])) {
    set_flash('error', 'Silakan login sebagai Administrator untuk mengakses halaman ini.');
    redirect('login_admin.php');
}

$stmtAdmin = $pdo->prepare('SELECT id, username FROM admins WHERE id = ? LIMIT 1');
$stmtAdmin->execute([(int) $_SESSION['admin_id']]);
$currentAdmin = $stmtAdmin->fetch();

if (!$currentAdmin) {
    $_SESSION = [];
    session_destroy();
    start_secure_session();
    set_flash('error', 'Sesi administrator tidak valid. Silakan login kembali.');
    redirect('login_admin.php');
}
