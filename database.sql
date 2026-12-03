-- ============================================================================
-- DATABASE: evoting_db (Versi Lengkap dengan Fitur Pengembangan)
-- Aplikasi E-Voting Pemilihan Ketua Organisasi Berbasis Web dan RFID
-- Engine: InnoDB (Mendukung transaksi ACID dan Foreign Key)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `evoting_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `evoting_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `import_logs`;
DROP TABLE IF EXISTS `voter_participation`;
DROP TABLE IF EXISTS `votes`;
DROP TABLE IF EXISTS `voters`;
DROP TABLE IF EXISTS `candidates`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `settings`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- Tabel 1: admins
-- ----------------------------------------------------------------------------
CREATE TABLE `admins` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel 2: candidates (dengan Profil Kandidat Lengkap)
-- ----------------------------------------------------------------------------
CREATE TABLE `candidates` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nomor_urut` INT NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `kelas` VARCHAR(30) NOT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `visi` TEXT NOT NULL,
  `misi` TEXT NOT NULL,
  `biodata` TEXT NULL,
  `pengalaman_organisasi` TEXT NULL,
  `prestasi` TEXT NULL,
  `program_kerja` TEXT NULL,
  `slogan` VARCHAR(255) NULL,
  `video_url` VARCHAR(500) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_candidates_nomor_urut` (`nomor_urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel 3: voters
-- Satu siswa = satu record pemilih (mendukung login Token dan/atau RFID)
-- ----------------------------------------------------------------------------
CREATE TABLE `voters` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `kelas` VARCHAR(30) NOT NULL,
  `token` VARCHAR(50) NOT NULL,
  `rfid_uid` VARCHAR(100) DEFAULT NULL,
  `status_memilih` TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_voters_token` (`token`),
  UNIQUE KEY `uq_voters_rfid_uid` (`rfid_uid`),
  KEY `idx_voters_kelas` (`kelas`),
  KEY `idx_voters_status` (`status_memilih`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel 4: voter_participation
-- Mencatat siapa yang sudah memilih tanpa menghubungkan ke kandidat pilihan
-- ----------------------------------------------------------------------------
CREATE TABLE `voter_participation` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `voter_id` INT NOT NULL,
  `voted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_participation_voter_id` (`voter_id`),
  CONSTRAINT `fk_participation_voter`
    FOREIGN KEY (`voter_id`) REFERENCES `voters` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel 5: votes (Suara Anonim — tanpa voter_id)
-- ----------------------------------------------------------------------------
CREATE TABLE `votes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `candidate_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_votes_candidate_id` (`candidate_id`),
  CONSTRAINT `fk_votes_candidate`
    FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel 6: settings (Status & Jadwal Pemilihan Asia/Jakarta)
-- ----------------------------------------------------------------------------
CREATE TABLE `settings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `status_pemilihan` ENUM('dibuka', 'ditutup') NOT NULL DEFAULT 'ditutup',
  `waktu_mulai` DATETIME NULL DEFAULT NULL,
  `waktu_selesai` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel 7: import_logs (Riwayat Import Excel Pemilih)
-- ----------------------------------------------------------------------------
CREATE TABLE `import_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `admin_id` INT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `total_rows` INT NOT NULL DEFAULT 0,
  `success_count` INT NOT NULL DEFAULT 0,
  `failed_count` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_import_logs_admin` (`admin_id`),
  CONSTRAINT `fk_import_logs_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA AWAL (SEED DATA)
-- ============================================================================

INSERT INTO `admins` (`username`, `password`) VALUES
('admin', '$2y$10$wCK2Jn3eBqLWroz8EdttWOdAthBjFAueEI.7NFleb3Lh8hJSo543C');

INSERT INTO `settings` (`id`, `status_pemilihan`, `waktu_mulai`, `waktu_selesai`) VALUES
(1, 'ditutup', NULL, NULL);

INSERT INTO `candidates`
(`nomor_urut`, `nama`, `kelas`, `foto`, `visi`, `misi`, `biodata`, `pengalaman_organisasi`, `prestasi`, `program_kerja`, `slogan`, `video_url`)
VALUES
(
  1,
  'Raka Pratama Putra',
  'XI RPL 1',
  'kandidat-1.png',
  'Mewujudkan OSIS yang inovatif, transparan, berkarakter Pancasila, dan adaptif terhadap perkembangan teknologi digital sekolah.',
  "1. Mengoptimalkan program literasi digital dan kelas teknologi bagi seluruh siswa.\n2. Membuka kanal aspirasi siswa berbasis digital yang responsif dan transparan.\n3. Mengadakan pekan kreativitas pelajar untuk mewadahi minat bakat akademik maupun non-akademik.",
  'Siswa aktif jurusan Rekayasa Perangkat Lunak yang memiliki ketertarikan kuat pada kepemimpinan organisasi, pengembangan aplikasi sekolah, dan kolaborasi antarsiswa.',
  "- Sekretaris OSIS Periode Sebelumnya\n- Ketua Klub Coding & Web Development\n- Koordinator Acara Pekan IT Sekolah",
  "- Juara 1 LKS Web Technologies Tingkat Kota\n- Finalis Olimpiade Sains Terapan Nasional\n- Siswa Teladan Bidang Teknologi",
  "1. Portal Aspirasi Siswa Digital 24/7\n2. Bootcamp & Klinik Desain/Pemrograman Mingguan\n3. Transparansi Anggaran & Kegiatan OSIS Terbuka",
  'Inovasi Digital, Prestasi Nyata untuk Sekolah Kita!',
  NULL
),
(
  2,
  'Nadia Kusuma Wardani',
  'XI TKJ 2',
  'kandidat-2.png',
  'Menjadikan organisasi siswa sebagai rumah kolaborasi yang inklusif, berprestasi, dan peduli terhadap lingkungan sekolah.',
  "1. Membangun sinergi aktif antar-ekstrakurikuler melalui program kerja kolaboratif.\n2. Menggerakkan budaya sekolah bersih, hijau, dan ramah lingkungan.\n3. Memperkuat kegiatan sosial kemasyarakatan serta kepedulian antarsesama siswa.",
  'Pelajar aktif jurusan Teknik Komputer dan Jaringan yang berdedikasi membangun budaya kerja sama lintas ekstrakurikuler dan kepedulian lingkungan sekolah.',
  "- Bendahara OSIS Periode Sebelumnya\n- Ketua Ekstrakurikuler Pecinta Alam\n- Panitia Bakti Sosial Sekolah",
  "- Juara 2 Lomba Jaringan Komputer Regional\n- Penggerak Program Sekolah Adiwiyata\n- Juara 1 Debat Bahasa Indonesia Tingkat Provinsi",
  "1. Festival Kolaborasi Ekstrakurikuler Tahunan\n2. Gerakan Jumat Bersih & Bank Sampah Digital\n3. Program Mentoring Kakak Asuh untuk Siswa Baru",
  'Bersama Berkarya, Inklusif, dan Peduli Sesama!',
  NULL
),
(
  3,
  'Dimas Arya Nugroho',
  'XI DKV 1',
  'kandidat-3.png',
  'Menciptakan lingkungan sekolah yang solid, berintegritas, kreatif, serta menjunjung tinggi sportivitas dan kedisiplinan.',
  "1. Menghidupkan kembali forum diskusi pelajar lintas angkatan setiap bulan.\n2. Menyelenggarakan kompetisi olahraga, seni, dan e-sport antar-kelas yang sportif.\n3. Meningkatkan kualitas publikasi dan dokumentasi kegiatan sekolah secara profesional.",
  'Siswa jurusan Desain Komunikasi Visual yang aktif di bidang seni, media publikasi sekolah, dan olahraga pelajar.',
  "- Koordinator Seksi Publikasi & Dokumentasi OSIS\n- Wakil Ketua Tim Basket Sekolah\n- Ketua Tim Kreatif Majalah Dinding Digital",
  "- Juara 1 Lomba Desain Poster Pendidikan Nasional\n- Kapten Tim Basket Juara 2 POPDA\n- Sutradara Terbaik Festival Film Pelajar",
  "1. Liga Olahraga & E-Sport Pelajar Antar-Kelas\n2. Studio Kreatif & Media Informasi OSIS\n3. Forum Dialog Bulanan Perwakilan Kelas",
  'Solid, Sportif, Kreatif Tanpa Batas!',
  NULL
);

INSERT INTO `voters` (`nama`, `kelas`, `token`, `rfid_uid`, `status_memilih`) VALUES
('Ahmad Fauzan', 'XII RPL 1', 'EV001A', 'A1B2C3D4', 0),
('Siti Nurhaliza', 'XII RPL 1', 'EV002B', 'B2C3D4E5', 0),
('Budi Santoso', 'XII RPL 2', 'EV003C', 'C3D4E5F6', 0),
('Citra Dewi Lestari', 'XI RPL 1', 'EV004D', 'D4E5F6A1', 0),
('Eko Prasetyo', 'XI TKJ 1', 'EV005E', NULL, 0),
('Fitri Handayani', 'XI DKV 1', 'EV006F', NULL, 0),
('Gilang Ramadhan', 'X RPL 1', 'EV007G', NULL, 0),
('Hana Permata Sari', 'X TKJ 2', 'EV008H', NULL, 0);
