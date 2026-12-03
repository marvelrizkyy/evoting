<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/includes/functions.php';

start_secure_session();

if (($_SESSION['role'] ?? '') === 'admin' && !empty($_SESSION['admin_id'])) {
    redirect('admin/dashboard.php');
}

$errorMsg = '';
$oldUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errorMsg = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $oldUsername = $username;

        if ($username === '' || $password === '') {
            $errorMsg = 'Username dan password wajib diisi.';
        } else {
            $stmt = $pdo->prepare('SELECT id, username, password FROM admins WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                unset($_SESSION['voter_id'], $_SESSION['voter_nama'], $_SESSION['voter_kelas'], $_SESSION['voted_success']);
                $_SESSION['role']           = 'admin';
                $_SESSION['admin_id']       = (int) $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];

                set_flash('success', 'Selamat datang kembali, ' . $admin['username'] . '!');
                redirect('admin/dashboard.php');
            } else {
                $errorMsg = 'Username atau password administrator salah.';
            }
        }
    }
}

$pageTitle  = 'Login Administrator';
$pageStyles = ['pemilih.css'];
$bodyClass  = 'page-auth';

require_once __DIR__ . '/includes/header.php';
?>
<main class="auth-shell">
  <div class="auth-card">
    <div class="auth-header">
      <a href="<?= e(app_url('index.php')) ?>" class="auth-back-link">
        <?= icon('arrow-left', 16) ?>
        <span>Kembali ke Beranda</span>
      </a>
      <div class="auth-brand">
        <span class="brand-mark"><?= icon('shield', 22) ?></span>
        <div>
          <h1>Login Administrator</h1>
          <p><?= e(APP_NAME) ?> — <?= e(SCHOOL_NAME) ?></p>
        </div>
      </div>
    </div>

    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert--danger" role="alert">
        <?= icon('alert', 18) ?>
        <span><?= e($errorMsg) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(app_url('login_admin.php')) ?>" class="auth-form" data-submit-lock novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="username">Username <span class="req" aria-hidden="true">*</span></label>
        <input
          type="text"
          id="username"
          name="username"
          class="form-control"
          value="<?= e($oldUsername) ?>"
          autocomplete="username"
          autocorrect="off"
          autocapitalize="none"
          spellcheck="false"
          enterkeyhint="next"
          placeholder="Masukkan username admin"
          required
          autofocus
        >
      </div>

      <div class="form-group">
        <label for="password">Password <span class="req" aria-hidden="true">*</span></label>
        <div class="password-field">
          <input
            type="password"
            id="password"
            name="password"
            class="form-control"
            autocomplete="current-password"
            enterkeyhint="done"
            placeholder="Masukkan password"
            required
          >
          <button
            type="button"
            class="password-toggle"
            aria-pressed="false"
            aria-label="Tampilkan password"
            data-password-toggle="#password"
          >
            <span data-eye-show><?= icon('eye', 18) ?></span>
            <span data-eye-hide hidden><?= icon('eye-off', 18) ?></span>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn--primary btn--block btn--lg">
        <span>Masuk ke Dashboard</span>
        <?= icon('arrow-right', 18) ?>
      </button>
    </form>

    <div class="auth-footer-note">
      <p>Apakah Anda siswa pemilih? <a href="<?= e(app_url('login_pemilih.php')) ?>">Masuk di halaman Pemilih</a></p>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/includes/footer.php';
