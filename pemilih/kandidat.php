<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_pemilih.php';

// Cek status memilih langsung dari database (voter_participation & status_memilih)
if ((int) $currentVoter['status_memilih'] === 1) {
    redirect('pemilih/selesai.php');
}

$electionSettings = get_election_settings($pdo);
$electionState    = evaluate_election_state($electionSettings);

$candidates = $pdo->query(
    'SELECT id, nomor_urut, nama, kelas, foto, visi, misi, slogan
     FROM candidates
     ORDER BY nomor_urut ASC, id ASC'
)->fetchAll();

$pageTitle   = 'Bilik Suara Digital';
$pageStyles  = ['pemilih.css'];
$pageScripts = ['voting.js'];
$bodyClass   = 'page-voter';

require_once __DIR__ . '/../includes/header.php';
?>

<header class="voter-topbar">
  <div class="container voter-topbar__inner">
    <div class="voter-brand">
      <span class="brand-mark brand-mark--sm"><?= icon('vote', 20) ?></span>
      <div>
        <strong><?= e(APP_NAME) ?></strong>
        <small>Bilik Suara Digital</small>
      </div>
    </div>

    <div class="voter-profile-bar">
      <div class="voter-identity">
        <strong><?= e($currentVoter['nama']) ?></strong>
        <span>Kelas <?= e($currentVoter['kelas']) ?></span>
      </div>
      <form method="POST" action="<?= e(app_url('logout.php')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--outline btn--sm">
          <?= icon('logout', 16) ?>
          <span>Logout</span>
        </button>
      </form>
    </div>
  </div>
</header>

<main class="container voter-main">
  <section class="voter-instruction-card" aria-label="Petunjuk pemilihan">
    <div class="instruction-content">
      <span class="badge <?= e($electionState['badge_class']) ?>">
        <?= e($electionState['label']) ?>
      </span>
      <h1>Pilih Kandidat Ketua Organisasi Pilihan Anda</h1>
      <p>
        Pelajari profil lengkap, visi, misi, dan program kerja setiap kandidat sebelum menentukan pilihan. Anda hanya dapat memilih <strong>satu kandidat</strong> dan pilihan Anda dijamin kerahasiaannya.
      </p>
    </div>
    <div class="instruction-badge-box">
      <?= icon('shield', 24) ?>
      <div>
        <strong>1 Siswa = 1 Suara Rahasia</strong>
        <span>Identitas pemilih dipisahkan dari pilihan kandidat.</span>
      </div>
    </div>
  </section>

  <!-- Informasi Jadwal & Countdown Pemilihan -->
  <?php if ($electionSettings['waktu_mulai'] !== null || $electionSettings['waktu_selesai'] !== null || !$electionState['can_vote']): ?>
    <section
      class="countdown-banner <?= $electionState['can_vote'] ? 'countdown-banner--active' : 'countdown-banner--locked' ?>"
      aria-label="Informasi jadwal dan hitung mundur pemilihan"
      data-countdown
      data-phase="<?= e($electionState['phase']) ?>"
      data-starts-iso="<?= e($electionState['starts_at_iso']) ?>"
      data-ends-iso="<?= e($electionState['ends_at_iso']) ?>"
      data-server-now-iso="<?= e($electionState['server_now_iso']) ?>"
    >
      <div class="countdown-banner__info">
        <?= icon('clock', 22) ?>
        <div>
          <strong data-countdown-label>
            <?php if ($electionState['phase'] === 'not_started'): ?>
              Pemilihan belum dimulai
            <?php elseif ($electionState['phase'] === 'ended'): ?>
              Pemilihan telah berakhir
            <?php elseif ($electionState['phase'] === 'closed_manual'): ?>
              Pemilihan ditutup sementara oleh panitia
            <?php else: ?>
              Sisa waktu pemungutan suara
            <?php endif; ?>
          </strong>
          <p><?= e($electionState['message']) ?></p>
        </div>
      </div>

      <div class="countdown-banner__clock">
        <span class="countdown-timer" data-countdown-timer>
          <?php if ($electionState['phase'] === 'ended' || $electionState['phase'] === 'closed_manual'): ?>
            00j : 00m : 00d
          <?php else: ?>
            --:--:--
          <?php endif; ?>
        </span>
      </div>
    </section>
  <?php endif; ?>

  <?php if (empty($candidates)): ?>
    <div class="panel-card">
      <div class="empty-state">
        <?= icon('award', 44) ?>
        <h2>Belum Ada Kandidat Tersedia</h2>
        <p>Panitia belum mendaftarkan kandidat ketua organisasi. Silakan hubungi administrator.</p>
      </div>
    </div>
  <?php else: ?>
    <header class="ballot-heading">
      <div>
        <span class="ballot-heading__eyebrow">Kenali calonmu</span>
        <h2>Daftar kandidat</h2>
        <p>Pelajari gagasan setiap kandidat sebelum menentukan pilihan.</p>
      </div>
      <span class="ballot-count"><?= count($candidates) ?> Kandidat</span>
    </header>

    <section class="ballot-grid" aria-label="Daftar kandidat ketua organisasi">
      <?php foreach ($candidates as $cand): ?>
        <?php $photoUrl = candidate_photo_url($cand['foto']); ?>
        <article class="ballot-card">
          <div class="ballot-card__media">
            <img src="<?= e($photoUrl) ?>" alt="Foto <?= e($cand['nama']) ?>" loading="lazy">
            <span class="ballot-number">No. Urut <?= e($cand['nomor_urut']) ?></span>
          </div>

          <div class="ballot-card__body">
            <div class="ballot-card__head">
              <h2><?= e($cand['nama']) ?></h2>
              <span class="badge badge--neutral"><?= e($cand['kelas']) ?></span>
            </div>

            <?php if (!empty($cand['slogan'])): ?>
              <p class="candidate-slogan-quote">&ldquo;<?= e($cand['slogan']) ?>&rdquo;</p>
            <?php endif; ?>

            <div class="ballot-section">
              <h3>Visi</h3>
              <p><?= nl2br(e($cand['visi'])) ?></p>
            </div>

            <div class="ballot-section">
              <h3>Misi</h3>
              <p><?= nl2br(e($cand['misi'])) ?></p>
            </div>
          </div>

          <div class="ballot-card__footer ballot-card__footer--split">
            <a
              href="<?= e(app_url('pemilih/kandidat_detail.php?id=' . (int) $cand['id'])) ?>"
              class="btn btn--surface btn--block"
            >
              <?= icon('user', 17) ?>
              <span>Lihat Profil Lengkap</span>
            </a>

            <button
              type="button"
              class="btn btn--primary btn--block btn--lg"
              <?= !$electionState['can_vote'] ? 'disabled' : '' ?>
              data-vote-candidate
              data-candidate-id="<?= (int) $cand['id'] ?>"
              data-candidate-number="<?= e($cand['nomor_urut']) ?>"
              data-candidate-name="<?= e($cand['nama']) ?>"
              data-candidate-class="<?= e($cand['kelas']) ?>"
              data-candidate-photo="<?= e($photoUrl) ?>"
            >
              <?= icon('vote', 18) ?>
              <span><?= $electionState['can_vote'] ? 'Pilih Kandidat' : e($electionState['label']) ?></span>
            </button>
          </div>
        </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>

<!-- Modal Konfirmasi Pilihan -->
<dialog id="dialog-konfirmasi-pilih" class="modal-dialog" aria-labelledby="confirm-vote-title" closedby="closerequest">
  <div class="modal-card modal-card--vote">
    <div class="vote-confirm-header">
      <span class="modal-icon modal-icon--primary"><?= icon('vote', 24) ?></span>
      <div>
        <h1 id="confirm-vote-title" class="modal-title">Konfirmasi Pilihan Anda</h1>
        <p class="modal-subtitle">Pastikan kandidat yang Anda pilih sudah tepat.</p>
      </div>
    </div>

    <div class="vote-confirm-preview">
      <img id="confirm-cand-photo" src="<?= e(app_url('assets/img/default-candidate.svg')) ?>" alt="Foto kandidat terpilih">
      <div class="vote-confirm-meta">
        <span class="badge badge--primary" id="confirm-cand-number">No. Urut -</span>
        <h2 id="confirm-cand-name">-</h2>
        <p id="confirm-cand-class">-</p>
      </div>
    </div>

    <p class="vote-confirm-question">Apakah Anda yakin memilih kandidat ini?</p>
    <p class="vote-confirm-note">Setelah menekan konfirmasi, suara akan disimpan secara anonim dan hak pilih Anda langsung tercatat selesai.</p>

    <form method="POST" action="<?= e(app_url('pemilih/simpan_suara.php')) ?>" class="modal-actions" id="form-simpan-suara" data-submit-lock>
      <?= csrf_field() ?>
      <input type="hidden" name="candidate_id" id="confirm-cand-id" value="">
      <button type="button" class="btn btn--surface" data-dialog-close autofocus>Batalkan</button>
      <button type="submit" class="btn btn--success btn--lg" id="btn-confirm-vote">
        <?= icon('check-circle', 18) ?>
        <span>Ya, Saya Yakin</span>
      </button>
    </form>
  </div>
</dialog>

<?php
require_once __DIR__ . '/../includes/footer.php';
