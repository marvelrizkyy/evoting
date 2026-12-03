<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_pemilih.php';

if ((int) $currentVoter['status_memilih'] === 1) {
    redirect('pemilih/selesai.php');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    set_flash('error', 'Kandidat tidak valid.');
    redirect('pemilih/kandidat.php');
}

$stmt = $pdo->prepare(
    'SELECT id, nomor_urut, nama, kelas, foto, visi, misi, biodata, pengalaman_organisasi, prestasi, program_kerja, slogan, video_url
     FROM candidates WHERE id = ? LIMIT 1'
);
$stmt->execute([$id]);
$cand = $stmt->fetch();

if (!$cand) {
    set_flash('error', 'Profil kandidat tidak ditemukan.');
    redirect('pemilih/kandidat.php');
}

$electionSettings = get_election_settings($pdo);
$electionState    = evaluate_election_state($electionSettings);
$photoUrl         = candidate_photo_url($cand['foto']);
$embedUrl         = parse_video_embed_url($cand['video_url']);

$pageTitle   = 'Profil Kandidat No. ' . $cand['nomor_urut'];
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
        <small>Profil Lengkap Kandidat</small>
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
  <div class="detail-top-actions">
    <a href="<?= e(app_url('pemilih/kandidat.php')) ?>" class="btn btn--surface">
      <?= icon('arrow-left', 18) ?>
      <span>Kembali ke Daftar Kandidat</span>
    </a>

    <button
      type="button"
      class="btn btn--primary"
      <?= !$electionState['can_vote'] ? 'disabled' : '' ?>
      data-vote-candidate
      data-candidate-id="<?= (int) $cand['id'] ?>"
      data-candidate-number="<?= e($cand['nomor_urut']) ?>"
      data-candidate-name="<?= e($cand['nama']) ?>"
      data-candidate-class="<?= e($cand['kelas']) ?>"
      data-candidate-photo="<?= e($photoUrl) ?>"
    >
      <?= icon('vote', 18) ?>
      <span><?= $electionState['can_vote'] ? 'Pilih Kandidat Ini' : e($electionState['label']) ?></span>
    </button>
  </div>

  <article class="candidate-profile-hero">
    <div class="candidate-profile-hero__media">
      <img src="<?= e($photoUrl) ?>" alt="Foto <?= e($cand['nama']) ?>">
      <span class="ballot-number">No. Urut <?= e($cand['nomor_urut']) ?></span>
    </div>

    <div class="candidate-profile-hero__info">
      <div class="candidate-profile-badges">
        <span class="badge badge--primary">Calon Ketua Organisasi</span>
        <span class="badge badge--neutral">Kelas <?= e($cand['kelas']) ?></span>
      </div>
      <h1><?= e($cand['nama']) ?></h1>
      <?php if (!empty($cand['slogan'])): ?>
        <p class="candidate-profile-slogan">&ldquo;<?= e($cand['slogan']) ?>&rdquo;</p>
      <?php endif; ?>
      <?php if (!empty($cand['biodata'])): ?>
        <div class="candidate-biodata-box">
          <h2>Biodata Singkat</h2>
          <p><?= nl2br(e($cand['biodata'])) ?></p>
        </div>
      <?php endif; ?>
    </div>
  </article>

  <section class="candidate-profile-sections">
    <article class="profile-detail-card">
      <h2>Visi</h2>
      <p><?= nl2br(e($cand['visi'])) ?></p>
    </article>

    <article class="profile-detail-card">
      <h2>Misi</h2>
      <p><?= nl2br(e($cand['misi'])) ?></p>
    </article>

    <article class="profile-detail-card">
      <h2>Program Kerja Unggulan</h2>
      <p><?= !empty($cand['program_kerja']) ? nl2br(e($cand['program_kerja'])) : 'Belum ada rincian program kerja yang ditambahkan.' ?></p>
    </article>

    <article class="profile-detail-card">
      <h2>Pengalaman Organisasi</h2>
      <p><?= !empty($cand['pengalaman_organisasi']) ? nl2br(e($cand['pengalaman_organisasi'])) : 'Belum ada catatan pengalaman organisasi.' ?></p>
    </article>

    <article class="profile-detail-card profile-detail-card--full">
      <h2>Prestasi &amp; Pencapaian</h2>
      <p><?= !empty($cand['prestasi']) ? nl2br(e($cand['prestasi'])) : 'Belum ada catatan prestasi yang ditambahkan.' ?></p>
    </article>
  </section>

  <?php if (!empty($cand['video_url'])): ?>
    <section class="profile-detail-card profile-video-card">
      <div class="profile-video-head">
        <h2><?= icon('video', 20) ?> Video Perkenalan Kandidat</h2>
      </div>
      <?php if ($embedUrl !== null): ?>
        <div class="video-embed-wrap">
          <iframe
            src="<?= e($embedUrl) ?>"
            title="Video perkenalan <?= e($cand['nama']) ?>"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
            loading="lazy"
          ></iframe>
        </div>
      <?php else: ?>
        <p>Tautan video perkenalan tersedia pada link berikut:</p>
        <a href="<?= e($cand['video_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--outline">
          <span>Buka Video Perkenalan</span>
          <?= icon('arrow-right', 16) ?>
        </a>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <div class="detail-bottom-cta">
    <a href="<?= e(app_url('pemilih/kandidat.php')) ?>" class="btn btn--surface btn--lg">
      <?= icon('arrow-left', 18) ?>
      <span>Kembali ke Daftar Kandidat</span>
    </a>

    <button
      type="button"
      class="btn btn--primary btn--lg"
      <?= !$electionState['can_vote'] ? 'disabled' : '' ?>
      data-vote-candidate
      data-candidate-id="<?= (int) $cand['id'] ?>"
      data-candidate-number="<?= e($cand['nomor_urut']) ?>"
      data-candidate-name="<?= e($cand['nama']) ?>"
      data-candidate-class="<?= e($cand['kelas']) ?>"
      data-candidate-photo="<?= e($photoUrl) ?>"
    >
      <?= icon('vote', 18) ?>
      <span><?= $electionState['can_vote'] ? 'Pilih Kandidat Ini' : e($electionState['label']) ?></span>
    </button>
  </div>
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
