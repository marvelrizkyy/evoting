<?php
declare(strict_types=1);

/**
 * Fungsi pembantu inti untuk keamanan, session, jadwal Asia/Jakarta,
 * kerahasiaan suara, statistik kelas, upload, dan utilitas UI.
 */

date_default_timezone_set('Asia/Jakarta');

if (!defined('APP_NAME')) {
    define('APP_NAME', 'E-Voting Sekolah');
}

if (!defined('APP_TITLE')) {
    define('APP_TITLE', 'Sistem Informasi Pemilihan Ketua Organisasi Berbasis Web dan RFID');
}

if (!defined('SCHOOL_NAME')) {
    define('SCHOOL_NAME', 'SMK Negeri Unggulan Nusantara');
}

/**
 * Memulai PHP Session dengan pengaturan cookie yang aman.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Menghitung base URL aplikasi secara dinamis agar bekerja di /evoting maupun root server.
 */
function base_url(): string
{
    static $cachedBase = null;
    if ($cachedBase !== null) {
        return $cachedBase;
    }

    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');

    if ($docRoot !== '' && $projectRoot !== '' && str_starts_with($projectRoot, $docRoot)) {
        $relative = substr($projectRoot, strlen($docRoot));
        $cachedBase = rtrim($relative, '/');
        return $cachedBase;
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('#^(.*?/evoting)(?:/|$)#', $scriptName, $matches)) {
        $cachedBase = $matches[1];
        return $cachedBase;
    }

    $cachedBase = '';
    return $cachedBase;
}

/**
 * Membangun URL absolut berbasis root aplikasi.
 */
function app_url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    $base = base_url();
    if ($cleanPath === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $cleanPath;
}

/**
 * Escape string untuk output HTML yang aman dari XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect HTTP yang aman dan langsung menghentikan eksekusi.
 */
function redirect(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

/**
 * Menghasilkan atau mengambil CSRF token sesi saat ini.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan field input tersembunyi untuk CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memvalidasi CSRF token dari permintaan POST.
 */
function verify_csrf_token(?string $submittedToken = null): bool
{
    start_secure_session();
    $token = $submittedToken ?? ($_POST['csrf_token'] ?? '');
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

/**
 * Menyimpan pesan flash untuk ditampilkan sebagai toast notification.
 */
function set_flash(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['flash_messages'][] = [
        'type'    => in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info',
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus seluruh pesan flash dari session.
 *
 * @return array<int, array{type: string, message: string}>
 */
function consume_flashes(): array
{
    start_secure_session();
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Mengambil seluruh pengaturan pemilihan (status & jadwal) dari tabel settings.
 *
 * @return array{id: int, status_pemilihan: string, waktu_mulai: ?string, waktu_selesai: ?string}
 */
function get_election_settings(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, status_pemilihan, waktu_mulai, waktu_selesai FROM settings ORDER BY id ASC LIMIT 1');
    $row = $stmt->fetch();
    if (!$row) {
        return [
            'id'               => 1,
            'status_pemilihan' => 'ditutup',
            'waktu_mulai'      => null,
            'waktu_selesai'    => null,
        ];
    }

    return [
        'id'               => (int) $row['id'],
        'status_pemilihan' => ($row['status_pemilihan'] === 'dibuka') ? 'dibuka' : 'ditutup',
        'waktu_mulai'      => $row['waktu_mulai'] ?: null,
        'waktu_selesai'    => $row['waktu_selesai'] ?: null,
    ];
}

/**
 * Mengambil status pemilihan manual ('dibuka' atau 'ditutup') dari tabel settings.
 */
function get_election_status(PDO $pdo): string
{
    return get_election_settings($pdo)['status_pemilihan'];
}

/**
 * Mengevaluasi apakah pemungutan suara aktif berdasarkan status manual dan jadwal Asia/Jakarta.
 *
 * @param array{status_pemilihan: string, waktu_mulai: ?string, waktu_selesai: ?string} $settings
 * @return array{
 *   phase: string,
 *   can_vote: bool,
 *   label: string,
 *   badge_class: string,
 *   message: string,
 *   starts_at_iso: string,
 *   ends_at_iso: string,
 *   server_now_iso: string
 * }
 */
function evaluate_election_state(array $settings, ?DateTimeImmutable $now = null): array
{
    $tz = new DateTimeZone('Asia/Jakarta');
    $now = $now ? $now->setTimezone($tz) : new DateTimeImmutable('now', $tz);

    $start = !empty($settings['waktu_mulai']) ? new DateTimeImmutable($settings['waktu_mulai'], $tz) : null;
    $end   = !empty($settings['waktu_selesai']) ? new DateTimeImmutable($settings['waktu_selesai'], $tz) : null;

    $startsIso = $start ? $start->format(DateTimeInterface::ATOM) : '';
    $endsIso   = $end ? $end->format(DateTimeInterface::ATOM) : '';
    $nowIso    = $now->format(DateTimeInterface::ATOM);

    if (($settings['status_pemilihan'] ?? 'ditutup') !== 'dibuka') {
        return [
            'phase'          => 'closed_manual',
            'can_vote'       => false,
            'label'          => 'Ditutup oleh Panitia',
            'badge_class'    => 'badge--danger',
            'message'        => 'Pemilihan saat ini ditutup secara manual oleh administrator.',
            'starts_at_iso'  => $startsIso,
            'ends_at_iso'    => $endsIso,
            'server_now_iso' => $nowIso,
        ];
    }

    if ($start !== null && $now < $start) {
        return [
            'phase'          => 'not_started',
            'can_vote'       => false,
            'label'          => 'Belum Dimulai',
            'badge_class'    => 'badge--warning',
            'message'        => 'Pemilihan belum dimulai. Pemungutan suara dibuka pada ' . $start->format('d M Y H:i') . ' WIB.',
            'starts_at_iso'  => $startsIso,
            'ends_at_iso'    => $endsIso,
            'server_now_iso' => $nowIso,
        ];
    }

    if ($end !== null && $now > $end) {
        return [
            'phase'          => 'ended',
            'can_vote'       => false,
            'label'          => 'Waktu Berakhir',
            'badge_class'    => 'badge--danger',
            'message'        => 'Jadwal pemungutan suara telah berakhir pada ' . $end->format('d M Y H:i') . ' WIB.',
            'starts_at_iso'  => $startsIso,
            'ends_at_iso'    => $endsIso,
            'server_now_iso' => $nowIso,
        ];
    }

    return [
        'phase'          => 'active',
        'can_vote'       => true,
        'label'          => 'Aktif Berlangsung',
        'badge_class'    => 'badge--success',
        'message'        => $end !== null
            ? 'Pemilihan sedang berlangsung hingga ' . $end->format('d M Y H:i') . ' WIB.'
            : 'Pemilihan sedang dibuka dan menerima suara.',
        'starts_at_iso'  => $startsIso,
        'ends_at_iso'    => $endsIso,
        'server_now_iso' => $nowIso,
    ];
}

/**
 * Format tanggal/jam ke tampilan Indonesia WIB.
 */
function format_datetime_id(?string $dt): string
{
    if ($dt === null || trim($dt) === '') {
        return 'Belum diatur';
    }
    try {
        $tz = new DateTimeZone('Asia/Jakarta');
        $date = new DateTimeImmutable($dt, $tz);
        return $date->format('d M Y, H:i') . ' WIB';
    } catch (Throwable) {
        return $dt;
    }
}

/**
 * Mengambil data pemilih terbaru berdasarkan ID, termasuk status partisipasi dari voter_participation.
 */
function get_voter_by_id(PDO $pdo, int $voterId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT v.id, v.nama, v.kelas, v.token, v.rfid_uid,
                CASE WHEN vp.id IS NOT NULL OR v.status_memilih = 1 THEN 1 ELSE 0 END AS status_memilih,
                vp.voted_at
         FROM voters v
         LEFT JOIN voter_participation vp ON vp.voter_id = v.id
         WHERE v.id = ?
         LIMIT 1'
    );
    $stmt->execute([$voterId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Memeriksa apakah pemilih sudah menggunakan hak pilih (cek voter_participation & status_memilih).
 */
function has_voter_participated(PDO $pdo, int $voterId): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM voters v
         LEFT JOIN voter_participation vp ON vp.voter_id = v.id
         WHERE v.id = ? AND (vp.id IS NOT NULL OR v.status_memilih = 1)
         LIMIT 1'
    );
    $stmt->execute([$voterId]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Mengambil statistik partisipasi per kelas langsung dari tabel voters & voter_participation.
 *
 * @return array<int, array{kelas: string, total_pemilih: int, sudah_memilih: int, belum_memilih: int, persentase: float}>
 */
function get_class_participation_stats(PDO $pdo, string $filterKelas = ''): array
{
    $sql = 'SELECT v.kelas,
                   COUNT(*) AS total_pemilih,
                   SUM(CASE WHEN vp.id IS NOT NULL OR v.status_memilih = 1 THEN 1 ELSE 0 END) AS sudah_memilih
            FROM voters v
            LEFT JOIN voter_participation vp ON vp.voter_id = v.id';
    $params = [];

    if ($filterKelas !== '') {
        $sql .= ' WHERE v.kelas = ?';
        $params[] = $filterKelas;
    }

    $sql .= ' GROUP BY v.kelas ORDER BY v.kelas ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $result = [];
    foreach ($rows as $row) {
        $total = (int) $row['total_pemilih'];
        $sudah = (int) $row['sudah_memilih'];
        $belum = max(0, $total - $sudah);
        $pct   = $total > 0 ? round(($sudah / $total) * 100, 1) : 0.0;

        $result[] = [
            'kelas'         => (string) $row['kelas'],
            'total_pemilih' => $total,
            'sudah_memilih' => $sudah,
            'belum_memilih' => $belum,
            'persentase'    => $pct,
        ];
    }

    return $result;
}

/**
 * Membuat token acak yang unik dan mudah dibaca (menghindari huruf mirip 0/O, 1/I).
 */
function generate_unique_token(PDO $pdo, int $length = 6): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $maxIdx = strlen($alphabet) - 1;
    $checkStmt = $pdo->prepare('SELECT 1 FROM voters WHERE token = ? LIMIT 1');

    for ($attempt = 0; $attempt < 30; $attempt++) {
        $code = 'EV';
        for ($i = 0; $i < max(4, $length - 2); $i++) {
            $code .= $alphabet[random_int(0, $maxIdx)];
        }
        $checkStmt->execute([$code]);
        if (!$checkStmt->fetchColumn()) {
            return $code;
        }
    }

    return 'EV' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Memvalidasi dan mengonversi tautan video YouTube menjadi embed URL yang aman.
 */
function parse_video_embed_url(?string $url): ?string
{
    if ($url === null || trim($url) === '') {
        return null;
    }

    $trimmed = trim($url);
    $parts = parse_url($trimmed);
    if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
        return null;
    }

    $host = strtolower($parts['host'] ?? '');
    $path = $parts['path'] ?? '';

    if (str_contains($host, 'youtube.com')) {
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $q);
            if (!empty($q['v']) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', (string) $q['v'])) {
                return 'https://www.youtube.com/embed/' . $q['v'];
            }
        }
        if (preg_match('#^/(?:embed|shorts)/([A-Za-z0-9_-]{6,20})#', $path, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }
    }

    if ($host === 'youtu.be' && preg_match('#^/([A-Za-z0-9_-]{6,20})#', $path, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }

    return null;
}

/**
 * Memvalidasi dan menyimpan foto kandidat ke uploads/kandidat/.
 *
 * @return array{ok: bool, filename?: string, error?: string}
 */
function upload_candidate_photo(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Silakan pilih file foto kandidat.'];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Terjadi kesalahan saat mengunggah file foto.'];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Sumber file unggahan tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Format foto harus JPG, JPEG, atau PNG.'];
    }

    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        return ['ok' => false, 'error' => 'Ekstensi file foto harus .jpg, .jpeg, atau .png.'];
    }

    $uploadDir = realpath(__DIR__ . '/../uploads/kandidat');
    if ($uploadDir === false) {
        $targetDir = __DIR__ . '/../uploads/kandidat';
        if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'error' => 'Direktori penyimpanan foto tidak tersedia.'];
        }
        $uploadDir = realpath($targetDir);
    }

    $safeExt = $allowedMimes[$mime];
    $newName = 'kandidat_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $safeExt;
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $newName;

    if (!move_uploaded_file($tmpPath, $destination)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file foto ke server.'];
    }

    return ['ok' => true, 'filename' => $newName];
}

/**
 * Menghapus file foto lama di uploads/kandidat/ jika tidak dipakai kandidat lain.
 */
function delete_candidate_photo_if_unused(PDO $pdo, ?string $filename, ?int $excludeCandidateId = null): void
{
    if ($filename === null || trim($filename) === '') {
        return;
    }

    $cleanName = basename($filename);
    if ($excludeCandidateId !== null) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM candidates WHERE foto = ? AND id != ?');
        $stmt->execute([$cleanName, $excludeCandidateId]);
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM candidates WHERE foto = ?');
        $stmt->execute([$cleanName]);
    }

    if ((int) $stmt->fetchColumn() > 0) {
        return;
    }

    $baseDir = realpath(__DIR__ . '/../uploads/kandidat');
    if ($baseDir === false) {
        return;
    }

    $target = realpath($baseDir . DIRECTORY_SEPARATOR . $cleanName);
    if ($target !== false && str_starts_with($target, $baseDir . DIRECTORY_SEPARATOR) && is_file($target)) {
        @unlink($target);
    }
}

/**
 * Mengembalikan URL foto kandidat atau fallback SVG default.
 */
function candidate_photo_url(?string $filename): string
{
    if ($filename !== null && trim($filename) !== '') {
        $cleanName = basename($filename);
        $fullPath = __DIR__ . '/../uploads/kandidat/' . $cleanName;
        if (is_file($fullPath)) {
            return app_url('uploads/kandidat/' . rawurlencode($cleanName));
        }
    }
    return app_url('assets/img/default-candidate.svg');
}

/**
 * Memuat Composer autoloader bila tersedia.
 */
function load_composer_autoloader(): bool
{
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
        return true;
    }
    return false;
}

/**
 * Merender ikon SVG bergaya Lucide agar tampil konsisten dan tetap berfungsi offline.
 */
function icon(string $name, int $size = 18, string $class = ''): string
{
    $paths = [
        'vote'             => '<path d="m9 12 2 2 4-4"/><path d="M5 7c0-1.1.9-2 2-2h10a2 2 0 0 1 2 2v12H5V7Z"/><path d="M22 19H2"/>',
        'dashboard'        => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'users'            => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user-check'       => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/>',
        'award'            => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
        'rfid'             => '<rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/><path d="M6 15h2"/><path d="M11 15h3"/>',
        'settings'         => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
        'chart'            => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
        'bar-chart'        => '<line x1="12" x2="12" y1="20" y2="10"/><line x1="18" x2="18" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="16"/>',
        'logout'           => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'shield'           => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'key'              => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/>',
        'plus'             => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'edit'             => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
        'trash'            => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'search'           => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'eye'              => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off'          => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>',
        'check'            => '<polyline points="20 6 9 17 4 12"/>',
        'check-circle'     => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'alert'            => '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
        'lock'             => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'unlock'           => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/>',
        'menu'             => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
        'close'            => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'arrow-right'      => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'arrow-left'       => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'refresh'          => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
        'trophy'           => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
        'clock'            => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'wifi'             => '<path d="M12 20h.01"/><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.859a10 10 0 0 1 14 0"/><path d="M8.5 16.429a5 5 0 0 1 7 0"/>',
        'calendar'         => '<rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>',
        'file-spreadsheet' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h2"/><path d="M14 13h2"/><path d="M8 17h2"/><path d="M14 17h2"/>',
        'printer'          => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/>',
        'upload'           => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
        'download'         => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
        'user'             => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'video'            => '<path d="m22 8-6 4 6 4V8Z"/><rect width="14" height="12" x="2" y="6" rx="2" ry="2"/>',
    ];

    $inner = $paths[$name] ?? $paths['alert'];
    $clsAttr = $class !== '' ? ' class="' . e($class) . '"' : '';
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"' . $clsAttr . '>' . $inner . '</svg>';
}
