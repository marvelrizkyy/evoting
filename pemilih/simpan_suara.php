<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_pemilih.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Permintaan tidak valid.');
    redirect('pemilih/kandidat.php');
}

if (!verify_csrf_token()) {
    set_flash('error', 'Token keamanan formulir tidak valid. Silakan coba kembali.');
    redirect('pemilih/kandidat.php');
}

$candidateId = filter_input(INPUT_POST, 'candidate_id', FILTER_VALIDATE_INT);
if (!$candidateId || $candidateId < 1) {
    set_flash('error', 'Kandidat yang dipilih tidak valid.');
    redirect('pemilih/kandidat.php');
}

$voterId = (int) $currentVoter['id'];

try {
    $pdo->beginTransaction();

    // 1. Kunci dan evaluasi status + jadwal pemilihan (zona waktu Asia/Jakarta)
    $stmtSetting = $pdo->query('SELECT status_pemilihan, waktu_mulai, waktu_selesai FROM settings ORDER BY id ASC LIMIT 1 FOR UPDATE');
    $settingRow = $stmtSetting->fetch() ?: [
        'status_pemilihan' => 'ditutup',
        'waktu_mulai'      => null,
        'waktu_selesai'    => null,
    ];

    $electionState = evaluate_election_state($settingRow);
    if (!$electionState['can_vote']) {
        $pdo->rollBack();
        http_response_code(403);
        set_flash('error', $electionState['message']);
        redirect('pemilih/kandidat.php');
    }

    // 2. Pastikan candidate_id benar-benar ada di tabel candidates
    $stmtCandidate = $pdo->prepare('SELECT id FROM candidates WHERE id = ? LIMIT 1');
    $stmtCandidate->execute([$candidateId]);
    if (!$stmtCandidate->fetchColumn()) {
        $pdo->rollBack();
        set_flash('error', 'Kandidat tidak ditemukan.');
        redirect('pemilih/kandidat.php');
    }

    // 3. Kunci baris pemilih dan periksa partisipasi pada voter_participation + voters
    $stmtVoter = $pdo->prepare('SELECT id, status_memilih FROM voters WHERE id = ? FOR UPDATE');
    $stmtVoter->execute([$voterId]);
    $lockedVoter = $stmtVoter->fetch();

    $stmtParticipation = $pdo->prepare('SELECT id FROM voter_participation WHERE voter_id = ? LIMIT 1');
    $stmtParticipation->execute([$voterId]);
    $alreadyParticipated = (bool) $stmtParticipation->fetchColumn();

    if (!$lockedVoter || $alreadyParticipated || (int) $lockedVoter['status_memilih'] === 1) {
        $pdo->rollBack();
        set_flash('warning', 'Hak pilih Anda sudah digunakan sebelumnya.');
        redirect('pemilih/selesai.php');
    }

    // 4. Simpan suara secara ANONIM ke tabel votes (TANPA voter_id!)
    $stmtInsertVote = $pdo->prepare(
        'INSERT INTO votes (candidate_id, created_at) VALUES (?, NOW())'
    );
    $stmtInsertVote->execute([$candidateId]);

    // 5. Catat status partisipasi ke voter_participation (dilindungi UNIQUE KEY uq_participation_voter_id)
    $stmtInsertPart = $pdo->prepare(
        'INSERT INTO voter_participation (voter_id, voted_at) VALUES (?, NOW())'
    );
    $stmtInsertPart->execute([$voterId]);

    // 6. Sinkronkan status_memilih di tabel voters
    $stmtUpdateVoter = $pdo->prepare('UPDATE voters SET status_memilih = 1 WHERE id = ? AND status_memilih = 0');
    $stmtUpdateVoter->execute([$voterId]);

    if ($stmtUpdateVoter->rowCount() !== 1) {
        $pdo->rollBack();
        set_flash('error', 'Gagal memperbarui status pemilih. Silakan coba lagi.');
        redirect('pemilih/kandidat.php');
    }

    $pdo->commit();
    $_SESSION['voted_success'] = true;

    set_flash('success', 'Suara Anda berhasil disimpan secara rahasia dan sah.');
    redirect('pemilih/selesai.php');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // SQLSTATE 23000 (Integrity constraint violation / duplicate voter_id pada voter_participation)
    if ((string) $e->getCode() === '23000') {
        set_flash('warning', 'Sistem menolak suara ganda: hak pilih Anda sudah tercatat.');
        redirect('pemilih/selesai.php');
    }

    set_flash('error', 'Terjadi kesalahan saat menyimpan suara. Silakan coba kembali.');
    redirect('pemilih/kandidat.php');
}
