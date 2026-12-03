<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/includes/functions.php';

start_secure_session();

$activeTab = 'rfid';
$errorMsg  = '';
$oldRfid   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan muat ulang dan coba kembali.';
    } else {
        $rfidInput = strtoupper(trim((string) ($_POST['rfid_uid'] ?? '')));
        $oldRfid   = $rfidInput;

        if ($rfidInput === '') {
            $errorMsg = 'UID kartu RFID wajib diisi atau dipindai.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, nama, kelas, rfid_uid
                 FROM voters
                 WHERE rfid_uid = ? AND rfid_uid IS NOT NULL AND rfid_uid != ""
                 LIMIT 1'
            );
            $stmt->execute([$rfidInput]);
            $voter = $stmt->fetch();

            if (!$voter) {
                $errorMsg = 'Kartu RFID dengan UID "' . $rfidInput . '" tidak terdaftar dalam sistem.';
            } elseif (has_voter_participated($pdo, (int) $voter['id'])) {
                $errorMsg = 'Akses ditolak: Hak pilih atas nama ' . $voter['nama'] . ' sudah digunakan sebelumnya.';
            } else {
                session_regenerate_id(true);
                unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['voted_success']);
                $_SESSION['role']        = 'voter';
                $_SESSION['voter_id']    = (int) $voter['id'];
                $_SESSION['voter_nama']  = $voter['nama'];
                $_SESSION['voter_kelas'] = $voter['kelas'];

                set_flash('success', 'Kartu RFID terverifikasi. Selamat datang, ' . $voter['nama'] . '!');
                redirect('pemilih/kandidat.php');
            }
        }
    }
}

$loginEndpointMode = 'rfid';
require __DIR__ . '/login_pemilih.php';
