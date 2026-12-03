<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/includes/functions.php';

start_secure_session();

// Jika pemilih sudah login dan belum memilih, arahkan ke bilik suara
if (($_SESSION['role'] ?? '') === 'voter' && !empty($_SESSION['voter_id'])) {
    $existingVoter = get_voter_by_id($pdo, (int) $_SESSION['voter_id']);
    if ($existingVoter && (int) $existingVoter['status_memilih'] === 0) {
        redirect('pemilih/kandidat.php');
    }
}

$activeTab       = $activeTab ?? (($_GET['mode'] ?? '') === 'rfid' ? 'rfid' : 'token');
$errorMsg        = $errorMsg ?? '';
$oldToken        = '';
$oldRfid         = $oldRfid ?? '';
$electionSettings = get_election_settings($pdo);
$electionState    = evaluate_election_state($electionSettings);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($loginEndpointMode ?? 'token') === 'token') {
    $activeTab = 'token';
    if (!verify_csrf_token()) {
        $errorMsg = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } else {
        $tokenInput = strtoupper(trim((string) ($_POST['token'] ?? '')));
        $oldToken   = $tokenInput;

        if ($tokenInput === '') {
            $errorMsg = 'Token pemilih wajib diisi.';
        } else {
            $stmt = $pdo->prepare('SELECT id, nama, kelas, token FROM voters WHERE token = ? LIMIT 1');
            $stmt->execute([$tokenInput]);
            $voter = $stmt->fetch();

            if (!$voter) {
                $errorMsg = 'Token tidak valid atau tidak terdaftar.';
            } elseif (has_voter_participated($pdo, (int) $voter['id'])) {
                $errorMsg = 'Akses ditolak: Hak pilih atas nama ' . $voter['nama'] . ' sudah digunakan sebelumnya.';
            } else {
                session_regenerate_id(true);
                unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['voted_success']);
                $_SESSION['role']        = 'voter';
                $_SESSION['voter_id']    = (int) $voter['id'];
                $_SESSION['voter_nama']  = $voter['nama'];
                $_SESSION['voter_kelas'] = $voter['kelas'];

                set_flash('success', 'Berhasil masuk sebagai ' . $voter['nama'] . ' (' . $voter['kelas'] . ').');
                redirect('pemilih/kandidat.php');
            }
        }
    }
}

$pageTitle  = 'Login Pemilih';
$pageStyles = ['pemilih.css'];
$bodyClass  = 'page-auth';

require_once __DIR__ . '/includes/header.php';
?>
<main class="auth-shell">
  <div class="auth-card auth-card--wide">
    <div class="auth-header">
      <a href="<?= e(app_url('index.php')) ?>" class="auth-back-link">
        <?= icon('arrow-left', 16) ?>
        <span>Kembali ke Beranda</span>
      </a>
      <div class="auth-brand-row">
        <div class="auth-brand">
          <span class="brand-mark"><?= icon('vote', 22) ?></span>
          <div>
            <h1>Masuk Bilik Suara</h1>
            <p>Pilih metode autentikasi Token atau Kartu RFID</p>
          </div>
        </div>
        <span class="badge <?= e($electionState['badge_class']) ?>">
          <?= e($electionState['label']) ?>
        </span>
      </div>
    </div>

    <?php if (!$electionState['can_vote']): ?>
      <div class="alert alert--warning" role="status">
        <?= icon('clock', 18) ?>
        <span><?= e($electionState['message']) ?> Anda tetap dapat masuk untuk melihat profil kandidat, namun suara baru dapat dikirim saat pemilihan aktif.</span>
      </div>
    <?php elseif (!empty($electionState['ends_at_iso'])): ?>
      <div
        class="countdown-banner countdown-banner--compact"
        data-countdown
        data-phase="<?= e($electionState['phase']) ?>"
        data-starts-iso="<?= e($electionState['starts_at_iso']) ?>"
        data-ends-iso="<?= e($electionState['ends_at_iso']) ?>"
        data-server-now-iso="<?= e($electionState['server_now_iso']) ?>"
      >
        <?= icon('clock', 18) ?>
        <div>
          <strong data-countdown-label>Waktu tersisa pemilihan:</strong>
          <span data-countdown-timer class="countdown-timer">Menghitung...</span>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert--danger" role="alert">
        <?= icon('alert', 18) ?>
        <span><?= e($errorMsg) ?></span>
      </div>
    <?php endif; ?>

    <!-- Segmented Control / Tablist -->
    <div class="segmented-tabs" role="tablist" aria-label="Metode login pemilih">
      <button
        type="button"
        role="tab"
        id="tab-btn-token"
        aria-selected="<?= $activeTab === 'token' ? 'true' : 'false' ?>"
        class="segmented-tab"
        data-tab-target="panel-token"
      >
        <?= icon('key', 17) ?>
        <span>Login Token</span>
      </button>
      <button
        type="button"
        role="tab"
        id="tab-btn-rfid"
        aria-selected="<?= $activeTab === 'rfid' ? 'true' : 'false' ?>"
        class="segmented-tab"
        data-tab-target="panel-rfid"
      >
        <?= icon('rfid', 17) ?>
        <span>Login RFID</span>
      </button>
    </div>

    <!-- Panel 1: Login Token -->
    <div
      id="panel-token"
      role="tabpanel"
      aria-labelledby="tab-btn-token"
      class="tab-panel"
      <?= $activeTab === 'token' ? '' : 'hidden' ?>
    >
      <form method="POST" action="<?= e(app_url('login_pemilih.php')) ?>" class="auth-form" data-submit-lock novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="voter-token">Kode Token Pemilih <span class="req" aria-hidden="true">*</span></label>
          <input
            type="text"
            id="voter-token"
            name="token"
            class="form-control form-control--mono"
            value="<?= e($oldToken) ?>"
            autocomplete="off"
            autocorrect="off"
            autocapitalize="characters"
            spellcheck="false"
            enterkeyhint="done"
            placeholder="Contoh: EV001A"
            aria-describedby="token-help"
            required
            <?= $activeTab === 'token' ? 'autofocus' : '' ?>
          >
          <span id="token-help" class="form-hint">Masukkan kode token unik yang diberikan panitia pemilihan.</span>
        </div>

        <button type="submit" class="btn btn--primary btn--block btn--lg">
          <span>Masuk dengan Token</span>
          <?= icon('arrow-right', 18) ?>
        </button>
      </form>
    </div>

    <!-- Panel 2: Login RFID -->
    <div
      id="panel-rfid"
      role="tabpanel"
      aria-labelledby="tab-btn-rfid"
      class="tab-panel"
      <?= $activeTab === 'rfid' ? '' : 'hidden' ?>
    >
      <div class="rfid-status-box" id="rfid-scan-box" data-rfid-status="ready">
        <div class="rfid-pulse-icon"><?= icon('wifi', 24) ?></div>
        <div>
          <strong id="rfid-status-title">Siap Memindai Kartu RFID</strong>
          <p id="rfid-status-desc">Tempelkan kartu RFID pada USB reader (keyboard wedge) atau ketik UID secara manual untuk simulasi.</p>
        </div>
      </div>

      <form method="POST" action="<?= e(app_url('login_rfid.php')) ?>" class="auth-form" id="rfid-login-form" data-submit-lock novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="rfid-uid">UID Kartu RFID <span class="req" aria-hidden="true">*</span></label>
          <input
            type="text"
            id="rfid-uid"
            name="rfid_uid"
            class="form-control form-control--mono"
            value="<?= e($oldRfid) ?>"
            autocomplete="off"
            autocorrect="off"
            autocapitalize="characters"
            spellcheck="false"
            enterkeyhint="done"
            placeholder="Tempelkan kartu atau ketik UID (mis. A1B2C3D4)"
            aria-describedby="rfid-help"
            required
            <?= $activeTab === 'rfid' ? 'autofocus' : '' ?>
          >
          <span id="rfid-help" class="form-hint">Reader USB otomatis mengisi UID dan menekan Enter. Gunakan input manual jika reader tidak tersedia.</span>
        </div>

        <div class="btn-row-split">
          <button type="button" class="btn btn--surface" id="btn-focus-rfid">
            <?= icon('rfid', 17) ?>
            <span>Fokus Scanner</span>
          </button>
          <button type="submit" class="btn btn--primary btn--lg">
            <span>Masuk dengan RFID</span>
            <?= icon('arrow-right', 18) ?>
          </button>
        </div>
      </form>
    </div>

    <div class="auth-footer-note">
      <p>Panitia / Pengelola? <a href="<?= e(app_url('login_admin.php')) ?>">Login Administrator</a></p>
    </div>
  </div>
</main>
<?php
require_once __DIR__ . '/includes/footer.php';
