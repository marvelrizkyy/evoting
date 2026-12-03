<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/includes/functions.php';

start_secure_session();

$electionSettings = get_election_settings($pdo);
$electionState    = evaluate_election_state($electionSettings);
$pageTitle        = 'Beranda';
$bodyClass        = 'page-public';

require_once __DIR__ . '/includes/header.php';
?>
<header class="site-header" id="site-header">
  <div class="container header-inner">
    <a class="site-logo" href="<?= e(app_url('index.php')) ?>">
      <span class="brand-mark brand-mark--sm"><?= icon('vote', 20) ?></span>
      <span><?= e(APP_NAME) ?></span>
    </a>

    <nav class="site-nav" aria-label="Navigasi utama">
      <button
        class="menu-button"
        type="button"
        aria-controls="site-menu"
        aria-expanded="false"
        aria-label="Buka menu navigasi"
        data-nav-toggle
      >
        <?= icon('menu', 20) ?>
        <span>Menu</span>
      </button>

      <ul id="site-menu" class="site-menu">
        <li><a href="#beranda" aria-current="page">Beranda</a></li>
        <li><a href="#tentang">Tentang</a></li>
        <li><a href="#panduan">Panduan</a></li>
        <li>
          <a href="<?= e(app_url('login_admin.php')) ?>" class="btn btn--primary btn--sm">
            <?= icon('shield', 16) ?>
            <span>Login Admin</span>
          </a>
        </li>
      </ul>
    </nav>
  </div>
</header>

<main>
  <!-- Hero Section -->
  <section class="hero-section" id="beranda">
    <div class="container hero-grid">
      <div class="hero-content">
        <div class="hero-badge-row">
          <span class="pill-badge">
            <?= icon('shield', 15) ?>
            <span>Sistem Pemilihan Digital Sekolah</span>
          </span>
          <span class="badge <?= e($electionState['badge_class']) ?>">
            Status Voting: <?= e($electionState['label']) ?>
          </span>
        </div>

        <h1 class="hero-title">Suara Anda, Masa Depan Organisasi Kita</h1>
        <p class="hero-description">
          <?= e(APP_TITLE) ?>. Salurkan hak pilih Anda secara langsung, aman, transparan, dan bebas dari pemilihan ganda menggunakan Token Pemilih atau Kartu RFID Siswa.
        </p>

        <div class="hero-actions">
          <a href="<?= e(app_url('login_pemilih.php')) ?>" class="btn btn--primary btn--lg">
            <span>Mulai Memilih</span>
            <?= icon('arrow-right', 18) ?>
          </a>
          <a href="#tentang" class="btn btn--surface btn--lg">
            <span>Pelajari Sistem</span>
          </a>
        </div>

        <div class="hero-highlights">
          <div class="highlight-item">
            <?= icon('check-circle', 18) ?>
            <span>1 Siswa = 1 Suara</span>
          </div>
          <div class="highlight-item">
            <?= icon('rfid', 18) ?>
            <span>Dukungan Token &amp; RFID</span>
          </div>
          <div class="highlight-item">
            <?= icon('lock', 18) ?>
            <span>Kerahasiaan Terjamin</span>
          </div>
        </div>
      </div>

      <div class="hero-visual hero-login-card">
        <div class="hero-login-card__icon"><?= icon('vote', 30) ?></div>
        <h2>Selamat Datang!</h2>
        <p>Gunakan hak suara Anda untuk menentukan pemimpin organisasi sekolah.</p>
        <div class="hero-login-options">
          <a href="<?= e(app_url('login_pemilih.php')) ?>" class="btn btn--primary btn--lg">
            <span>Masuk dengan Token</span>
            <?= icon('arrow-right', 18) ?>
          </a>
          <a href="<?= e(app_url('login_pemilih.php?mode=rfid')) ?>" class="btn btn--surface btn--lg">
            <span>Masuk dengan Kartu RFID</span>
            <?= icon('rfid', 18) ?>
          </a>
        </div>
        <div class="hero-login-card__note">
          Panitia / Pengelola?
          <a href="<?= e(app_url('login_admin.php')) ?>">Login Administrator</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Informasi Pemilihan -->
  <section class="info-section" id="tentang">
    <div class="container">
      <div class="section-header">
        <span class="section-eyebrow">Tentang Sistem</span>
        <h2 class="section-title">Pemilihan Ketua Organisasi yang Modern &amp; Terpercaya</h2>
        <p class="section-subtitle">
          Dirancang untuk pemilihan Ketua OSIS, Ekstrakurikuler, dan Organisasi Sekolah dengan akurasi data serta keamanan transaksi suara.
        </p>
      </div>

      <div class="feature-grid">
        <article class="feature-card">
          <div class="feature-icon"><?= icon('vote', 24) ?></div>
          <h3>Pemilihan Digital</h3>
          <p>Seluruh proses mulai dari pendataan kandidat, pemilih, hingga rekapitulasi suara tercatat rapi di database tanpa kertas.</p>
        </article>

        <article class="feature-card">
          <div class="feature-icon"><?= icon('shield', 24) ?></div>
          <h3>Satu Siswa Satu Suara</h3>
          <p>Proteksi anti double voting pada tingkat server dan database memastikan setiap siswa hanya dapat memilih satu kali.</p>
        </article>

        <article class="feature-card">
          <div class="feature-icon"><?= icon('rfid', 24) ?></div>
          <h3>Identifikasi Token &amp; RFID</h3>
          <p>Siswa dapat masuk menggunakan token unik atau kartu RFID yang terhubung pada satu identitas pemilih yang sama.</p>
        </article>

        <article class="feature-card">
          <div class="feature-icon"><?= icon('user-check', 24) ?></div>
          <h3>Proses Cepat &amp; Mudah</h3>
          <p>Antarmuka bilik suara yang bersih dan responsif memudahkan siswa memilih melalui laptop, tablet, maupun smartphone.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- Panduan Singkat -->
  <section class="guide-section" id="panduan">
    <div class="container">
      <div class="section-header">
        <span class="section-eyebrow">Panduan Singkat</span>
        <h2 class="section-title">4 Langkah Mudah Menggunakan Hak Pilih</h2>
        <p class="section-subtitle">
          Ikuti alur berikut saat berada di bilik suara digital maupun saat memilih secara mandiri.
        </p>
      </div>

      <ol class="steps-grid">
        <li class="step-card">
          <span class="step-number">01</span>
          <h3>Masuk Token atau RFID</h3>
          <p>Pilih metode login yang tersedia, lalu masukkan token pemilih Anda atau tempelkan kartu RFID pada reader.</p>
        </li>
        <li class="step-card">
          <span class="step-number">02</span>
          <h3>Lihat Daftar Kandidat</h3>
          <p>Pelajari profil, nomor urut, kelas, visi, serta misi dari setiap calon ketua organisasi secara cermat.</p>
        </li>
        <li class="step-card">
          <span class="step-number">03</span>
          <h3>Pilih Kandidat Terbaik</h3>
          <p>Klik tombol Pilih Kandidat pada calon yang sesuai dengan aspirasi Anda untuk kemajuan organisasi.</p>
        </li>
        <li class="step-card">
          <span class="step-number">04</span>
          <h3>Konfirmasi Pilihan</h3>
          <p>Periksa kembali kandidat pada jendela konfirmasi, lalu tekan Ya, Saya Yakin untuk menyimpan suara secara sah.</p>
        </li>
      </ol>

      <div class="cta-banner">
        <div>
          <h3>Siap Menggunakan Hak Pilih Anda?</h3>
          <p>Pastikan Anda sudah menerima token atau mendaftarkan kartu RFID melalui panitia pemilihan.</p>
        </div>
        <a href="<?= e(app_url('login_pemilih.php')) ?>" class="btn btn--primary btn--lg">
          <span>Masuk ke Bilik Suara</span>
          <?= icon('arrow-right', 18) ?>
        </a>
      </div>
    </div>
  </section>
</main>

<footer class="site-footer">
  <div class="container footer-inner">
    <div class="footer-brand">
      <div class="site-logo site-logo--light">
        <span class="brand-mark brand-mark--sm"><?= icon('vote', 18) ?></span>
        <span><?= e(APP_NAME) ?></span>
      </div>
      <p><?= e(SCHOOL_NAME) ?> — <?= e(APP_TITLE) ?>.</p>
    </div>

    <div class="footer-meta">
      <p>&copy; <?= date('Y') ?> <?= e(SCHOOL_NAME) ?>. Hak Cipta Dilindungi.</p>
    </div>
  </div>
</footer>
<?php
require_once __DIR__ . '/includes/footer.php';
