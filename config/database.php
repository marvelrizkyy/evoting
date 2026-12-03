<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database PDO untuk E-Voting Sekolah.
 */
$dbHost = getenv('EVOTING_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('EVOTING_DB_PORT') ?: '3306';
$dbName = getenv('EVOTING_DB_NAME') ?: 'evoting_db';
$dbUser = getenv('EVOTING_DB_USER') ?: 'root';
$dbPass = getenv('EVOTING_DB_PASS') !== false ? getenv('EVOTING_DB_PASS') : '';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $pdoOptions);
} catch (PDOException $e) {
    http_response_code(500);
    $safeMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    die(
        '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">' .
        '<meta name="viewport" content="width=device-width, initial-scale=1.0">' .
        '<title>Koneksi Database Gagal</title>' .
        '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#F5F7FB;color:#172033;display:grid;place-items:center;min-height:100vh;margin:0;padding:1.5rem}' .
        '.box{max-width:540px;background:#fff;border:1px solid #E2E8F0;border-radius:16px;padding:2rem;box-shadow:0 8px 30px rgba(20,43,74,.08)}' .
        'h1{margin:0 0 .75rem;color:#DC2626;font-size:1.25rem}p{color:#64748B;line-height:1.6;margin:.5rem 0}code{background:#F1F5F9;padding:.15rem .4rem;border-radius:6px}</style>' .
        '</head><body><div class="box"><h1>Koneksi Database Gagal</h1>' .
        '<p>Aplikasi tidak dapat terhubung ke database MySQL <code>' . htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') . '</code>.</p>' .
        '<p>Pastikan service MySQL di XAMPP sudah dijalankan dan file <code>database.sql</code> sudah diimpor.</p>' .
        '<p><small>Detail teknis: ' . $safeMsg . '</small></p></div></body></html>'
    );
}
