<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

start_secure_session();

$previousRole = $_SESSION['role'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token()) {
    set_flash('error', 'Token keamanan logout tidak valid.');
    redirect($previousRole === 'admin' ? 'admin/dashboard.php' : 'index.php');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}
session_destroy();

start_secure_session();
set_flash('info', 'Anda telah keluar dari sesi.');

if ($previousRole === 'admin') {
    redirect('login_admin.php');
}
redirect('index.php');
